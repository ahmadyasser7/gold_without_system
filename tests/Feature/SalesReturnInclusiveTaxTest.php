<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\ReceiptVoucher;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use App\Models\Warehouse;
use App\Services\SalesDocumentPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * فاتورة بيع بوضع «الضريبة شاملة»: line_total يُخزَّن بالسعر المُدخَل (شاملًا الضريبة) وline_tax منفصل.
 * المرتجع يجب أن يجلب السعر بلا ضريبة ويرد للعميل المبلغ الشامل نفسه مرة واحدة، لا أن يضيف الضريبة فوق الشامل.
 */
class SalesReturnInclusiveTaxTest extends TestCase
{
    use RefreshDatabase;

    private const GROSS = 130000.00;
    private const TAX = 16956.52;     // 130000 - 130000/1.15
    private const NET = 113043.48;
    private const EXCL_TAX = 19500.00;

    private function acct(string $code, string $type, string $normal, bool $group = false): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code, 'name_ar' => 'حساب '.$code, 'account_type' => $type,
            'normal_balance' => $normal, 'is_group' => $group, 'is_active' => true,
        ]);
    }

    /** @return array{0: SalesInvoice, 1: SalesInvoiceLine, 2: JewelryItem, 3: CashAccount, 4: array} */
    private function soldInvoice(string $taxMode): array
    {
        $this->acct('22', 'liability', 'credit', true);
        $funding = $this->acct('41019998', 'revenue', 'credit');
        $cashLedger = $this->acct('12079998', 'asset', 'debit');
        $returns = $this->acct('41010002', 'revenue', 'debit');
        $vat = $this->acct('22090001', 'liability', 'credit');
        $inventory = $this->acct('13019998', 'asset', 'debit');
        $cogs = $this->acct('51019998', 'cost_of_sales', 'debit');
        $cash = CashAccount::create(['name' => 'صندوق', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true]);
        $this->fundCash($cash, $funding, 400000);

        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'IT', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مخزن', 'code' => 'IT1', 'type' => 'inventory', 'inventory_account_id' => $inventory->id, 'cost_of_sales_account_id' => $cogs->id]);
        $item = JewelryItem::create([
            'item_code' => 'INCL-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة', 'cost' => 70000, 'sell_price' => self::GROSS, 'status' => 'sold', 'condition' => 'new',
        ]);
        $inclusive = $taxMode === 'inclusive';
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-'.$taxMode, 'walk_in_name' => 'عميل نقدي', 'status' => 'posted', 'tax_mode' => $taxMode,
            'subtotal' => $inclusive ? self::NET : self::GROSS, 'total' => $inclusive ? self::GROSS : self::GROSS + self::EXCL_TAX,
            'payment_method' => 'cash', 'cash_account_id' => $cash->id, 'posted_at' => now(),
        ]);
        $line = SalesInvoiceLine::create([
            'sales_invoice_id' => $invoice->id, 'jewelry_item_id' => $item->id,
            'unit_price' => self::GROSS, 'line_total' => self::GROSS, 'line_tax' => $inclusive ? self::TAX : self::EXCL_TAX,
        ]);

        return [$invoice, $line, $item, $cash, compact('returns', 'vat', 'cashLedger')];
    }

    private function fundCash(CashAccount $cash, AccountingAccount $counter, float $amount): void
    {
        $receipt = ReceiptVoucher::create([
            'voucher_no' => 'RV-FUND-'.$cash->id,
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'voucher_date' => now()->toDateString(),
            'payer_type' => 'other',
            'amount' => $amount,
            'method' => 'cash',
            'status' => 'draft',
        ]);
        app(\App\Services\CashDocumentPostingService::class)->postReceipt($receipt);
    }

    private function draftReturn(SalesInvoice $invoice, SalesInvoiceLine $line, JewelryItem $item, CashAccount $cash): SalesReturn
    {
        $return = SalesReturn::create([
            'return_no' => 'SR-'.$invoice->tax_mode, 'sales_invoice_id' => $invoice->id, 'return_date' => now()->toDateString(),
            'settlement_type' => 'cash_refund', 'cash_account_id' => $cash->id, 'status' => 'draft',
        ]);
        $return->lines()->create(['sales_invoice_line_id' => $line->id, 'jewelry_item_id' => $item->id]);

        return $return;
    }

    public function test_line_net_and_gross_amounts_follow_the_invoice_tax_mode(): void
    {
        [, $line] = $this->soldInvoice('inclusive');

        $this->assertSame(self::NET, $line->netAmount('inclusive'));
        $this->assertSame(self::GROSS, $line->grossAmount('inclusive'));
        // الوضعان الآخران: line_total صافٍ أصلًا.
        $this->assertSame(self::GROSS, $line->netAmount('exclusive'));
        $this->assertSame(self::GROSS, $line->netAmount('none'));
    }

    public function test_returnable_items_offer_the_price_without_tax_for_inclusive_invoices(): void
    {
        [$invoice, $line] = $this->soldInvoice('inclusive');
        $account = Account::create(['name' => 'مدير', 'email' => 'incl-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($account);

        $this->withoutMiddleware()->getJson(route('sales-returns.returnable-items', ['invoice_id' => $invoice->id]))
            ->assertOk()
            ->assertJsonPath('items.0.line_id', $line->id)
            ->assertJsonPath('items.0.cost', self::NET);
    }

    public function test_inclusive_return_refunds_the_gross_once_with_tax_split_out(): void
    {
        [$invoice, $line, $item, $cash, $accounts] = $this->soldInvoice('inclusive');

        $posted = app(SalesDocumentPostingService::class)->postSalesReturn($this->draftReturn($invoice, $line, $item, $cash));
        $entry = $posted->journalEntry->lines;

        $this->assertSame(self::NET, round((float) $entry->where('accounting_account_id', $accounts['returns']->id)->sum('debit'), 2));
        $this->assertSame(self::TAX, round((float) $entry->where('accounting_account_id', $accounts['vat']->id)->sum('debit'), 2));
        // يُرَدّ 130,000 كما بيعت، لا 146,956.52.
        $this->assertSame(self::GROSS, (float) $posted->paymentVoucher->amount);
    }

    /** يعيد القيد وسند الصرف إلى حالة ما قبل الإصلاح (الضريبة مكررة) ليختبر أمر التصحيح. */
    private function inflateLikeTheOldBug(SalesReturn $posted, array $accounts): void
    {
        $tax = self::TAX;
        $entry = $posted->journalEntry;
        $entry->lines()->where('accounting_account_id', $accounts['returns']->id)->increment('debit', $tax);
        $entry->lines()->where('credit', '>', 0)->where('credit', self::GROSS)->increment('credit', $tax);
        $voucher = $posted->paymentVoucher;
        $voucher->update(['amount' => self::GROSS + $tax]);
        $voucher->journalEntry->lines()->where('debit', '>', 0)->increment('debit', $tax);
        $voucher->journalEntry->lines()->where('credit', '>', 0)->increment('credit', $tax);
    }

    public function test_the_fix_command_corrects_old_double_tax_returns_in_place_and_is_idempotent(): void
    {
        [$invoice, $line, $item, $cash, $accounts] = $this->soldInvoice('inclusive');
        $posted = app(SalesDocumentPostingService::class)->postSalesReturn($this->draftReturn($invoice, $line, $item, $cash));
        $this->inflateLikeTheOldBug($posted, $accounts);
        $entryId = $posted->journal_entry_id;
        $entryNo = $posted->journalEntry->entry_no;
        $voucherEntryId = $posted->paymentVoucher->journal_entry_id;

        // محاكاة: لا تغيير.
        $this->artisan('sales-returns:fix-inclusive-double-tax')->assertSuccessful();
        $this->assertSame(self::GROSS + self::TAX, (float) $posted->paymentVoucher->fresh()->amount);

        $this->artisan('sales-returns:fix-inclusive-double-tax', ['--execute' => true])->assertSuccessful();

        $fresh = $posted->fresh(['journalEntry.lines', 'paymentVoucher.journalEntry.lines']);
        $lines = $fresh->journalEntry->lines;
        $this->assertSame($entryId, $fresh->journal_entry_id, 'same entry, not a reversal');
        $this->assertSame($entryNo, $fresh->journalEntry->entry_no);
        $this->assertSame(self::NET, round((float) $lines->where('accounting_account_id', $accounts['returns']->id)->sum('debit'), 2));
        $this->assertSame(self::TAX, round((float) $lines->where('accounting_account_id', $accounts['vat']->id)->sum('debit'), 2));
        $this->assertSame(self::GROSS, round((float) $lines->where('credit', '>', 0)->where('accounting_account_id', '!=', $item->warehouse->cost_of_sales_account_id)->max('credit'), 2));
        $this->assertSame($voucherEntryId, $fresh->paymentVoucher->journal_entry_id);
        $this->assertSame(self::GROSS, (float) $fresh->paymentVoucher->amount);
        $this->assertSame(self::GROSS, round((float) $fresh->paymentVoucher->journalEntry->lines->sum('debit'), 2));
        $this->assertSame(self::GROSS, round((float) $fresh->paymentVoucher->journalEntry->lines->sum('credit'), 2));
        $this->assertSame(0, \App\Models\AccountingJournalEntry::whereNotNull('reversal_of_entry_id')->count(), 'no reversing entries');
        $this->assertDatabaseHas('activity_logs', ['action' => 'document_entry_rebuild', 'subject_id' => $entryId]);

        // إعادة التشغيل لا تغيّر شيئًا.
        $this->artisan('sales-returns:fix-inclusive-double-tax', ['--execute' => true])->assertSuccessful();
        $this->assertSame(self::GROSS, (float) $posted->paymentVoucher->fresh()->amount);
        $this->assertSame(self::NET, round((float) $posted->journalEntry->fresh('lines')->lines->where('accounting_account_id', $accounts['returns']->id)->sum('debit'), 2));
    }

    public function test_the_fix_command_leaves_correct_returns_alone(): void
    {
        [$invoice, $line, $item, $cash, $accounts] = $this->soldInvoice('inclusive');
        $posted = app(SalesDocumentPostingService::class)->postSalesReturn($this->draftReturn($invoice, $line, $item, $cash));
        $before = $posted->journalEntry->lines()->orderBy('id')->get(['accounting_account_id', 'debit', 'credit'])->toArray();

        $this->artisan('sales-returns:fix-inclusive-double-tax', ['--execute' => true])->assertSuccessful();

        $this->assertSame($before, $posted->journalEntry->lines()->orderBy('id')->get(['accounting_account_id', 'debit', 'credit'])->toArray());
        $this->assertSame(self::GROSS, (float) $posted->paymentVoucher->fresh()->amount);
    }

    public function test_exclusive_return_still_adds_tax_on_top_of_the_net_price(): void
    {
        [$invoice, $line, $item, $cash] = $this->soldInvoice('exclusive');

        $posted = app(SalesDocumentPostingService::class)->postSalesReturn($this->draftReturn($invoice, $line, $item, $cash));

        $this->assertSame(self::GROSS + self::EXCL_TAX, (float) $posted->paymentVoucher->amount);
    }
}
