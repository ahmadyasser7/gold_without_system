<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Exhibition;
use App\Models\PrintTemplate;
use App\Models\ReceiptVoucher;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\CashDocumentPostingService;
use App\Services\CashVoucherExcelImportService;
use App\Services\DailyClosingService;
use App\Services\EmployeeScopeService;
use App\Services\ExhibitionCashBoxService;
use App\Support\NumberToArabicWords;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReceiptVoucherController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = in_array($request->query('status'), ['draft', 'posted', 'canceled'], true)
            ? $request->query('status')
            : 'all';

        // فلاتر واجهة V2 الاختيارية (لا تغيّر سلوك الواجهة القديمة بدونها).
        $dateOk = fn ($v) => preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $v) ? str_replace('/', '-', (string) $v) : '';
        $filters = [
            'from' => $dateOk($request->query('from')),
            'to' => $dateOk($request->query('to')),
            'method' => in_array($request->query('method'), ['cash', 'transfer', 'card'], true) ? (string) $request->query('method') : '',
            'cash' => (int) $request->query('cash') ?: '',
            'payer' => in_array($request->query('payer'), ['customer', 'supplier', 'employee', 'other'], true) ? (string) $request->query('payer') : '',
            'per' => in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : 20,
        ];
        $applyFilters = function ($q) use ($search, $filters) {
            return $q->when($search !== '', fn ($q) => $q->where(function ($sq) use ($search) {
                $sq->where('voucher_no', 'like', "%{$search}%")
                    ->orWhere('payer_name', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('supplier', fn ($sqq) => $sqq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('employee', fn ($eq) => $eq->where('name', 'like', "%{$search}%"));
            }))
                ->when($filters['from'] !== '', fn ($q) => $q->whereDate('voucher_date', '>=', $filters['from']))
                ->when($filters['to'] !== '', fn ($q) => $q->whereDate('voucher_date', '<=', $filters['to']))
                ->when($filters['method'] !== '', fn ($q) => $q->where('method', $filters['method']))
                ->when($filters['cash'] !== '', fn ($q) => $q->where('cash_account_id', $filters['cash']))
                ->when($filters['payer'] !== '', fn ($q) => $q->where('payer_type', $filters['payer']));
        };
        $statusCounts = ['all' => 0, 'draft' => 0, 'posted' => 0, 'canceled' => 0];
        foreach ($applyFilters(ReceiptVoucher::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $k => $c) {
            $statusCounts[$k] = (int) $c;
            $statusCounts['all'] += (int) $c;
        }

        $vouchers = $applyFilters(ReceiptVoucher::with(['journalEntry:id,entry_no', 'cashAccount', 'customer', 'supplier', 'employee', 'returnPaymentVoucher']))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->paginate($filters['per'])
            ->withQueryString();

        $summary = [
            'total' => ReceiptVoucher::count(),
            'draft' => ReceiptVoucher::where('status', 'draft')->count(),
            'posted_amount' => (float) ReceiptVoucher::where('status', 'posted')->sum('amount'),
        ];

        $editingVoucher = $request->filled('edit')
            ? ReceiptVoucher::whereIn('status', ['draft', 'posted'])->find($request->query('edit'))
            : null;

        return view('accounting.receipt-vouchers.index', compact('vouchers', 'search', 'status', 'summary', 'editingVoucher', 'statusCounts', 'filters') + $this->formData());
    }

    public function store(Request $request, CashDocumentPostingService $posting, ExhibitionCashBoxService $cashBoxService)
    {
        $validated = $this->validated($request);

        // مسار خاص: سند مُنشأ من تبويب "الصندوق" بصفحة معرض (cash_account_id مُقفل مسبقًا
        // على صندوق المعرض بالواجهة) — يُرحَّل فورًا بلا خطوة إضافية بعكس السندات العادية
        // (تُحفظ مسودة وتحتاج ترحيل يدوي). تعطيل حقل الاختيار بالواجهة بصري فقط (x-search-select
        // disabled) — القيمة الفعلية تأتي من input مخفي يقدر أي مستخدم يعدّله يدويًا، فلازم
        // تحقق صريح من السيرفر إن cash_account_id المُرسل يطابق صندوق هذا المعرض بالضبط
        // (ExhibitionCashBoxService::assertCashAccountBelongsToExhibition) قبل أي ترحيل فوري.
        $exhibition = null;
        if ($request->filled('return_to_exhibition_id')) {
            $exhibition = Exhibition::find($request->integer('return_to_exhibition_id'));
            if ($exhibition) {
                $cashBoxService->assertCashAccountBelongsToExhibition($exhibition, (int) $validated['cash_account_id']);
            }
        }

        try {
            // الإنشاء والترحيل بمعاملة واحدة — لو فشل postReceipt() (مثلاً تاريخ ضمن فترة
            // مُقفلة) يُلغى إنشاء السند كله بدل ما يبقى مسودة يتيمة بلا داعي.
            $voucher = DB::transaction(function () use ($validated, $exhibition, $posting) {
                $voucher = ReceiptVoucher::create($validated + [
                    'voucher_no' => ReceiptVoucher::nextNumber(),
                    'status' => 'draft',
                    'created_by_employee_id' => current_employee()?->id,
                ]);

                return $exhibition ? $posting->postReceipt($voucher) : $voucher;
            });
        } catch (ValidationException $e) {
            if ($exhibition) {
                return redirect()->route('exhibitions.show', $exhibition)->with('error', collect($e->errors())->flatten()->first());
            }

            throw $e;
        }

        if ($exhibition) {
            return redirect()->route('exhibitions.show', $exhibition)->with('status', 'تم قيد وترحيل سند القبض '.$voucher->voucher_no.' على صندوق المعرض.');
        }

        return redirect()->route('accounting.receipt-vouchers.index')->with('status', 'تم حفظ سند القبض '.$voucher->voucher_no.' كمسودة.');
    }

    public function show(ReceiptVoucher $receiptVoucher)
    {
        $receiptVoucher->load(['cashAccount', 'counterAccount', 'customer', 'supplier', 'employee', 'journalEntry', 'returnPaymentVoucher']);

        return view('accounting.vouchers.show', [
            'voucher' => $receiptVoucher,
            'voucherType' => 'receipt',
        ]);
    }

    public function update(Request $request, ReceiptVoucher $receiptVoucher, CashDocumentPostingService $posting)
    {
        abort_if($receiptVoucher->status === 'canceled', 422, 'لا يمكن تعديل سند ملغى.');

        $validated = $this->validated($request);
        $validated['correction_reason'] = $request->input('correction_reason');

        $posting->updateReceipt($receiptVoucher, $validated);

        return redirect()->route('accounting.receipt-vouchers.index')->with('status', 'تم تحديث سند القبض '.$receiptVoucher->voucher_no.'.');
    }

    public function post(ReceiptVoucher $receiptVoucher, CashDocumentPostingService $posting)
    {
        $posting->postReceipt($receiptVoucher);

        return back()->with('status', 'تم ترحيل سند القبض.');
    }

    /**
     * إرجاع سند قبض مُرحّل بترحيل عكسي (سند صرف جديد بتاريخ اليوم) — يحاكي PaymentVoucherController::returnReceipt.
     * الصلاحية: لاحقة `reverse` في config/page_permissions.php = ترحيل (post) على صفحة سندات القبض.
     */
    public function reverse(ReceiptVoucher $receiptVoucher, CashDocumentPostingService $posting)
    {
        try {
            $payment = $posting->returnReceipt($receiptVoucher);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()
            ->route('accounting.payment-vouchers.show', $payment)
            ->with('status', 'تم إنشاء سند صرف إرجاع لسند القبض '.$receiptVoucher->voucher_no.'.');
    }

    public function cancel(ReceiptVoucher $receiptVoucher)
    {
        if ($receiptVoucher->status === 'posted') {
            return back()->with('error', 'لا يمكن إلغاء سند مُرحّل من هنا مباشرة.');
        }

        $receiptVoucher->update(['status' => 'canceled']);

        return back()->with('status', 'تم إلغاء السند.');
    }

    public function print(ReceiptVoucher $receiptVoucher)
    {
        $receiptVoucher->load(['cashAccount', 'counterAccount', 'customer', 'supplier', 'employee']);

        $methodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
        $statusLabels = ['draft' => 'مسودة', 'posted' => 'مُرحّل', 'canceled' => 'ملغى'];

        $template = PrintTemplate::resolveForType('receipt_voucher');
        $config = PrintTemplateController::mergeConfigFor('receipt_voucher', $template->config ?? []);
        $setting = Setting::current();

        return view('print.voucher', [
            'voucherType' => 'receipt',
            'title' => 'سند القبض',
            'docNo' => $receiptVoucher->voucher_no,
            'docDate' => $receiptVoucher->voucher_date,
            'partyLabel' => 'استلمنا من',
            'partyName' => $receiptVoucher->payerLabel(),
            'cashAccount' => optional($receiptVoucher->cashAccount)->name ?? '—',
            'counterAccount' => $receiptVoucher->counterAccount ? $receiptVoucher->counterAccount->code.' - '.$receiptVoucher->counterAccount->name_ar : '—',
            'purpose' => $this->purposeLabel($receiptVoucher),
            'method' => $methodLabels[$receiptVoucher->method] ?? $receiptVoucher->method,
            'reference' => $receiptVoucher->reference ?: '—',
            'status' => $statusLabels[$receiptVoucher->status] ?? $receiptVoucher->status,
            'amount' => (float) $receiptVoucher->amount,
            'notes' => $receiptVoucher->notes,
            'config' => $config,
            'setting' => $setting,
            'amountInWords' => NumberToArabicWords::amountInWords(
                (float) $receiptVoucher->amount,
                $setting->currency === 'ر.س' ? 'ريال سعودي' : (string) $setting->currency
            ),
        ]);
    }

    private function purposeLabel(ReceiptVoucher $receiptVoucher): string
    {
        return match ($receiptVoucher->payer_type) {
            'supplier' => 'مبلغ من مورد',
            'customer' => 'تحصيل من عميل',
            'employee' => 'سداد من موظف',
            default => 'إيراد عام',
        };
    }

    public function importTemplate(CashVoucherExcelImportService $service)
    {
        $writer = new Xlsx($service->buildTemplate('receipt'));

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'قالب-استيراد-سندات-قبض.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importUpload(Request $request, CashVoucherExcelImportService $service)
    {
        $request->validate(['excel_file' => ['required', 'file', 'mimes:xlsx,xls']]);

        $result = $service->parse($request->file('excel_file'), 'receipt');

        if (empty($result['rows'])) {
            return back()->with('error', 'الملف لا يحتوي على أي صفوف صالحة للاستيراد.');
        }

        session(['receipt_voucher_import' => $result['rows']]);

        $errorCount = collect($result['rows'])->filter(fn ($r) => ! empty($r['errors']))->count();
        $statusMsg = 'تم رفع الملف: '.count($result['rows']).' سند. راجعها قبل التأكيد.';
        if ($errorCount > 0) {
            $statusMsg .= ' ('.$errorCount.' سند يحتاج تصحيح)';
        }

        return redirect()->route('accounting.receipt-vouchers.import-preview')->with('status', $statusMsg);
    }

    public function importPreview()
    {
        $rows = session('receipt_voucher_import', []);

        if (empty($rows)) {
            return redirect()->route('accounting.receipt-vouchers.index')->with('error', 'ما فيه ملف مرفوع حاليًا — ارفع ملف الإكسل أول.');
        }

        return view('accounting.receipt-vouchers.import-preview', compact('rows'));
    }

    public function importStore(Request $request)
    {
        $rows = session('receipt_voucher_import', []);
        $selected = (array) $request->input('rows', []);

        $created = 0;
        $failed = 0;

        foreach ($rows as $i => $row) {
            if (! in_array((string) $i, $selected, true) || ! empty($row['errors'])) {
                continue;
            }

            try {
                app(DailyClosingService::class)->assertDateOpen($row['voucher_date'], 'voucher_date');

                ReceiptVoucher::create([
                    'voucher_no' => ReceiptVoucher::nextNumber(),
                    'status' => 'draft',
                    'created_by_employee_id' => current_employee()?->id,
                    'cash_account_id' => $row['cash_account_id'],
                    'voucher_date' => $row['voucher_date'],
                    'payer_type' => 'other',
                    'payer_name' => $row['party_name'],
                    'counter_account_id' => $row['counter_account_id'],
                    'amount' => $row['amount'],
                    'method' => $row['method'],
                    'reference' => $row['reference'],
                    'notes' => $row['notes'],
                ]);
                $created++;
            } catch (ValidationException $e) {
                $failed++;
            }
        }

        session()->forget('receipt_voucher_import');

        $statusMsg = "تم إنشاء {$created} سند قبض كمسودة.";
        if ($failed > 0) {
            $statusMsg .= " فشل {$failed} سند (تاريخ ضمن فترة مُقفلة).";
        }

        return redirect()->route('accounting.receipt-vouchers.index')->with('status', $statusMsg);
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'voucher_date' => ['required', 'date'],
            'payer_type' => ['required', 'in:customer,supplier,employee,other'],
            'customer_id' => ['nullable', TenantRule::exists('customers')],
            'supplier_id' => ['nullable', TenantRule::exists('suppliers')],
            'employee_id' => ['nullable', TenantRule::exists('employees')],
            'payer_name' => ['nullable', 'string', 'max:150'],
            'counter_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,transfer,card'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        app(DailyClosingService::class)->assertDateOpen($validated['voucher_date'], 'voucher_date');

        if (empty($validated['counter_account_id'])) {
            $validated['counter_account_id'] = app(\App\Services\VoucherCounterAccountResolver::class)
                ->forReceipt($validated['payer_type'], $validated['customer_id'] ?? null, $validated['supplier_id'] ?? null);
        }

        return $validated;
    }

    private function formData(): array
    {
        return [
            'cashAccounts' => app(EmployeeScopeService::class)->cashAccounts(),
            'customers' => Customer::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'employees' => Employee::where('is_active', true)->orderBy('name')->get(),
            'accounts' => AccountingAccount::where('is_group', false)->where('is_active', true)->orderBy('code')->get(),
        ];
    }
}
