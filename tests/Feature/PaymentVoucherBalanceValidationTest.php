<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use App\Services\CashDocumentPostingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentVoucherBalanceValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_is_rejected_when_cash_balance_is_insufficient_for_every_payee_type(): void
    {
        [$cash, $counter] = $this->accounts('31');

        foreach (['employee', 'customer', 'supplier', 'other'] as $index => $payeeType) {
            $voucher = PaymentVoucher::create([
                'voucher_no' => 'PV-INSUFFICIENT-'.$index,
                'cash_account_id' => $cash->id,
                'counter_account_id' => $counter->id,
                'voucher_date' => now()->toDateString(),
                'payee_type' => $payeeType,
                'payee_name' => $payeeType === 'other' ? 'جهة أخرى' : null,
                'employee_payment_type' => $payeeType === 'employee' ? 'advance' : null,
                'amount' => 1,
                'method' => 'cash',
                'status' => 'draft',
            ]);

            try {
                app(CashDocumentPostingService::class)->postPayment($voucher);
                $this->fail('The payment should have been rejected for '.$payeeType.'.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('cash_account_id', $e->errors());
            }

            $this->assertSame('draft', $voucher->fresh()->status);
            $this->assertNull($voucher->fresh()->journal_entry_id);
        }
    }

    public function test_payment_posts_when_cash_balance_is_sufficient(): void
    {
        [$cash, $counter] = $this->accounts('32');
        $this->fundCash($cash, $counter, 100);

        $voucher = PaymentVoucher::create([
            'voucher_no' => 'PV-SUFFICIENT',
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'voucher_date' => now()->toDateString(),
            'payee_type' => 'employee',
            'employee_payment_type' => 'advance',
            'amount' => 100,
            'method' => 'cash',
            'status' => 'draft',
        ]);

        $posted = app(CashDocumentPostingService::class)->postPayment($voucher);

        $this->assertSame('posted', $posted->status);
        $this->assertNotNull($posted->journal_entry_id);
    }

    public function test_posted_payment_edit_uses_the_old_amount_as_available_balance(): void
    {
        [$cash, $counter] = $this->accounts('33');
        $this->fundCash($cash, $counter, 100);

        $voucher = PaymentVoucher::create([
            'voucher_no' => 'PV-EDIT-BALANCE',
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'voucher_date' => now()->toDateString(),
            'payee_type' => 'other',
            'payee_name' => 'جهة اختبار',
            'amount' => 60,
            'method' => 'cash',
            'status' => 'draft',
        ]);
        $voucher = app(CashDocumentPostingService::class)->postPayment($voucher);

        $attributes = [
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'voucher_date' => now()->toDateString(),
            'payee_type' => 'other',
            'customer_id' => null,
            'supplier_id' => null,
            'employee_id' => null,
            'employee_payment_type' => null,
            'payee_name' => 'جهة اختبار',
            'amount' => 101,
            'method' => 'cash',
            'reference' => null,
            'notes' => null,
        ];

        try {
            app(CashDocumentPostingService::class)->updatePayment($voucher, $attributes);
            $this->fail('The edited payment should exceed the available cash balance.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cash_account_id', $e->errors());
        }

        $this->assertSame('60.00', $voucher->fresh()->amount);
    }

    private function fundCash(CashAccount $cash, AccountingAccount $counter, float $amount): void
    {
        $receipt = ReceiptVoucher::create([
            'voucher_no' => 'RV-FUND-'.$cash->id,
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'voucher_date' => now()->toDateString(),
            'payer_type' => 'other',
            'payer_name' => 'تمويل الاختبار',
            'amount' => $amount,
            'method' => 'cash',
            'status' => 'draft',
        ]);

        app(CashDocumentPostingService::class)->postReceipt($receipt);
    }

    private function accounts(string $suffix): array
    {
        $cashLedger = AccountingAccount::create([
            'code' => '111'.$suffix,
            'name_ar' => 'صندوق '.$suffix,
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_group' => false,
            'is_active' => true,
        ]);
        $counter = AccountingAccount::create([
            'code' => '411'.$suffix,
            'name_ar' => 'حساب مقابل '.$suffix,
            'account_type' => 'revenue',
            'normal_balance' => 'credit',
            'is_group' => false,
            'is_active' => true,
        ]);
        $cash = CashAccount::create([
            'name' => 'صندوق الاختبار '.$suffix,
            'type' => 'cash',
            'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        return [$cash, $counter];
    }
}
