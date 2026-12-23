<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPayout;
use App\Models\CustomerPayoutPayment;
use App\Models\JewelryItem;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\CustomerPayoutEntitlementService;
use App\Services\DailyClosingService;
use App\Services\EmployeeScopeService;
use App\Services\PurchaseDocumentPostingService;
use App\Support\NumberToArabicWords;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerPayoutController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['draft', 'partial', 'paid', 'canceled'], true)
            ? $request->query('status')
            : 'all';
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
            'party_type' => in_array($request->query('party_type'), ['customer', 'supplier'], true) ? $request->query('party_type') : '',
            'cash_account_id' => filter_var($request->query('cash_account_id'), FILTER_VALIDATE_INT) ?: '',
            'amount_min' => is_numeric($request->query('amount_min')) ? max((float) $request->query('amount_min'), 0) : '',
            'amount_max' => is_numeric($request->query('amount_max')) ? max((float) $request->query('amount_max'), 0) : '',
            'item_q' => trim((string) $request->query('item_q', '')),
        ];

        $query = CustomerPayout::with('customer', 'supplier')
            ->withCount('lines')
            ->withSum(['postedPayments as paid_amount'], 'amount');

        if ($filters['q'] !== '') {
            $query->where(function ($subQuery) use ($filters) {
                $term = $filters['q'];
                $subQuery->where('payout_no', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($partyQuery) => $partyQuery
                        ->where('name', 'like', "%{$term}%")
                        ->orWhere('number', 'like', "%{$term}%"))
                    ->orWhereHas('supplier', fn ($partyQuery) => $partyQuery
                        ->where('name', 'like', "%{$term}%")
                        ->orWhere('number', 'like', "%{$term}%"));
            });
        }
        if ($filters['date_from'] !== '') {
            $query->whereDate('payout_date', '>=', $filters['date_from']);
        }
        if ($filters['date_to'] !== '') {
            $query->whereDate('payout_date', '<=', $filters['date_to']);
        }
        if ($filters['party_type'] !== '') {
            $query->where('party_type', $filters['party_type']);
        }
        if ($filters['cash_account_id'] !== '') {
            $query->where(function ($cashQuery) use ($filters) {
                $cashQuery->where('cash_account_id', $filters['cash_account_id'])
                    ->orWhereHas('postedPayments', fn ($paymentQuery) => $paymentQuery->where('cash_account_id', $filters['cash_account_id']));
            });
        }
        if ($filters['amount_min'] !== '') {
            $query->where('total_amount', '>=', $filters['amount_min']);
        }
        if ($filters['amount_max'] !== '') {
            $query->where('total_amount', '<=', $filters['amount_max']);
        }
        if ($filters['item_q'] !== '') {
            $query->whereHas('lines.jewelryItem', function ($itemQuery) use ($filters) {
                $term = $filters['item_q'];
                $itemQuery->where(function ($identifierQuery) use ($term) {
                    $identifierQuery->where('item_code', 'like', "%{$term}%")
                        ->orWhere('extra_number', 'like', "%{$term}%")
                        ->orWhere('model_number', 'like', "%{$term}%")
                        ->orWhere('name', 'like', "%{$term}%");
                });
            });
        }

        if (in_array($status, ['draft', 'canceled'], true)) {
            $query->where('status', $status);
        } elseif ($status === 'partial') {
            $query->where('status', 'posted')
                ->whereRaw('(select coalesce(sum(amount), 0) from customer_payout_payments where customer_payout_payments.customer_payout_id = customer_payouts.id and customer_payout_payments.status = ?) < customer_payouts.total_amount', ['posted']);
        } elseif ($status === 'paid') {
            $query->where('status', 'posted')
                ->whereRaw('(select coalesce(sum(amount), 0) from customer_payout_payments where customer_payout_payments.customer_payout_id = customer_payouts.id and customer_payout_payments.status = ?) >= customer_payouts.total_amount', ['posted']);
        }

        $payouts = $query->latest()->orderByDesc('id')->paginate(20)->withQueryString();

        $summary = [
            'total' => CustomerPayout::count(),
            'draft' => CustomerPayout::where('status', 'draft')->count(),
            'posted_value' => (float) CustomerPayoutPayment::where('status', 'posted')->sum('amount'),
        ];
        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();

        return view('customer-payouts.index', compact('payouts', 'status', 'filters', 'summary', 'cashAccounts'));
    }

    public function create(Request $request)
    {
        $validated = $request->validate([
            'party_type' => ['required', 'in:customer,supplier'],
            'party_id' => ['required', 'integer'],
        ]);

        $items = $this->unpaidItemsFor($validated['party_type'], $validated['party_id']);

        if ($items->isEmpty()) {
            return redirect()->route('unpaid-items.index')->with('error', 'لا توجد قطع مستحقة الدفع لهذا الطرف حاليًا.');
        }

        $party = $validated['party_type'] === 'customer'
            ? Customer::findOrFail($validated['party_id'])
            : Supplier::findOrFail($validated['party_id']);

        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();
        $breakdowns = app(CustomerPayoutEntitlementService::class)->breakdowns($items);
        $total = round($breakdowns->sum('total_due'), 2);

        return view('customer-payouts.create', [
            'items' => $items,
            'party' => $party,
            'partyType' => $validated['party_type'],
            'cashAccounts' => $cashAccounts,
            'total' => $total,
            'breakdowns' => $breakdowns,
        ]);
    }

    public function store(Request $request, PurchaseDocumentPostingService $service)
    {
        $validated = $request->validate([
            'party_type' => ['required', 'in:customer,supplier'],
            'party_id' => ['required', 'integer'],
            'payout_date' => ['required', 'date'],
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['required', 'integer', 'distinct', TenantRule::exists('jewelry_items')],
            'payment_amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        app(DailyClosingService::class)->assertDateOpen($validated['payout_date'], 'payout_date');
        if (! app(EmployeeScopeService::class)->canUseCashAccount((int) $validated['cash_account_id'])) {
            abort(403, 'غير مصرح لك باستخدام هذا الصندوق.');
        }

        $payout = DB::transaction(function () use ($validated, $service) {
            $items = JewelryItem::query()
                ->whereIn('id', $validated['item_ids'])
                ->lockForUpdate()
                ->with('category', 'offerVoucherLine.offerVoucher')
                ->get();

            if ($items->count() !== count($validated['item_ids'])) {
                throw ValidationException::withMessages(['item_ids' => 'إحدى القطع المختارة غير موجودة.']);
            }

            foreach ($items as $item) {
                $voucher = $item->offerVoucherLine?->offerVoucher;
                $voucherPartyId = $voucher?->party_type === 'customer' ? $voucher?->customer_id : $voucher?->supplier_id;
                $alreadyReserved = $item->customerPayoutLines()
                    ->whereHas('customerPayout', fn ($query) => $query->where('status', '!=', 'canceled'))
                    ->exists();

                if (! $voucher
                    || $voucher->party_type !== $validated['party_type']
                    || (int) $voucherPartyId !== (int) $validated['party_id']
                    || $item->status !== 'sold'
                    || ! in_array($item->payout_status, ['unpaid', 'partial'], true)
                    || $alreadyReserved) {
                    throw ValidationException::withMessages([
                        'item_ids' => 'القطعة "'.$item->item_code.'" لم تعد متاحة لهذا السند أو دخلت في تسوية أخرى.',
                    ]);
                }
                if (! app(EmployeeScopeService::class)->canUseWarehouse((int) $item->warehouse_id)) {
                    abort(403, 'غير مصرح لك باستخدام مستودع القطعة "'.$item->item_code.'".');
                }
            }

            $breakdowns = app(CustomerPayoutEntitlementService::class)->breakdowns($items);
            $total = round($breakdowns->sum('total_due'), 2);
            if ((float) $validated['payment_amount'] > $total + 0.001) {
                throw ValidationException::withMessages([
                    'payment_amount' => 'مبلغ الدفعة يتجاوز إجمالي المستحق المحدد ('.number_format($total, 2).' ر.س).',
                ]);
            }

            $payout = CustomerPayout::create([
                'payout_no' => CustomerPayout::nextNumber(),
                'party_type' => $validated['party_type'],
                'customer_id' => $validated['party_type'] === 'customer' ? $validated['party_id'] : null,
                'supplier_id' => $validated['party_type'] === 'supplier' ? $validated['party_id'] : null,
                'payout_date' => $validated['payout_date'],
                'cash_account_id' => $validated['cash_account_id'],
                'total_amount' => $total,
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($items->sortBy('id') as $item) {
                $breakdown = $breakdowns->get($item->id);
                $payout->lines()->create([
                    'jewelry_item_id' => $item->id,
                    'offer_voucher_line_id' => $item->offer_voucher_line_id,
                    'amount' => $breakdown['total_due'],
                    'cost_amount' => $breakdown['cost'],
                    'sale_amount' => $breakdown['sale'],
                    'profit_amount' => $breakdown['profit'],
                    'profit_share_percent' => $breakdown['percent'],
                    'profit_share_amount' => $breakdown['share'],
                ]);
            }

            $service->addCustomerPayoutPayment(
                $payout,
                (float) $validated['payment_amount'],
                $validated['payout_date'],
                (int) $validated['cash_account_id'],
                $validated['notes'] ?? null,
            );

            return $payout;
        });

        return redirect()->route('customer-payouts.show', $payout)->with('status', 'تم إنشاء السند وترحيل الدفعة الأولى بنجاح.');
    }

    public function edit(CustomerPayout $customerPayout)
    {
        if ($customerPayout->status !== 'draft') {
            return redirect()->route('customer-payouts.show', $customerPayout);
        }

        $customerPayout->load(['customer', 'supplier']);

        return view('customer-payouts.edit', [
            'customerPayout' => $customerPayout,
            'cashAccounts' => app(EmployeeScopeService::class)->cashAccounts(),
        ]);
    }

    public function update(Request $request, CustomerPayout $customerPayout)
    {
        $this->ensureDraft($customerPayout);

        $validated = $request->validate([
            'payout_date' => ['required', 'date'],
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        app(DailyClosingService::class)->assertDateOpen($validated['payout_date'], 'payout_date');
        if (! app(EmployeeScopeService::class)->canUseCashAccount((int) $validated['cash_account_id'])) {
            abort(403, 'غير مصرح لك باستخدام هذا الصندوق.');
        }

        $customerPayout->update([
            'payout_date' => $validated['payout_date'],
            'cash_account_id' => $validated['cash_account_id'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('customer-payouts.show', $customerPayout)->with('status', 'تم تحديث السند.');
    }

    private function ensureDraft(CustomerPayout $customerPayout): void
    {
        abort_if($customerPayout->status !== 'draft', 422, 'لا يمكن التعديل على سند مُرحّل.');
    }

    public function show(CustomerPayout $customerPayout)
    {
        $customerPayout->load([
            'customer', 'supplier', 'cashAccount', 'createdBy',
            'lines.jewelryItem.category', 'lines.offerVoucherLine', 'lines.allocations.payment',
            'payments.cashAccount', 'payments.createdBy', 'payments.journalEntry.lines.account',
            'payments.allocations.payoutLine.jewelryItem.category',
        ]);

        return view('customer-payouts.show', [
            'customerPayout' => $customerPayout,
            'cashAccounts' => app(EmployeeScopeService::class)->cashAccounts(),
        ]);
    }

    public function print(CustomerPayout $customerPayout)
    {
        $customerPayout->load(['customer', 'supplier', 'cashAccount', 'createdBy']);

        $template = PrintTemplate::resolveForType('customer_payout');
        $config = PrintTemplateController::mergeConfigFor('customer_payout', $template->config ?? []);
        $setting = Setting::current();
        $status = match ($customerPayout->settlementStatus()) {
            'paid' => 'مسدد',
            'partial' => 'مسدد جزئيًا',
            'canceled' => 'ملغى',
            'draft' => 'مسودة',
            default => 'غير مسدد',
        };
        $amount = (float) $customerPayout->total_amount;

        return view('print.voucher', [
            'voucherType' => 'customer_payout',
            'title' => 'سند صرف العميل',
            'docNo' => $customerPayout->payout_no,
            'docDate' => $customerPayout->payout_date,
            'partyLabel' => $customerPayout->party_type === 'customer' ? 'يصرف للعميل' : 'يصرف للمورد',
            'partyName' => $customerPayout->partyName(),
            'cashAccount' => optional($customerPayout->cashAccount)->name ?? '—',
            'counterAccount' => 'مستحقات الطرف',
            'purpose' => 'صرف وتسوية مستحقات الطرف',
            'method' => 'صرف من الصندوق',
            'reference' => $customerPayout->payout_no,
            'status' => $status,
            'amount' => $amount,
            'amountInWords' => NumberToArabicWords::amountInWords(
                $amount,
                $setting->currency === 'ر.س' ? 'ريال سعودي' : (string) $setting->currency
            ),
            'notes' => $customerPayout->notes,
            'config' => $config,
            'setting' => $setting,
        ]);
    }

    public function addPayment(
        Request $request,
        CustomerPayout $customerPayout,
        PurchaseDocumentPostingService $service,
    ) {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'cash_account_id' => ['required', TenantRule::exists('cash_accounts')],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        app(DailyClosingService::class)->assertDateOpen($validated['payment_date'], 'payment_date');
        if (! app(EmployeeScopeService::class)->canUseCashAccount((int) $validated['cash_account_id'])) {
            abort(403, 'غير مصرح لك باستخدام هذا الصندوق.');
        }

        try {
            $payment = $service->addCustomerPayoutPayment(
                $customerPayout,
                (float) $validated['amount'],
                $validated['payment_date'],
                (int) $validated['cash_account_id'],
                $validated['notes'] ?? null,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput()->with('open_payment_modal', true);
        }

        return redirect()->route('customer-payouts.show', $customerPayout)
            ->with('status', 'تم ترحيل الدفعة '.$payment->payment_no.' بنجاح.');
    }

    public function printPayment(CustomerPayout $customerPayout, CustomerPayoutPayment $payment)
    {
        abort_unless((int) $payment->customer_payout_id === (int) $customerPayout->id, 404);

        $customerPayout->loadMissing('customer', 'supplier');
        $payment->load(['cashAccount', 'createdBy']);

        $template = PrintTemplate::resolveForType('customer_payout');
        $config = PrintTemplateController::mergeConfigFor('customer_payout', $template->config ?? []);
        $setting = Setting::current();
        $amount = (float) $payment->amount;
        $status = ['draft' => 'مسودة', 'posted' => 'مُرحّل', 'canceled' => 'ملغى'][$payment->status] ?? $payment->status;

        return view('print.voucher', [
            'voucherType' => 'customer_payout',
            'title' => 'سند صرف العميل',
            'docNo' => $payment->payment_no,
            'docDate' => $payment->payment_date,
            'partyLabel' => $customerPayout->party_type === 'customer' ? 'يصرف للعميل' : 'يصرف للمورد',
            'partyName' => $customerPayout->partyName(),
            'cashAccount' => optional($payment->cashAccount)->name ?? '—',
            'counterAccount' => 'مستحقات الطرف',
            'purpose' => 'دفعة من سند صرف العميل '.$customerPayout->payout_no,
            'method' => 'صرف من الصندوق',
            'reference' => $customerPayout->payout_no,
            'status' => $status,
            'amount' => $amount,
            'amountInWords' => NumberToArabicWords::amountInWords(
                $amount,
                $setting->currency === 'ر.س' ? 'ريال سعودي' : (string) $setting->currency
            ),
            'notes' => $payment->notes,
            'config' => $config,
            'setting' => $setting,
        ]);
    }

    public function post(CustomerPayout $customerPayout, PurchaseDocumentPostingService $service)
    {
        try {
            $service->postCustomerPayout($customerPayout);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('customer-payouts.show', $customerPayout)->with('status', 'تم ترحيل سند الصرف.');
    }

    public function cancel(CustomerPayout $customerPayout)
    {
        abort_if($customerPayout->status !== 'draft', 422, 'لا يمكن الإلغاء.');

        $customerPayout->update(['status' => 'canceled']);

        return back()->with('status', 'تم إلغاء السند.');
    }

    private function unpaidItemsFor(string $partyType, int $partyId)
    {
        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();

        return JewelryItem::query()
            ->whereIn('payout_status', ['unpaid', 'partial'])
            ->where('status', 'sold')
            ->when($allowedWarehouseIds !== null, fn ($query) => $query->whereIn('warehouse_id', $allowedWarehouseIds))
            ->whereDoesntHave('customerPayoutLines.customerPayout', fn ($query) => $query->where('status', '!=', 'canceled'))
            ->whereHas('offerVoucherLine.offerVoucher', function ($q) use ($partyType, $partyId) {
                $q->where('party_type', $partyType);
                $partyType === 'customer' ? $q->where('customer_id', $partyId) : $q->where('supplier_id', $partyId);
            })
            ->with('category', 'offerVoucherLine.offerVoucher')
            ->get();
    }
}
