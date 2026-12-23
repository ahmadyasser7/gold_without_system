<?php

namespace App\Http\Controllers;

use App\Models\Exhibition;
use App\Services\CashDocumentPostingService;
use App\Services\EmployeeScopeService;
use App\Services\ExhibitionCashBoxService;
use App\Services\ExhibitionTransferService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExhibitionClosingController extends Controller
{
    public function create(Exhibition $exhibition, ExhibitionCashBoxService $cashBoxService)
    {
        abort_if(! in_array($exhibition->status, ['draft', 'active'], true), 422, 'هذا المعرض مُقفل بالفعل.');

        $remainingProducts = $exhibition->products()->where('remaining_quantity', '>', 0)->with('category')->get();
        $otherActiveExhibitions = Exhibition::where('id', '!=', $exhibition->id)->whereIn('status', ['draft', 'active'])->orderBy('name')->get();
        $warehouses = app(EmployeeScopeService::class)->warehouses();

        // تنبيه فقط (لا يمنع الإقفال): قطع "من السعودية" ما انباعت وما دخلت سند جرد، فتُحسب غير موجودة بالطباعة.
        $uncountedCount = $exhibition->products()
            ->where('origin', 'saudi')
            ->where('status', 'available')
            ->where('remaining_quantity', '>', 0)
            ->whereDoesntHave('voucherItems.voucher', fn ($q) => $q->where('voucher_type', 'stocktake'))
            ->count();

        $cashBox = $exhibition->cashAccount;
        $cashBoxOperationalBalance = null;
        $settlementCashAccounts = collect();
        if ($cashBox && $cashBox->is_active) {
            $cashBoxOperationalBalance = $cashBoxService->operationalBalance($cashBox);
            $settlementCashAccounts = app(EmployeeScopeService::class)->cashAccounts();
        }

        return view('exhibitions.closing.create', compact(
            'exhibition', 'remainingProducts', 'otherActiveExhibitions', 'warehouses', 'uncountedCount',
            'cashBox', 'cashBoxOperationalBalance', 'settlementCashAccounts'
        ));
    }

    public function store(Request $request, Exhibition $exhibition, ExhibitionTransferService $service, ExhibitionCashBoxService $cashBoxService, CashDocumentPostingService $posting)
    {
        $cashBox = $exhibition->cashAccount;
        $needsSettlement = false;
        if ($cashBox && $cashBox->is_active) {
            $needsSettlement = $cashBoxService->operationalBalance($cashBox) > 0.01;
        }

        $validated = $request->validate([
            // "nullable" عمداً لا "required" — لو المعرض باع كل بضاعته (ما فيه قطع متبقية)
            // النموذج ما يرسل destinations إطلاقاً، وهذا سيناريو إقفال طبيعي تماماً.
            'destinations' => ['nullable', 'array'],
            'destinations.*.action' => ['required', 'in:return_to_stock,receive_as_stock,return_to_supplier,transfer_to_exhibition,archive,damaged,missing'],
            'destinations.*.target_exhibition_id' => ['nullable', 'required_if:destinations.*.action,transfer_to_exhibition', 'integer', TenantRule::exists('exhibitions')],
            'destinations.*.target_warehouse_id' => ['nullable', 'required_if:destinations.*.action,receive_as_stock', 'integer', TenantRule::exists('warehouses')],
            'post_accounting' => ['required', 'in:0,1'],
            'settle_cash_account_id' => [$needsSettlement ? 'required' : 'nullable', TenantRule::exists('cash_accounts')],
            'settle_amount' => [$needsSettlement ? 'required' : 'nullable', 'numeric', 'min:0.01'],
        ], [
            'destinations.*.target_exhibition_id.required_if' => 'اختر المعرض الهدف للقطع اللي وجهتها "نقل لمعرض آخر".',
            'destinations.*.target_warehouse_id.required_if' => 'اختر المستودع للقطع اللي وجهتها "استلام كمخزون".',
            'settle_cash_account_id.required' => 'صندوق المعرض فيه رصيد تشغيلي — اختر صندوق الشركة الذي يستلمه قبل الإقفال.',
            'settle_amount.required' => 'أدخل المبلغ المراد تسويته من صندوق المعرض.',
        ]);

        try {
            $report = DB::transaction(function () use ($exhibition, $validated, $service, $cashBoxService, $posting, $cashBox, $needsSettlement) {
                $cashBoxSettlement = null;

                if ($cashBox && $cashBox->is_active) {
                    if ($needsSettlement) {
                        // يُعاد حساب الرصيد التشغيلي هنا (لا الرصيد المعروض بشاشة الإقفال أول ما
                        // فُتحت) عشان الفرق (variance) يعكس آخر رصيد فعلي وقت التسوية بالضبط —
                        // منعًا لأي حركة إضافية دخلت بين فتح الشاشة وتأكيد الإقفال.
                        $balanceAtClosing = $cashBoxService->operationalBalance($cashBox);
                        $settledAmount = round((float) $validated['settle_amount'], 2);

                        $transfer = $cashBoxService->settle(
                            $exhibition,
                            $cashBox,
                            (int) $validated['settle_cash_account_id'],
                            $settledAmount,
                            $posting,
                        );

                        // أثر تدقيق: لو المستخدم عدّل settle_amount عن الرصيد التشغيلي المعروض
                        // (فرق فعلي بالعد)، الفرق يُسجَّل صراحة بدل ما يختفي بلا أثر — بنفس مبدأ
                        // DailyClosingCashSnapshot::variance بالإقفال اليومي.
                        $cashBoxSettlement = [
                            'cash_account_id' => $cashBox->id,
                            'to_cash_account_id' => (int) $validated['settle_cash_account_id'],
                            'operational_balance_at_closing' => $balanceAtClosing,
                            'settled_amount' => $settledAmount,
                            'variance' => round($balanceAtClosing - $settledAmount, 2),
                            'cash_transfer_id' => $transfer->id,
                        ];
                    } else {
                        // ما فيه رصيد تشغيلي يستحق التسوية (صفر أو أقل) — يُعطَّل الصندوق مباشرة بدون تحويل.
                        $cashBox->update(['is_active' => false]);
                    }
                }

                $report = $service->closeExhibition($exhibition, $validated['destinations'] ?? [], (bool) $validated['post_accounting']);

                if ($cashBoxSettlement) {
                    $report->update(['snapshot' => array_merge($report->snapshot ?? [], ['cash_box' => $cashBoxSettlement])]);
                }

                return $report;
            });
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('exhibitions.closing-report', $exhibition)->with('status', 'تم إقفال المعرض وإنشاء تقرير التسوية النهائي.');
    }

    public function report(Exhibition $exhibition)
    {
        $report = $exhibition->closingReport;
        abort_if(! $report, 404);

        return view('exhibitions.closing.report', compact('exhibition', 'report'));
    }
}
