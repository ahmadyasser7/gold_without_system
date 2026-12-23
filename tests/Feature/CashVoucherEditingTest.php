<?php

namespace Tests\Feature;

use App\Http\Controllers\PaymentVoucherController;
use App\Http\Controllers\ReceiptVoucherController;
use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use App\Services\CashDocumentPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class CashVoucherEditingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_posted_receipt_can_be_edited_with_its_journal_entry(): void
    {
        [$cash, $counter, $replacement] = $this->accounts('11');
        $voucher = ReceiptVoucher::create([
            'voucher_no' => 'RV-2026-000911',
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'voucher_date' => now()->toDateString(),
            'payer_type' => 'other',
            'payer_name' => 'جهة اختبار',
            'amount' => 100,
            'method' => 'cash',
            'status' => 'draft',
        ]);

        $voucher = app(CashDocumentPostingService::class)->postReceipt($voucher);
        $voucher = app(CashDocumentPostingService::class)->updateReceipt($voucher, [
            'cash_account_id' => $cash->id,
            'counter_account_id' => $replacement->id,
            'voucher_date' => now()->toDateString(),
            'payer_type' => 'other',
            'customer_id' => null,
            'supplier_id' => null,
            'employee_id' => null,
            'payer_name' => 'الجهة بعد التعديل',
            'amount' => 175.50,
            'method' => 'transfer',
            'reference' => 'REF-175',
            'notes' => 'ملاحظة معدلة',
            'correction_reason' => 'تصحيح مبلغ وحساب سند القبض',
        ]);

        $lines = $voucher->journalEntry->fresh('lines')->lines;
        $this->assertSame('175.50', $voucher->amount);
        $this->assertSame('الجهة بعد التعديل', $voucher->payer_name);
        $this->assertSame($replacement->id, $lines[1]->accounting_account_id);
        $this->assertSame(175.50, (float) $lines->sum('debit'));
        $this->assertSame(175.50, (float) $lines->sum('credit'));

        $printHtml = app(ReceiptVoucherController::class)->print($voucher)->render();
        $this->assertStringContainsString($replacement->code.' - '.$replacement->name_ar, $printHtml);
        $this->assertStringContainsString('ملاحظة معدلة', $printHtml);
    }

    public function test_a_posted_payment_can_be_edited_and_both_detail_pages_render(): void
    {
        [$cash, $counter, $replacement] = $this->accounts('22');
        $fundingReceipt = ReceiptVoucher::create([
            'voucher_no' => 'RV-2026-000921',
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'voucher_date' => now()->toDateString(),
            'payer_type' => 'other',
            'payer_name' => 'تمويل صندوق الاختبار',
            'amount' => 300,
            'method' => 'cash',
            'status' => 'draft',
        ]);
        app(CashDocumentPostingService::class)->postReceipt($fundingReceipt);

        $voucher = PaymentVoucher::create([
            'voucher_no' => 'PV-2026-000922',
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'voucher_date' => now()->toDateString(),
            'payee_type' => 'other',
            'payee_name' => 'جهة اختبار',
            'amount' => 90,
            'method' => 'cash',
            'status' => 'draft',
        ]);

        $voucher = app(CashDocumentPostingService::class)->postPayment($voucher);
        $voucher = app(CashDocumentPostingService::class)->updatePayment($voucher, [
            'cash_account_id' => $cash->id,
            'counter_account_id' => $replacement->id,
            'voucher_date' => now()->toDateString(),
            'payee_type' => 'other',
            'customer_id' => null,
            'supplier_id' => null,
            'employee_id' => null,
            'employee_payment_type' => null,
            'payee_name' => 'المستفيد بعد التعديل',
            'amount' => 240,
            'method' => 'card',
            'reference' => 'PAY-240',
            'notes' => null,
            'correction_reason' => 'تصحيح مبلغ وحساب سند الصرف',
        ]);

        $entry = $voucher->journalEntry->fresh('lines');
        $this->assertSame('240.00', $voucher->amount);
        $this->assertSame($replacement->id, $entry->lines[0]->accounting_account_id);
        $this->assertSame(240.0, (float) $entry->lines->sum('debit'));
        $this->assertSame(240.0, (float) $entry->lines->sum('credit'));

        $account = Account::create([
            'name' => 'مدير اختبار السندات',
            'email' => 'cash-vouchers-'.str()->uuid().'@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($account);

        $paymentHtml = app(PaymentVoucherController::class)->show($voucher)->with('errors', new ViewErrorBag)->render();
        $this->assertStringContainsString('تفاصيل سند الصرف', $paymentHtml);
        $this->assertStringContainsString('المستفيد بعد التعديل', $paymentHtml);

        $receipt = ReceiptVoucher::create([
            'voucher_no' => 'RV-2026-000923',
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'voucher_date' => now()->toDateString(),
            'payer_type' => 'other',
            'payer_name' => 'دافع تجريبي',
            'amount' => 50,
            'method' => 'cash',
            'status' => 'draft',
        ]);
        $receiptHtml = app(ReceiptVoucherController::class)->show($receipt)->with('errors', new ViewErrorBag)->render();
        $this->assertStringContainsString('تفاصيل سند القبض', $receiptHtml);
        $this->assertStringContainsString('دافع تجريبي', $receiptHtml);
    }

    private function accounts(string $suffix): array
    {
        $cashLedger = AccountingAccount::create([
            'code' => '110'.$suffix,
            'name_ar' => 'صندوق '.$suffix,
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_group' => false,
            'is_active' => true,
        ]);
        $counter = AccountingAccount::create([
            'code' => '410'.$suffix,
            'name_ar' => 'حساب مقابل '.$suffix,
            'account_type' => 'revenue',
            'normal_balance' => 'credit',
            'is_group' => false,
            'is_active' => true,
        ]);
        $replacement = AccountingAccount::create([
            'code' => '510'.$suffix,
            'name_ar' => 'حساب بديل '.$suffix,
            'account_type' => 'expense',
            'normal_balance' => 'debit',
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

        return [$cash, $counter, $replacement];
    }
}
