<?php

namespace App\Services;

use App\Models\CustomerPayout;
use App\Models\CustomerPayoutLine;
use App\Models\CustomerPayoutPayment;
use App\Models\CustomerPayoutPaymentAllocation;
use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\PaymentVoucher;
use App\Support\CustomerPayoutAllocation;
use App\Support\OfferItemSettlement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ربط «سند الصرف» العادي بالقطع المستحقة الدفع (اختياري):
 *
 *  - lookup(): القطع المستحقة لعميل/مورد بنفس أرقام صفحة «قطع مستحقة الدفع» (UnpaidDuesService) لعرضها بنافذة اختيار القطع.
 *  - plan(): تحقق خادم صارم من القطع والمبالغ المختارة (تتبع الطرف، مباعة وغير مسددة، المبلغ ≤ المتبقي، بلا تكرار، المجموع ≤ مبلغ السند).
 *  - apply(): بعد ترحيل قيد السند يسجّل التسوية على جداول سند الصرف الحالية (customer_payouts / lines / payments / allocations)
 *    **بلا أي قيد محاسبي إضافي ولا حركة صندوق**: قيد السند نفسه هو القيد (الدفعة موسومة بـ payment_voucher_id وبلا journal_entry_id).
 *    قطعة سند عرض لم يكن لها سند صرف يُنشأ لها سند مُرحَّل تلقائيًا (سطره بمبلغ المستحق الكامل وتفكيك التكلفة/نصيب الربح)؛
 *    القطعة القديمة أو التي لها سطر مسبق تُضاف عليها دفعة وتوزيع فقط.
 *  - reverse(): عند إرجاع/إلغاء السند تُلغى دفعاته وتُحسب حالة القطع من جديد.
 */
class PaymentVoucherDueService
{
    public function __construct(
        private readonly UnpaidDuesService $dues,
        private readonly PurchaseDocumentPostingService $purchasePosting,
        private readonly EmployeeScopeService $scope,
    ) {}

    /**
     * @return array{count: int, total: float, items: array<int, array<string, mixed>>}
     */
    public function lookup(string $partyType, int $partyId): array
    {
        $rows = $this->dues->rows($this->scope->allowedWarehouseIds(), $partyType, $partyId)
            ->sortBy(fn ($r) => $r['sold_at'] ?? '9999')
            ->values();

        $items = $rows->map(fn ($r) => [
            'item_id' => $r['item']->id,
            'code' => $r['item']->item_code,
            'name' => $r['item']->name ?: ($r['category'] ?? ''),
            'voucher_no' => $r['voucher']?->voucher_no,
            'payout_no' => $r['payout']?->payout_no,
            'sale_no' => $r['sale_no'],
            'sold_at' => $r['sold_at'],
            'due' => round((float) $r['due'], 2),
            'status' => $r['payout_status'],
            'status_label' => $r['item']->payoutStatusLabel(),
            'legacy' => (bool) $r['is_legacy'],
        ])->all();

        return [
            'count' => count($items),
            'total' => round((float) $rows->sum('due'), 2),
            'items' => $items,
        ];
    }

    /**
     * يتحقق من القطع المطلوبة ويقفلها. يجب أن يُستدعى داخل معاملة قاعدة بيانات (قبل أي قراءة أخرى لنفس القطع).
     *
     * @param  array<int, array{item_id: mixed, amount: mixed}>  $requested
     * @return array<int, array{row: array<string, mixed>, item: JewelryItem, amount: float}>
     */
    public function plan(string $partyType, int $partyId, array $requested, float $voucherAmount): array
    {
        $ids = collect($requested)->pluck('item_id')->map(fn ($id) => (int) $id);

        if ($ids->count() !== $ids->unique()->count()) {
            throw ValidationException::withMessages(['due_items' => 'لا يمكن اختيار نفس القطعة أكثر من مرة في السند.']);
        }

        // قفل القطع أولًا فيتسلسل أي سندين متزامنين على نفس القطعة، ثم تُحسب الأرقام الطازجة بعد القفل.
        JewelryItem::query()->whereIn('id', $ids)->lockForUpdate()->get();

        $rows = $this->dues->rows($this->scope->allowedWarehouseIds(), $partyType, $partyId, $ids->all())
            ->keyBy(fn ($r) => $r['item']->id);

        $plan = [];
        $sum = 0.0;
        foreach ($requested as $request) {
            $row = $rows->get((int) $request['item_id']);
            if (! $row) {
                $code = JewelryItem::find((int) $request['item_id'])?->item_code ?? '#'.$request['item_id'];
                throw ValidationException::withMessages([
                    'due_items' => 'القطعة "'.$code.'" غير مستحقة الدفع لهذا الطرف (قد تكون سُددت بالكامل أو لا تتبعه).',
                ]);
            }

            $amount = round((float) $request['amount'], 2);
            $due = round((float) $row['due'], 2);
            $code = $row['item']->item_code;

            if ($amount <= 0) {
                throw ValidationException::withMessages(['due_items' => 'مبلغ القطعة "'.$code.'" يجب أن يكون أكبر من صفر.']);
            }
            if ($amount > $due + 0.001) {
                throw ValidationException::withMessages([
                    'due_items' => 'مبلغ القطعة "'.$code.'" ('.number_format($amount, 2).') يتجاوز المتبقي المستحق ('.number_format($due, 2).').',
                ]);
            }

            $sum = round($sum + $amount, 2);
            $plan[] = ['row' => $row, 'item' => $row['item'], 'amount' => $amount];
        }

        if ($sum > round($voucherAmount, 2) + 0.001) {
            throw ValidationException::withMessages([
                'due_items' => 'مبلغ السند ('.number_format($voucherAmount, 2).') أقل من مجموع مبالغ القطع المختارة ('.number_format($sum, 2).').',
            ]);
        }

        return $plan;
    }

    /**
     * أسطر مدين قيد السند المخصصة للقطع: قطعة سند العرض تُفرَّغ من حساب أمانات مستودعها (كما تفعل دفعات سند صرف العميل)،
     * وما سواها (قطعة قديمة، أو مستودع غير مربوط بحساب أمانات) يبقى على الحساب المقابل للسند.
     *
     * @param  array<int, array{row: array<string, mixed>, item: JewelryItem, amount: float}>  $plan
     * @return array<int, array{account_id: ?int, amount: float, description: string}>
     */
    public function debitSplits(array $plan, string $voucherNo): array
    {
        return collect($plan)->map(function (array $entry) use ($voucherNo) {
            $item = $entry['item'];

            return [
                'account_id' => $entry['row']['is_legacy'] ? null : $this->purchasePosting->offerItemLiabilityAccountId($item),
                'amount' => $entry['amount'],
                'description' => 'سداد مستحق القطعة '.$item->item_code.' — '.$voucherNo,
            ];
        })->all();
    }

    /**
     * @param  array<int, array{row: array<string, mixed>, item: JewelryItem, amount: float}>  $plan
     */
    public function apply(PaymentVoucher $voucher, array $plan): void
    {
        if ($plan === []) {
            return;
        }

        $partyType = $voucher->payee_type;
        $partyName = (string) $voucher->payeeLabel();
        $date = $voucher->voucher_date->toDateString();

        // سند صرف تلقائي (مُرحَّل) لقطع سند العرض التي لم يكن لها سند: سطر بالمستحق الكامل وتفكيكه (تكلفة/نصيب ربح).
        $fresh = collect($plan)->filter(fn ($e) => $e['row']['line'] === null)->values();
        $newPayout = null;
        $newLines = [];
        if ($fresh->isNotEmpty()) {
            $newPayout = CustomerPayout::create([
                'payout_no' => CustomerPayout::nextNumber(),
                'party_type' => $partyType,
                'customer_id' => $partyType === 'customer' ? $voucher->customer_id : null,
                'supplier_id' => $partyType === 'supplier' ? $voucher->supplier_id : null,
                'payout_date' => $date,
                'cash_account_id' => $voucher->cash_account_id,
                'total_amount' => round($fresh->sum(fn ($e) => (float) $e['row']['breakdown']['total_due']), 2),
                'status' => 'posted',
                'notes' => 'أُنشئ تلقائيًا من سند الصرف '.$voucher->voucher_no.' لتسوية مستحق القطع.',
                'created_by_employee_id' => current_employee()?->id,
                'posted_at' => now(),
                'payment_voucher_id' => $voucher->id,
            ]);

            foreach ($fresh->sortBy(fn ($e) => $e['item']->id) as $entry) {
                $b = $entry['row']['breakdown'];
                $newLines[$entry['item']->id] = $newPayout->lines()->create([
                    'jewelry_item_id' => $entry['item']->id,
                    'offer_voucher_line_id' => $entry['item']->offer_voucher_line_id,
                    'amount' => $b['total_due'],
                    'cost_amount' => $b['cost'],
                    'sale_amount' => $b['sale'],
                    'profit_amount' => $b['profit'],
                    'profit_share_percent' => $b['percent'],
                    'profit_share_amount' => $b['share'],
                ]);
            }
        }

        $touchedLines = [];
        $byPayout = collect($plan)->groupBy(fn ($e) => $e['row']['line']?->customer_payout_id ?? $newPayout->id);

        foreach ($byPayout as $payoutId => $entries) {
            $payout = CustomerPayout::query()->lockForUpdate()->findOrFail($payoutId);
            $payment = $payout->payments()->create([
                'payment_no' => $payout->payout_no.'-P'.sprintf('%02d', $payout->payments()->count() + 1),
                'payment_date' => $date,
                'cash_account_id' => $voucher->cash_account_id,
                'amount' => round($entries->sum('amount'), 2),
                'status' => 'posted',
                'notes' => 'من سند الصرف '.$voucher->voucher_no,
                'created_by_employee_id' => current_employee()?->id,
                'posted_at' => now(),
                'payment_voucher_id' => $voucher->id,
            ]);

            foreach ($entries as $entry) {
                $line = $entry['row']['line'] ?? $newLines[$entry['item']->id];
                $posted = fn () => $line->allocations()->whereHas('payment', fn ($q) => $q->where('status', 'posted'));
                $lineRemaining = round(max((float) $line->amount - (float) $posted()->sum('amount'), 0), 2);
                $costDue = $line->cost_amount === null
                    ? max((float) $line->amount - (float) $line->profit_share_amount, 0)
                    : (float) $line->cost_amount;

                $allocation = CustomerPayoutAllocation::calculate(
                    $entry['amount'],
                    $lineRemaining,
                    $costDue - (float) $posted()->sum('cost_amount'),
                    (float) $line->profit_share_amount - (float) $posted()->sum('profit_share_amount'),
                );
                if ($allocation['total'] <= 0) {
                    continue;
                }

                $payment->allocations()->create([
                    'customer_payout_line_id' => $line->id,
                    'amount' => $allocation['total'],
                    'cost_amount' => $allocation['cost'],
                    'profit_share_amount' => $allocation['profit_share'],
                ]);
                $touchedLines[$line->id] = $line;

                ItemMovement::create([
                    'jewelry_item_id' => $entry['item']->id,
                    'movement_type' => 'payout',
                    'ref_type' => 'payment_voucher',
                    'ref_id' => $voucher->id,
                    'ref_no' => $voucher->voucher_no,
                    'party_name' => $partyName,
                    'amount' => $allocation['total'],
                    'created_by_employee_id' => current_employee()?->id,
                    'moved_at' => $date,
                ]);
            }
        }

        $this->refreshStatuses($touchedLines);
    }

    /**
     * يعكس تسويات السند: تُلغى دفعاته (فتسقط تلقائيًا من كل مجاميع «المرحّل»)، والسند التلقائي الذي أنشأه إن لم تبقَ عليه
     * دفعات أخرى يُلغى فتعود قطعه لوضعها السابق، ثم تُعاد حالة سداد القطع. آمنة على سند بلا تسويات.
     */
    public function reverse(PaymentVoucher $voucher): void
    {
        DB::transaction(function () use ($voucher) {
            $payments = CustomerPayoutPayment::query()
                ->where('payment_voucher_id', $voucher->id)
                ->where('status', 'posted')
                ->lockForUpdate()
                ->get();

            if ($payments->isEmpty()) {
                return;
            }

            $lines = CustomerPayoutPaymentAllocation::query()
                ->whereIn('customer_payout_payment_id', $payments->pluck('id'))
                ->pluck('customer_payout_line_id')
                ->unique();

            foreach ($payments as $payment) {
                $payment->update(['status' => 'canceled']);
            }

            foreach ($payments->pluck('customer_payout_id')->unique() as $payoutId) {
                $payout = CustomerPayout::find($payoutId);
                if ($payout
                    && (int) $payout->payment_voucher_id === (int) $voucher->id
                    && $payout->status === 'posted'
                    && ! $payout->postedPayments()->exists()) {
                    $payout->update(['status' => 'canceled']);
                }
            }

            $this->refreshStatuses(CustomerPayoutLine::query()->with('jewelryItem')->whereIn('id', $lines)->get()->all());
        });
    }

    /** @param  array<int|string, CustomerPayoutLine>  $lines */
    private function refreshStatuses(array $lines): void
    {
        foreach ($lines as $line) {
            $line->loadMissing('jewelryItem', 'customerPayout');
            $item = $line->jewelryItem;
            if (! $item || $line->customerPayout?->status === 'canceled') {
                // سطر في سند ملغى لا يُحتسب: القطعة لا مسددة له.
                $item?->update(['payout_status' => 'unpaid']);

                continue;
            }

            $paid = (float) $line->allocations()->whereHas('payment', fn ($q) => $q->where('status', 'posted'))->sum('amount');
            $item->update(['payout_status' => OfferItemSettlement::status($paid, max((float) $line->amount - $paid, 0))]);
        }
    }

    public function hasLinkedItems(PaymentVoucher $voucher): bool
    {
        return $voucher->duePayments()->where('status', 'posted')->exists();
    }

    /**
     * القطع المرتبطة بالسند (للعرض بصفحة السند والطباعة).
     *
     * @return Collection<int, array{code: string, name: string, amount: float, status_label: string, payout_no: string, payout_id: int}>
     */
    public function linkedItems(PaymentVoucher $voucher): Collection
    {
        return CustomerPayoutPaymentAllocation::query()
            ->whereHas('payment', fn ($q) => $q->where('payment_voucher_id', $voucher->id)->where('status', 'posted'))
            ->with(['payoutLine.jewelryItem.category', 'payment.customerPayout'])
            ->get()
            ->map(fn ($a) => [
                'code' => (string) $a->payoutLine?->jewelryItem?->item_code,
                'name' => (string) ($a->payoutLine?->jewelryItem?->name ?: $a->payoutLine?->jewelryItem?->category?->name),
                'amount' => (float) $a->amount,
                'status_label' => (string) $a->payoutLine?->jewelryItem?->payoutStatusLabel(),
                'payout_no' => (string) $a->payment?->customerPayout?->payout_no,
                'payout_id' => (int) $a->payment?->customer_payout_id,
            ]);
    }
}
