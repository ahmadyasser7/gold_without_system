<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\CustomerReservation;
use App\Models\JewelryItem;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerReservationService
{
    public const DEPOSIT_ACCOUNT_CODE = '22040001';

    public function __construct(private CashDocumentPostingService $cashPosting) {}

    public function create(array $data): CustomerReservation
    {
        return DB::transaction(function () use ($data) {
            $item = JewelryItem::whereKey($data['jewelry_item_id'])->lockForUpdate()->firstOrFail();
            if ($item->status !== 'in_stock') {
                throw ValidationException::withMessages(['jewelry_item_id' => 'القطعة ليست متاحة للحجز حاليًا.']);
            }

            $depositAccount = $this->resolveDepositAccount($item, $data['deposit_account_id'] ?? null);
            $reservation = CustomerReservation::create([
                ...$data,
                'deposit_account_id' => $depositAccount->id,
                'reservation_no' => CustomerReservation::nextNumber(),
                'status' => 'active',
                'deposit_applied' => 0,
                'deposit_refunded' => 0,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            $isRegistered = ! empty($data['customer_id']);
            $payments = ! empty($data['payment_allocations'])
                ? collect($data['payment_allocations'])->values()
                : collect([[
                    'method' => $data['payment_method'],
                    'cash_account_id' => $data['cash_account_id'],
                    'card_type_id' => $data['card_type_id'] ?? null,
                    'amount' => $data['deposit_amount'],
                ]]);
            $paymentTotal = round((float) $payments->sum('amount'), 2);
            if (abs($paymentTotal - round((float) $data['deposit_amount'], 2)) > 0.01) {
                throw ValidationException::withMessages([
                    'payment_splits' => 'مجموع دفعات العربون لا يساوي مبلغ العربون.',
                ]);
            }
            $allocations = [];
            $primaryVoucher = null;

            foreach ($payments as $index => $payment) {
                $voucher = ReceiptVoucher::create([
                    'voucher_no' => ReceiptVoucher::nextNumber(),
                    'cash_account_id' => $payment['cash_account_id'],
                    'counter_account_id' => $depositAccount->id,
                    'voucher_date' => now()->toDateString(),
                    'payer_type' => $isRegistered ? 'customer' : 'other',
                    'customer_id' => $data['customer_id'] ?? null,
                    'payer_name' => $isRegistered ? null : $data['walk_in_name'],
                    'amount' => $payment['amount'],
                    'method' => $payment['method'],
                    'reference' => $reservation->reservation_no,
                    'status' => 'draft',
                    'notes' => 'عربون حجز القطعة '.$item->item_code
                        .($payments->count() > 1 ? ' — دفعة '.($index + 1).' من '.$payments->count() : '')
                        .(! empty($data['notes']) ? ' — '.$data['notes'] : ''),
                    'created_by_employee_id' => current_employee()?->id,
                ]);
                $this->cashPosting->postReceipt($voucher);
                $primaryVoucher ??= $voucher;
                $allocations[] = [
                    'method' => $payment['method'],
                    'cash_account_id' => (int) $payment['cash_account_id'],
                    'card_type_id' => $payment['card_type_id'] ?? null,
                    'amount' => round((float) $payment['amount'], 2),
                    'receipt_voucher_id' => $voucher->id,
                ];
            }

            $reservation->update([
                'receipt_voucher_id' => $primaryVoucher?->id,
                'payment_allocations' => $payments->count() > 1 ? $allocations : null,
            ]);
            $item->update(['status' => 'reserved']);

            ActivityLogger::log('create', $reservation, 'إنشاء حجز بعربون '.$reservation->reservation_no, [
                'item_code' => $item->item_code,
                'deposit_amount' => (float) $reservation->deposit_amount,
                'receipt_voucher_ids' => collect($allocations)->pluck('receipt_voucher_id')->all(),
            ]);

            return $reservation->fresh(['customer', 'jewelryItem', 'receiptVoucher']);
        });
    }

    public function refund(CustomerReservation $reservation, array $data): CustomerReservation
    {
        return DB::transaction(function () use ($reservation, $data) {
            $reservation = CustomerReservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if (! in_array($reservation->status, ['active', 'partially_refunded'], true)) {
                throw ValidationException::withMessages(['reservation' => 'لا يمكن استرداد عربون هذا الحجز بحالته الحالية.']);
            }
            if (! $reservation->refundable) {
                throw ValidationException::withMessages(['reservation' => 'هذا العربون محدد كغير قابل للاسترداد.']);
            }

            $amount = round((float) $data['amount'], 2);
            if ($amount > $reservation->remainingDeposit() + 0.01) {
                throw ValidationException::withMessages(['amount' => 'مبلغ الاسترداد أكبر من رصيد العربون المتاح.']);
            }

            $voucher = PaymentVoucher::create([
                'voucher_no' => PaymentVoucher::nextNumber(),
                'cash_account_id' => $data['cash_account_id'],
                'counter_account_id' => $reservation->deposit_account_id ?: $this->depositAccount()->id,
                'voucher_date' => now()->toDateString(),
                'payee_type' => $reservation->customer_id ? 'customer' : 'other',
                'customer_id' => $reservation->customer_id,
                'payee_name' => $reservation->customer_id ? null : $reservation->walk_in_name,
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $reservation->reservation_no,
                'status' => 'draft',
                'notes' => 'استرداد عربون الحجز '.$reservation->reservation_no.(! empty($data['reason']) ? ' — '.$data['reason'] : ''),
                'created_by_employee_id' => current_employee()?->id,
            ]);
            $this->cashPosting->postPayment($voucher);

            $reservation->refunds()->create([
                'amount' => $amount,
                'cash_account_id' => $data['cash_account_id'],
                'method' => $data['method'],
                'reason' => $data['reason'] ?? null,
                'payment_voucher_id' => $voucher->id,
                'refunded_by_employee_id' => current_employee()?->id,
                'refunded_at' => now(),
            ]);

            $newRefunded = round((float) $reservation->deposit_refunded + $amount, 2);
            $fullyRefunded = $newRefunded >= (float) $reservation->deposit_amount - 0.01;
            $reservation->update([
                'deposit_refunded' => $newRefunded,
                'status' => $fullyRefunded ? 'refunded' : 'partially_refunded',
            ]);
            if ($fullyRefunded) {
                JewelryItem::whereKey($reservation->jewelry_item_id)->where('status', 'reserved')->update(['status' => 'in_stock']);
            }

            ActivityLogger::log('refund', $reservation, 'استرداد عربون الحجز '.$reservation->reservation_no, [
                'amount' => $amount, 'payment_voucher_id' => $voucher->id,
            ]);

            return $reservation->fresh(['refunds.paymentVoucher']);
        });
    }

    /**
     * دفعة عربون إضافية على نفس الحجز: سند قبض مستقل مرتبط بالحجز، ويزيد العربون وينقص المتبقي من السعر.
     */
    public function addPayment(CustomerReservation $reservation, array $data): CustomerReservation
    {
        return DB::transaction(function () use ($reservation, $data) {
            $reservation = CustomerReservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if (! in_array($reservation->status, ['active', 'partially_refunded'], true)) {
                throw ValidationException::withMessages(['amount' => 'لا يمكن إضافة دفعة لهذا الحجز بحالته الحالية.']);
            }

            $amount = round((float) $data['amount'], 2);
            $remaining = $reservation->remainingPrice();
            if ($amount > $remaining + 0.01) {
                throw ValidationException::withMessages(['amount' => 'المبلغ أكبر من المتبقي على العميل ('.number_format($remaining, 2).' ر.س).']);
            }

            $isRegistered = (bool) $reservation->customer_id;
            $voucher = ReceiptVoucher::create([
                'voucher_no' => ReceiptVoucher::nextNumber(),
                'cash_account_id' => $data['cash_account_id'],
                'counter_account_id' => $reservation->deposit_account_id ?: $this->depositAccount()->id,
                'voucher_date' => now()->toDateString(),
                'payer_type' => $isRegistered ? 'customer' : 'other',
                'customer_id' => $reservation->customer_id,
                'payer_name' => $isRegistered ? null : $reservation->walk_in_name,
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $reservation->reservation_no,
                'status' => 'draft',
                'notes' => 'دفعة عربون إضافية للحجز '.$reservation->reservation_no
                    .(! empty($data['notes']) ? ' — '.$data['notes'] : ''),
                'created_by_employee_id' => current_employee()?->id,
            ]);
            $this->cashPosting->postReceipt($voucher);

            $reservation->payments()->create([
                'amount' => $amount,
                'cash_account_id' => $data['cash_account_id'],
                'method' => $data['method'],
                'notes' => $data['notes'] ?? null,
                'receipt_voucher_id' => $voucher->id,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            $reservation->update(['deposit_amount' => round((float) $reservation->deposit_amount + $amount, 2)]);

            ActivityLogger::log('update', $reservation, 'دفعة عربون إضافية للحجز '.$reservation->reservation_no, [
                'amount' => $amount, 'receipt_voucher_id' => $voucher->id,
            ]);

            return $reservation->fresh(['payments.receiptVoucher']);
        });
    }

    public function extend(CustomerReservation $reservation, string $expiresAt): CustomerReservation
    {
        if (! in_array($reservation->status, ['active', 'partially_refunded'], true)) {
            throw ValidationException::withMessages(['expires_at' => 'لا يمكن تمديد هذا الحجز بحالته الحالية.']);
        }
        $reservation->update(['expires_at' => $expiresAt]);

        return $reservation->fresh();
    }

    /**
     * حساب ترحيل العربون: اختيار المستخدم بالنموذج أولًا، وإلا افتراضي المستودع/النظام.
     */
    private function resolveDepositAccount(JewelryItem $item, int|string|null $chosenAccountId): AccountingAccount
    {
        if (! $chosenAccountId) {
            return $this->depositAccountFor($item);
        }

        $account = AccountingAccount::find($chosenAccountId);
        if (! $account || ! $account->canAcceptPostings()
            || $account->account_type !== 'liability' || $account->normal_balance !== 'credit') {
            throw ValidationException::withMessages([
                'deposit_account_id' => 'حساب ترحيل العربون المختار غير صالح — يجب أن يكون حساب التزام دائن قابل للترحيل.',
            ]);
        }

        return $account;
    }

    /**
     * حساب العربون المُرحّل للقطعة: إعداد مستودعها أولًا، وإلا الحساب الافتراضي العام.
     */
    private function depositAccountFor(JewelryItem $item): AccountingAccount
    {
        $account = $item->warehouse?->depositAccount;
        if ($account && ! $account->canAcceptPostings()) {
            throw ValidationException::withMessages([
                'deposit_account' => 'حساب العربون المرتبط بمستودع القطعة لا يقبل الترحيل.',
            ]);
        }

        return $account ?: $this->depositAccount();
    }

    private function depositAccount(): AccountingAccount
    {
        $account = AccountingAccount::where('code', self::DEPOSIT_ACCOUNT_CODE)->first();
        if (! $account || ! $account->canAcceptPostings()) {
            throw ValidationException::withMessages([
                'deposit_account' => 'حساب عربون المبيعات المؤقت ('.self::DEPOSIT_ACCOUNT_CODE.') غير موجود أو لا يقبل الترحيل.',
            ]);
        }

        return $account;
    }
}
