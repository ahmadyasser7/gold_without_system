<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Exhibition;
use App\Models\PaymentVoucher;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\CashDocumentPostingService;
use App\Services\CashVoucherExcelImportService;
use App\Services\DailyClosingService;
use App\Services\EmployeeScopeService;
use App\Services\ExhibitionCashBoxService;
use App\Services\PaymentVoucherDueService;
use App\Support\NumberToArabicWords;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PaymentVoucherController extends Controller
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
            'payee' => in_array($request->query('payee'), ['customer', 'supplier', 'employee', 'other'], true) ? (string) $request->query('payee') : '',
            'per' => in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : 20,
        ];
        $applyFilters = function ($q) use ($search, $filters) {
            return $q->when($search !== '', fn ($q) => $q->where(function ($sq) use ($search) {
                $sq->where('voucher_no', 'like', "%{$search}%")
                    ->orWhere('payee_name', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('supplier', fn ($sqq) => $sqq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('employee', fn ($eq) => $eq->where('name', 'like', "%{$search}%"));
            }))
                ->when($filters['from'] !== '', fn ($q) => $q->whereDate('voucher_date', '>=', $filters['from']))
                ->when($filters['to'] !== '', fn ($q) => $q->whereDate('voucher_date', '<=', $filters['to']))
                ->when($filters['method'] !== '', fn ($q) => $q->where('method', $filters['method']))
                ->when($filters['cash'] !== '', fn ($q) => $q->where('cash_account_id', $filters['cash']))
                ->when($filters['payee'] !== '', fn ($q) => $q->where('payee_type', $filters['payee']));
        };
        $statusCounts = ['all' => 0, 'draft' => 0, 'posted' => 0, 'canceled' => 0];
        foreach ($applyFilters(PaymentVoucher::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status') as $k => $c) {
            $statusCounts[$k] = (int) $c;
            $statusCounts['all'] += (int) $c;
        }

        $vouchers = $applyFilters(PaymentVoucher::with(['journalEntry:id,entry_no', 'cashAccount', 'customer', 'supplier', 'employee', 'returnReceiptVoucher', 'returnedReceiptVoucher']))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->paginate($filters['per'])
            ->withQueryString();

        $summary = [
            'total' => PaymentVoucher::count(),
            'draft' => PaymentVoucher::where('status', 'draft')->count(),
            'posted_amount' => (float) PaymentVoucher::where('status', 'posted')->sum('amount'),
        ];

        $editingVoucher = $request->filled('edit')
            ? PaymentVoucher::whereIn('status', ['draft', 'posted'])->find($request->query('edit'))
            : null;

        return view('accounting.payment-vouchers.index', compact('vouchers', 'search', 'status', 'summary', 'editingVoucher', 'statusCounts', 'filters') + $this->formData());
    }

    public function store(Request $request, CashDocumentPostingService $posting, ExhibitionCashBoxService $cashBoxService, PaymentVoucherDueService $dues)
    {
        $validated = $this->validated($request);
        // ربط اختياري بقطع مستحقة الدفع (عميل/مورد فقط): السند المرتبط يُحفظ ويُرحَّل بمعاملة واحدة وتُسجَّل تسويته على القطع.
        $dueItems = array_values(Arr::pull($validated, 'due_items') ?? []);
        if ($dueItems !== []) {
            if (! in_array($validated['payee_type'], ['customer', 'supplier'], true)
                || empty($validated[$validated['payee_type'].'_id'])
                || $request->filled('return_to_exhibition_id')) {
                throw ValidationException::withMessages(['due_items' => 'ربط القطع المستحقة متاح لسندات الصرف لعميل أو مورد محدد فقط.']);
            }
        }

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
            $posting->assertSufficientPaymentCash(
                CashAccount::findOrFail($validated['cash_account_id']),
                (float) $validated['amount'],
                $validated['voucher_date']
            );
        } catch (ValidationException $e) {
            if ($exhibition) {
                return redirect()->route('exhibitions.show', $exhibition)->with('error', collect($e->errors())->flatten()->first());
            }

            if ($dueItems !== []) {
                return back()->withInput()->withErrors(['due_items' => collect($e->errors())->flatten()->first()]);
            }

            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        try {
            // الإنشاء والترحيل بمعاملة واحدة — لو فشل postPayment() يُلغى إنشاء السند كله
            // بدل ما يبقى مسودة يتيمة بلا داعي.
            $voucher = DB::transaction(function () use ($validated, $exhibition, $posting, $dues, $dueItems) {
                $voucher = PaymentVoucher::create($validated + [
                    'voucher_no' => PaymentVoucher::nextNumber(),
                    'status' => 'draft',
                    'created_by_employee_id' => current_employee()?->id,
                ]);

                if ($dueItems !== []) {
                    // سند مرتبط بقطع: ترحيل فوري + تسجيل التسوية على القطع (بلا قيد إضافي) بنفس المعاملة.
                    $partyId = (int) $validated[$validated['payee_type'].'_id'];
                    $plan = $dues->plan($validated['payee_type'], $partyId, $dueItems, (float) $validated['amount']);
                    $voucher = $posting->postPayment($voucher, $dues->debitSplits($plan, $voucher->voucher_no));
                    $dues->apply($voucher, $plan);

                    return $voucher;
                }

                return $exhibition ? $posting->postPayment($voucher) : $voucher;
            });
        } catch (ValidationException $e) {
            if ($exhibition) {
                return redirect()->route('exhibitions.show', $exhibition)->with('error', collect($e->errors())->flatten()->first());
            }
            if ($dueItems !== []) {
                // يعيد فتح نافذة السند بمدخلاته ورسالة الخطأ داخلها.
                return back()->withInput()->withErrors(['due_items' => collect($e->errors())->flatten()->first()]);
            }

            throw $e;
        }

        if ($dueItems !== []) {
            return redirect()->route('accounting.payment-vouchers.index')
                ->with('status', 'تم قيد وترحيل سند الصرف '.$voucher->voucher_no.' وتسوية '.count($dueItems).' قطعة مستحقة.');
        }

        if ($exhibition) {
            return redirect()->route('exhibitions.show', $exhibition)->with('status', 'تم قيد وترحيل سند الصرف '.$voucher->voucher_no.' على صندوق المعرض.');
        }

        return redirect()->route('accounting.payment-vouchers.index')->with('status', 'تم حفظ سند الصرف '.$voucher->voucher_no.' كمسودة.');
    }

    /**
     * بحث القطع المستحقة الدفع لطرف (عميل/مورد) لشاشة سند الصرف — نفس أرقام صفحة «قطع مستحقة الدفع».
     */
    public function dueItems(Request $request, PaymentVoucherDueService $dues)
    {
        $validated = $request->validate([
            'party_type' => ['required', 'in:customer,supplier'],
            'party_id' => ['required', 'integer', $request->query('party_type') === 'customer' ? TenantRule::exists('customers') : TenantRule::exists('suppliers')],
        ]);

        return response()->json($dues->lookup($validated['party_type'], (int) $validated['party_id']));
    }

    public function show(PaymentVoucher $paymentVoucher)
    {
        $paymentVoucher->load(['cashAccount', 'counterAccount', 'customer', 'supplier', 'employee', 'journalEntry', 'returnReceiptVoucher', 'returnedReceiptVoucher']);

        return view('accounting.vouchers.show', [
            'voucher' => $paymentVoucher,
            'voucherType' => 'payment',
            'linkedItems' => app(PaymentVoucherDueService::class)->linkedItems($paymentVoucher),
        ]);
    }

    public function update(Request $request, PaymentVoucher $paymentVoucher, CashDocumentPostingService $posting)
    {
        abort_if($paymentVoucher->status === 'canceled', 422, 'لا يمكن تعديل سند ملغى.');

        $validated = $this->validated($request);
        unset($validated['due_items']);
        $validated['correction_reason'] = $request->input('correction_reason');

        try {
            $posting->updatePayment($paymentVoucher, $validated);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('accounting.payment-vouchers.index')->with('status', 'تم تحديث سند الصرف '.$paymentVoucher->voucher_no.'.');
    }

    public function post(PaymentVoucher $paymentVoucher, CashDocumentPostingService $posting)
    {
        try {
            $posting->postPayment($paymentVoucher);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('status', 'تم ترحيل سند الصرف.');
    }

    public function returnReceipt(PaymentVoucher $paymentVoucher, CashDocumentPostingService $posting)
    {
        try {
            $receipt = $posting->returnPayment($paymentVoucher);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()
            ->route('accounting.receipt-vouchers.show', $receipt)
            ->with('status', 'تم إنشاء سند قبض إرجاع لسند الصرف '.$paymentVoucher->voucher_no.'.');
    }

    public function cancel(PaymentVoucher $paymentVoucher)
    {
        if ($paymentVoucher->status === 'posted') {
            return back()->with('error', 'لا يمكن إلغاء سند مُرحّل من هنا مباشرة.');
        }

        DB::transaction(function () use ($paymentVoucher) {
            $paymentVoucher->update(['status' => 'canceled']);
            app(PaymentVoucherDueService::class)->reverse($paymentVoucher);
        });

        return back()->with('status', 'تم إلغاء السند.');
    }

    public function print(PaymentVoucher $paymentVoucher)
    {
        $paymentVoucher->load(['cashAccount', 'counterAccount', 'customer', 'supplier', 'employee']);

        $methodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
        $statusLabels = ['draft' => 'مسودة', 'posted' => 'مُرحّل', 'canceled' => 'ملغى'];

        $template = PrintTemplate::resolveForType('payment_voucher');
        $config = PrintTemplateController::mergeConfigFor('payment_voucher', $template->config ?? []);
        $setting = Setting::current();

        return view('print.voucher', [
            'voucherType' => 'payment',
            'title' => 'سند الصرف',
            'docNo' => $paymentVoucher->voucher_no,
            'docDate' => $paymentVoucher->voucher_date,
            'partyLabel' => 'يصرف إلى',
            'partyName' => $paymentVoucher->payeeLabel(),
            'cashAccount' => optional($paymentVoucher->cashAccount)->name ?? '—',
            'counterAccount' => $paymentVoucher->counterAccount ? $paymentVoucher->counterAccount->code.' - '.$paymentVoucher->counterAccount->name_ar : '—',
            'purpose' => $this->purposeLabel($paymentVoucher),
            'method' => $methodLabels[$paymentVoucher->method] ?? $paymentVoucher->method,
            'reference' => $paymentVoucher->reference ?: '—',
            'status' => $statusLabels[$paymentVoucher->status] ?? $paymentVoucher->status,
            'amount' => (float) $paymentVoucher->amount,
            'notes' => $paymentVoucher->notes,
            'linkedItems' => app(PaymentVoucherDueService::class)->linkedItems($paymentVoucher),
            'config' => $config,
            'setting' => $setting,
            'amountInWords' => NumberToArabicWords::amountInWords(
                (float) $paymentVoucher->amount,
                $setting->currency === 'ر.س' ? 'ريال سعودي' : (string) $setting->currency
            ),
        ]);
    }

    private function purposeLabel(PaymentVoucher $paymentVoucher): string
    {
        return match ($paymentVoucher->payee_type) {
            'employee' => match ($paymentVoucher->employee_payment_type) {
                'salary' => 'راتب',
                'advance' => 'سلفة',
                'custody' => 'عهدة',
                'expense_reimbursement' => 'استرداد مصروف',
                default => 'صرف لموظف',
            },
            'supplier' => 'سداد مورد',
            'customer' => 'صرف لعميل',
            default => 'مصروف عام',
        };
    }

    public function importTemplate(CashVoucherExcelImportService $service)
    {
        $writer = new Xlsx($service->buildTemplate('payment'));

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'قالب-استيراد-سندات-صرف.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importUpload(Request $request, CashVoucherExcelImportService $service)
    {
        $request->validate(['excel_file' => ['required', 'file', 'mimes:xlsx,xls']]);

        $result = $service->parse($request->file('excel_file'), 'payment');

        if (empty($result['rows'])) {
            return back()->with('error', 'الملف لا يحتوي على أي صفوف صالحة للاستيراد.');
        }

        session(['payment_voucher_import' => $result['rows']]);

        $errorCount = collect($result['rows'])->filter(fn ($r) => ! empty($r['errors']))->count();
        $statusMsg = 'تم رفع الملف: '.count($result['rows']).' سند. راجعها قبل التأكيد.';
        if ($errorCount > 0) {
            $statusMsg .= ' ('.$errorCount.' سند يحتاج تصحيح)';
        }

        return redirect()->route('accounting.payment-vouchers.import-preview')->with('status', $statusMsg);
    }

    public function importPreview()
    {
        $rows = session('payment_voucher_import', []);

        if (empty($rows)) {
            return redirect()->route('accounting.payment-vouchers.index')->with('error', 'ما فيه ملف مرفوع حاليًا — ارفع ملف الإكسل أول.');
        }

        return view('accounting.payment-vouchers.import-preview', compact('rows'));
    }

    public function importStore(Request $request, CashDocumentPostingService $posting)
    {
        $rows = session('payment_voucher_import', []);
        $selected = (array) $request->input('rows', []);

        $created = 0;
        $failed = 0;

        foreach ($rows as $i => $row) {
            if (! in_array((string) $i, $selected, true) || ! empty($row['errors'])) {
                continue;
            }

            try {
                app(DailyClosingService::class)->assertDateOpen($row['voucher_date'], 'voucher_date');
                $posting->assertSufficientPaymentCash(
                    CashAccount::findOrFail($row['cash_account_id']),
                    (float) $row['amount'],
                    $row['voucher_date']
                );

                PaymentVoucher::create([
                    'voucher_no' => PaymentVoucher::nextNumber(),
                    'status' => 'draft',
                    'created_by_employee_id' => current_employee()?->id,
                    'cash_account_id' => $row['cash_account_id'],
                    'voucher_date' => $row['voucher_date'],
                    'payee_type' => 'other',
                    'payee_name' => $row['party_name'],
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

        session()->forget('payment_voucher_import');

        $statusMsg = "تم إنشاء {$created} سند صرف كمسودة.";
        if ($failed > 0) {
            $statusMsg .= " فشل {$failed} سند (تاريخ مُقفل أو رصيد الصندوق غير كافٍ).";
        }

        return redirect()->route('accounting.payment-vouchers.index')->with('status', $statusMsg);
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'voucher_date' => ['required', 'date'],
            'payee_type' => ['required', 'in:customer,supplier,employee,other'],
            'customer_id' => ['nullable', TenantRule::exists('customers')],
            'supplier_id' => ['nullable', TenantRule::exists('suppliers')],
            'employee_id' => ['nullable', TenantRule::exists('employees')],
            'employee_payment_type' => ['nullable', 'in:salary,advance,custody,expense_reimbursement'],
            'payee_name' => ['nullable', 'string', 'max:150'],
            'counter_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,transfer,card'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'due_items' => ['nullable', 'array', 'max:200'],
            'due_items.*.item_id' => ['required', 'integer', 'distinct', TenantRule::exists('jewelry_items')],
            'due_items.*.amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        app(DailyClosingService::class)->assertDateOpen($validated['voucher_date'], 'voucher_date');

        if (empty($validated['counter_account_id'])) {
            $validated['counter_account_id'] = app(\App\Services\VoucherCounterAccountResolver::class)
                ->forPayment($validated['payee_type'], $validated['customer_id'] ?? null, $validated['supplier_id'] ?? null);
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
