<?php

namespace App\Http\Controllers;

use App\Models\CardType;
use App\Models\Customer;
use App\Models\CustomerReservation;
use App\Models\JewelryItem;
use App\Models\PrintTemplate;
use App\Models\ReceiptVoucher;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Services\CustomerReservationService;
use App\Services\EmployeeScopeService;
use App\Support\DepositAccountOptions;
use App\Support\PrintableLine;
use App\Support\PrintSummary;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerReservationController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = in_array($request->query('status'), ['active', 'partially_refunded', 'purchased', 'refunded'], true)
            ? $request->query('status') : 'all';

        $reservations = CustomerReservation::with(['customer', 'jewelryItem'])
            ->when($search !== '', fn ($q) => $q->where(function ($sq) use ($search) {
                $sq->where('reservation_no', 'like', "%{$search}%")
                    ->orWhere('walk_in_name', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('jewelryItem', fn ($iq) => $iq->where('item_code', 'like', "%{$search}%"));
            }))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()->paginate(20)->withQueryString();

        $summary = [
            'active' => CustomerReservation::whereIn('status', ['active', 'partially_refunded'])->count(),
            'deposits' => (float) CustomerReservation::whereIn('status', ['active', 'partially_refunded'])->sum('deposit_amount')
                - (float) CustomerReservation::whereIn('status', ['active', 'partially_refunded'])->sum('deposit_refunded'),
            'expired' => CustomerReservation::whereIn('status', ['active', 'partially_refunded'])->where('expires_at', '<', now())->count(),
        ];

        return view('customer-reservations.index', compact('reservations', 'search', 'status', 'summary'));
    }

    public function create()
    {
        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();
        $allowedCashAccountIds = $cashAccounts->pluck('id');
        $depositAccounts = DepositAccountOptions::accounts();
        $fallbackDepositAccountId = $depositAccounts
            ->firstWhere('code', CustomerReservationService::DEPOSIT_ACCOUNT_CODE)?->id;

        return view('customer-reservations.create', [
            'cashAccounts' => $cashAccounts,
            'cardTypes' => CardType::where('is_active', true)->orderBy('name')->get(),
            'warehousePaymentDefaults' => Warehouse::where('type', 'inventory')->get()->mapWithKeys(fn (Warehouse $warehouse) => [
                $warehouse->id => [
                    'cash' => $allowedCashAccountIds->contains($warehouse->default_cash_account_id) ? $warehouse->default_cash_account_id : null,
                    'transfer' => $allowedCashAccountIds->contains($warehouse->default_transfer_account_id) ? $warehouse->default_transfer_account_id : null,
                    'card' => $allowedCashAccountIds->contains($warehouse->default_card_account_id) ? $warehouse->default_card_account_id : null,
                ],
            ]),
            'depositAccounts' => $depositAccounts,
            'defaultDepositAccountId' => $fallbackDepositAccountId,
            'warehouseDepositDefaults' => Warehouse::whereNotNull('deposit_account_id')->pluck('deposit_account_id', 'id')
                ->map(fn ($accountId) => $depositAccounts->contains('id', $accountId) ? $accountId : $fallbackDepositAccountId),
            'initialItems' => $this->initialItemsFromOldInput(),
            'selectedCustomer' => old('customer_id') ? Customer::find(old('customer_id')) : null,
        ]);
    }

    public function store(Request $request, CustomerReservationService $service)
    {
        $firstLine = collect($request->input('lines', []))->first();
        $itemId = $firstLine['jewelry_item_id'] ?? null;
        // سعر الوحدة اختياري — لو تُرك فاضي يؤخذ سعر البيع المسجّل ببطاقة القطعة
        $unitPrice = $firstLine['unit_price'] ?? null;
        if ($unitPrice === null || $unitPrice === '') {
            $unitPrice = $itemId ? JewelryItem::whereKey($itemId)->value('sell_price') : null;
        }
        $request->merge(['jewelry_item_id' => $itemId, 'agreed_price' => $unitPrice]);
        $validated = $request->validate([
            'customer_type' => ['required', 'in:registered,walk_in'],
            'customer_id' => ['nullable', TenantRule::exists('customers'), 'required_if:customer_type,registered'],
            'walk_in_name' => ['nullable', 'string', 'max:150', 'required_if:customer_type,walk_in'],
            'walk_in_phone' => ['nullable', 'string', 'max:30'],
            'jewelry_item_id' => ['required', TenantRule::exists('jewelry_items')],
            'agreed_price' => ['required', 'numeric', 'min:0.01'],
            'lines' => ['required', 'array', 'size:1'],
            'lines.*.jewelry_item_id' => ['required', 'integer', TenantRule::exists('jewelry_items')],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0.01'],
            'deposit_amount' => ['required', 'numeric', 'min:0.01', 'lte:agreed_price'],
            'expires_at' => ['required', 'date', 'after:now'],
            'payment_mode' => ['required', 'in:single,split'],
            'cash_account_id' => ['nullable', TenantRule::exists('cash_accounts'), 'required_if:payment_mode,single'],
            'payment_method' => ['nullable', 'in:cash,transfer,card', 'required_if:payment_mode,single'],
            'card_type_id' => ['nullable', TenantRule::exists('card_types')],
            'payment_splits' => ['nullable', 'array', 'required_if:payment_mode,split', 'min:2'],
            'payment_splits.*.method' => ['required_with:payment_splits', 'in:cash,transfer,card'],
            'payment_splits.*.cash_account_id' => ['required_with:payment_splits', TenantRule::exists('cash_accounts')],
            'payment_splits.*.card_type_id' => ['nullable', TenantRule::exists('card_types')],
            'payment_splits.*.amount' => ['required_with:payment_splits', 'numeric', 'min:0.01'],
            'deposit_account_id' => ['nullable', Rule::in(DepositAccountOptions::ids()->all())],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], $this->storeMessages());

        $payment = $this->resolvePayment($validated, (float) $validated['deposit_amount']);
        $validated = [...$validated, ...$payment, 'refundable' => true];
        $cashAccountIds = collect($validated['payment_allocations'] ?: [[
            'cash_account_id' => $validated['cash_account_id'],
        ]])->pluck('cash_account_id')->unique();
        foreach ($cashAccountIds as $cashAccountId) {
            if (! app(EmployeeScopeService::class)->canUseCashAccount((int) $cashAccountId)) {
                throw ValidationException::withMessages(['cash_account_id' => 'أحد الحسابات المالية المحددة غير مسموح لك باستخدامه.']);
            }
        }
        if ($validated['customer_type'] === 'registered') {
            $validated['walk_in_name'] = $validated['walk_in_phone'] = null;
        } else {
            $validated['customer_id'] = null;
        }
        unset($validated['customer_type'], $validated['lines'], $validated['payment_mode'], $validated['payment_splits']);

        $reservation = $service->create($validated);

        return redirect()->route('customer-reservations.show', $reservation)->with('status', 'تم حجز القطعة وترحيل سند قبض العربون.');
    }

    public function show(CustomerReservation $customerReservation)
    {
        $customerReservation->load([
            'customer', 'jewelryItem.category', 'cashAccount', 'receiptVoucher', 'depositAccount',
            'refunds.cashAccount', 'refunds.paymentVoucher', 'salesInvoice',
            'payments.cashAccount', 'payments.receiptVoucher',
        ]);
        $receiptVoucherIds = collect($customerReservation->payment_allocations ?? [])
            ->pluck('receipt_voucher_id')->filter()->prepend($customerReservation->receipt_voucher_id)->filter()->unique();
        $receiptVouchers = ReceiptVoucher::with('cashAccount')->whereIn('id', $receiptVoucherIds)->get()->keyBy('id');

        return view('customer-reservations.show', [
            'reservation' => $customerReservation,
            'cashAccounts' => app(EmployeeScopeService::class)->cashAccounts(),
            'receiptVouchers' => $receiptVouchers,
        ]);
    }

    public function print(CustomerReservation $customerReservation)
    {
        $customerReservation->load([
            'customer', 'createdBy', 'jewelryItem.category', 'jewelryItem.images',
            'jewelryItem.variantValues.definition',
        ]);

        $template = PrintTemplate::resolveForType('customer_reservation');
        $config = PrintTemplateController::mergeConfigFor('customer_reservation', $template->config ?? []);
        $setting = Setting::current();
        $methodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
        $allocations = collect($customerReservation->payment_allocations ?? []);
        $allocationVouchers = ReceiptVoucher::with('cashAccount')
            ->whereIn('id', $allocations->pluck('receipt_voucher_id')->filter())->get()->keyBy('id');
        $isMixedPayment = $allocations->count() > 1;
        $method = $isMixedPayment ? 'مختلط' : ($methodLabels[$customerReservation->payment_method] ?? $customerReservation->payment_method);
        $paymentBreakdown = $isMixedPayment ? $allocations->map(function (array $allocation) use ($allocationVouchers, $methodLabels) {
            $voucher = $allocationVouchers->get($allocation['receipt_voucher_id'] ?? null);

            return ($methodLabels[$allocation['method']] ?? $allocation['method'])
                .' '.number_format((float) $allocation['amount'], 2).' ر.س'
                .($voucher?->cashAccount ? ' ('.$voucher->cashAccount->name.')' : '');
        })->implode(' + ') : null;
        $notes = collect([
            'العربون: '.number_format((float) $customerReservation->deposit_amount, 2).' ر.س',
            'المتبقي على العميل: '.number_format($customerReservation->remainingPrice(), 2).' ر.س',
            'الحجز حتى: '.$customerReservation->expires_at->format('Y/m/d H:i'),
            'طريقة الدفع: '.$method,
            $paymentBreakdown ? 'تفصيل الدفع: '.$paymentBreakdown : null,
            $customerReservation->refundable ? 'العربون قابل للاسترداد' : 'العربون غير قابل للاسترداد',
            $customerReservation->notes,
        ])->filter()->implode(' — ');

        $summary = new PrintSummary(
            docNo: $customerReservation->reservation_no,
            docDate: $customerReservation->created_at,
            status: $customerReservation->status,
            partyName: $customerReservation->partyName(),
            subtotal: (float) $customerReservation->agreed_price,
            tax: (float) $customerReservation->deposit_refunded,
            total: (float) $customerReservation->deposit_amount,
            notes: $notes,
            paymentMethod: $isMixedPayment ? 'mixed' : $customerReservation->payment_method,
            partyPhone: $customerReservation->customer?->phone ?: $customerReservation->walk_in_phone,
            partyAddress: $customerReservation->customer?->address,
            partyTaxNumber: $customerReservation->customer?->tax_number,
            partyCommercialRegister: $customerReservation->customer?->commercial_register,
            sellerName: $customerReservation->createdBy?->name,
            partyCode: $customerReservation->customer?->number,
        );
        $lines = collect([new PrintableLine(
            jewelryItem: $customerReservation->jewelryItem,
            unitPrice: (float) $customerReservation->agreed_price,
            lineTotal: (float) $customerReservation->agreed_price,
        )]);
        $qrDataUri = $config['show_qr_code']
            ? PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, (float) $customerReservation->deposit_amount)
            : null;

        return view('print.customer-reservation', compact('summary', 'lines', 'config', 'setting', 'qrDataUri'));
    }

    public function refund(Request $request, CustomerReservation $customerReservation, CustomerReservationService $service)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'method' => ['required', Rule::in(['cash', 'transfer', 'card'])],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        if (! app(EmployeeScopeService::class)->canUseCashAccount((int) $validated['cash_account_id'])) {
            throw ValidationException::withMessages(['cash_account_id' => 'الحساب المالي المحدد غير مسموح لك باستخدامه.']);
        }
        $service->refund($customerReservation, $validated);

        return back()->with('status', 'تم استرداد العربون وإنشاء سند صرف مُرحّل.');
    }

    public function addPayment(Request $request, CustomerReservation $customerReservation, CustomerReservationService $service)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'method' => ['required', Rule::in(['cash', 'transfer', 'card'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'أدخل مبلغ الدفعة.',
            'amount.min' => 'مبلغ الدفعة يجب أن يكون أكبر من صفر.',
            'cash_account_id.required' => 'اختر الحساب المستلم للدفعة.',
        ]);
        if (! app(EmployeeScopeService::class)->canUseCashAccount((int) $validated['cash_account_id'])) {
            throw ValidationException::withMessages(['cash_account_id' => 'الحساب المالي المحدد غير مسموح لك باستخدامه.']);
        }
        $reservation = $service->addPayment($customerReservation, $validated);
        $voucher = $reservation->payments->last()?->receiptVoucher;

        return back()->with('status', 'تمت إضافة الدفعة وترحيل سند القبض'.($voucher ? ' '.$voucher->voucher_no : '').'.');
    }

    public function extend(Request $request, CustomerReservation $customerReservation, CustomerReservationService $service)
    {
        $validated = $request->validate(['expires_at' => ['required', 'date', 'after:now']]);
        $service->extend($customerReservation, $validated['expires_at']);

        return back()->with('status', 'تم تمديد مدة الحجز.');
    }

    /**
     * رسائل التحقق بالعربي — ما فيه ملف لغة عربي للتحقق بالمشروع، ورسائل Laravel
     * الافتراضية تظهر إنجليزية بواجهة عربية بالكامل.
     */
    private function storeMessages(): array
    {
        return [
            'customer_id.required_if' => 'اختر العميل المسجّل.',
            'walk_in_name.required_if' => 'أدخل اسم العميل النقدي.',
            'jewelry_item_id.required' => 'اختر القطعة المراد حجزها.',
            'lines.required' => 'اختر القطعة المراد حجزها.',
            'lines.size' => 'الحجز يقبل قطعة واحدة فقط.',
            'lines.*.unit_price.numeric' => 'سعر الوحدة يجب أن يكون رقمًا.',
            'lines.*.unit_price.min' => 'سعر الوحدة يجب أن يكون أكبر من صفر.',
            'agreed_price.required' => 'أدخل سعر الوحدة — القطعة المختارة ما لها سعر بيع مسجّل ببطاقتها.',
            'agreed_price.min' => 'السعر المتفق عليه يجب أن يكون أكبر من صفر.',
            'deposit_amount.required' => 'أدخل مبلغ العربون.',
            'deposit_amount.min' => 'مبلغ العربون يجب أن يكون أكبر من صفر.',
            'deposit_amount.lte' => 'مبلغ العربون لا يمكن أن يتجاوز السعر المتفق عليه.',
            'expires_at.required' => 'حدد تاريخ انتهاء الحجز.',
            'expires_at.after' => 'تاريخ انتهاء الحجز يجب أن يكون بالمستقبل.',
            'cash_account_id.required_if' => 'اختر الحساب المستلم للعربون.',
            'payment_method.required_if' => 'اختر طريقة الدفع.',
            'payment_splits.required_if' => 'أضف وسيلتي دفع على الأقل للدفع المختلط.',
            'payment_splits.min' => 'الدفع المختلط يحتاج وسيلتين على الأقل.',
            'payment_splits.*.amount.required_with' => 'أدخل مبلغ كل وسيلة دفع.',
            'payment_splits.*.cash_account_id.required_with' => 'اختر الحساب المستلم لكل وسيلة دفع.',
            'deposit_account_id.in' => 'حساب ترحيل العربون المختار غير متاح للاختيار.',
        ];
    }

    private function initialItemsFromOldInput(): array
    {
        $oldLines = collect(old('lines', []));
        if ($oldLines->isEmpty()) {
            return [];
        }

        return JewelryItem::with(['category', 'images', 'variantValues.definition'])
            ->whereIn('id', $oldLines->pluck('jewelry_item_id')->filter())
            ->get()
            ->map(function (JewelryItem $item) use ($oldLines) {
                $line = $oldLines->firstWhere('jewelry_item_id', $item->id) ?? [];
                $image = $item->images->first();

                return [
                    'id' => $item->id, 'item_code' => $item->item_code,
                    'warehouse_id' => $item->warehouse_id,
                    'name' => $item->name ?: $item->category?->name,
                    'category' => $item->category?->name, 'sell_price' => (float) $item->sell_price,
                    'cost' => (float) $item->cost, 'condition' => $item->condition,
                    'card_price' => $item->card_price !== null ? (float) $item->card_price : null,
                    'image' => $image ? Storage::url($image->path) : null,
                    'extra_number' => $item->extra_number, 'model_number' => $item->model_number,
                    'karat' => $item->karat, 'weight_g' => $item->weight_g,
                    'variants' => $item->variantValues->map(fn ($value) => [
                        'label' => $value->definition?->name, 'value' => $value->value,
                    ])->filter(fn ($value) => $value['label'])->values(),
                    'unit_price' => (float) ($line['unit_price'] ?? $item->sell_price),
                ];
            })->values()->all();
    }

    private function resolvePayment(array $validated, float $depositAmount): array
    {
        if (($validated['payment_mode'] ?? 'single') !== 'split') {
            return [
                'payment_method' => $validated['payment_method'],
                'cash_account_id' => (int) $validated['cash_account_id'],
                'card_type_id' => $validated['payment_method'] === 'card' ? ($validated['card_type_id'] ?? null) : null,
                'payment_allocations' => null,
            ];
        }

        $splits = collect($validated['payment_splits'])->values();
        $sum = round((float) $splits->sum('amount'), 2);
        if (abs($sum - round($depositAmount, 2)) > 0.01) {
            throw ValidationException::withMessages([
                'payment_splits' => 'مجموع الدفعات ('.number_format($sum, 2).') يجب أن يساوي مبلغ العربون ('.number_format($depositAmount, 2).').',
            ]);
        }

        $allocations = $splits->map(fn (array $split) => [
            'method' => $split['method'],
            'cash_account_id' => (int) $split['cash_account_id'],
            'card_type_id' => $split['method'] === 'card' ? ((int) ($split['card_type_id'] ?? 0) ?: null) : null,
            'amount' => round((float) $split['amount'], 2),
        ])->all();
        $first = $allocations[0];

        return [
            'payment_method' => $first['method'],
            'cash_account_id' => $first['cash_account_id'],
            'card_type_id' => $first['card_type_id'],
            'payment_allocations' => $allocations,
        ];
    }
}
