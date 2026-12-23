<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingJournalEntryLine;
use App\Models\Customer;
use App\Models\OpeningEntry;
use App\Models\Supplier;
use App\Services\PartyLedgerService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** تجميع SQL لأرصدة القوائم (balancesByParty) يطابق PartyLedgerService::customerBalance/supplierBalance لكل طرف. */
class PartyBalancesAggregationTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function acct(string $code): AccountingAccount
    {
        return AccountingAccount::firstOrCreate(['code' => $code], ['name_ar' => 'حساب '.$code, 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_system' => false, 'allow_manual_entries' => true, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);
    }

    private function entry(string $source, string $status, string $type, int $partyId, float $debit, float $credit, string $account = '1203'): void
    {
        $year = DB::table('accounting_fiscal_years')->value('id') ?? DB::table('accounting_fiscal_years')->insertGetId([
            'workspace_id' => CurrentWorkspace::id(), 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $period = DB::table('accounting_periods')->value('id') ?? DB::table('accounting_periods')->insertGetId([
            'workspace_id' => CurrentWorkspace::id(), 'fiscal_year_id' => $year, 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $e = AccountingJournalEntry::forceCreate(['entry_no' => 'T-'.(++$this->n), 'entry_date' => '2026-11-01', 'description' => $source, 'status' => $status, 'source_type' => $source, 'fiscal_year_id' => $year, 'period_id' => $period, 'posted_at' => now()]);
        AccountingJournalEntryLine::forceCreate(['journal_entry_id' => $e->id, 'accounting_account_id' => $this->acct($account)->id, 'line_no' => 1, 'debit' => $debit, 'credit' => $credit, 'party_type' => $type, 'party_id' => $partyId]);
    }

    private function opening(string $type, int $partyId, float $debit, float $credit, string $status = 'posted'): void
    {
        $o = OpeningEntry::create(['entry_no' => 'OB-'.(++$this->n), 'entry_type' => $type === 'customer' ? 'customers' : 'suppliers', 'status' => $status, 'posted_at' => now()]);
        $o->lines()->create(['party_type' => $type, $type.'_id' => $partyId, 'debit' => $debit, 'credit' => $credit]);
    }

    public function test_customer_aggregate_equals_ledger_for_every_customer(): void
    {
        $a = Customer::create(['name' => 'أ', 'phone' => '1']);
        $b = Customer::create(['name' => 'ب', 'phone' => '2']);
        $c = Customer::create(['name' => 'ج', 'phone' => '3']);
        $d = Customer::create(['name' => 'د', 'phone' => '4']);

        $this->opening('customer', $a->id, 250.55, 0);
        $this->opening('customer', $a->id, 900, 0, 'draft');           // مسودة لا تُحتسب
        $this->entry('sales_invoice', 'posted', 'customer', $a->id, 1000.10, 0);
        $this->entry('receipt_voucher', 'posted', 'customer', $a->id, 0, 400.33);
        $this->entry('sales_invoice', 'draft', 'customer', $a->id, 5000, 0);   // مسودة قيد
        $this->entry('sales_invoice', 'posted', 'customer', $b->id, 100, 0);
        $this->entry('receipt_voucher', 'posted', 'customer', $b->id, 0, 100);  // يصفّر
        $this->entry('offer_voucher', 'posted', 'customer', $c->id, 0, 777);    // سند عرض مستبعد
        $this->entry('receipt_voucher', 'posted', 'customer', $c->id, 0, 60);
        $this->entry('reservation', 'posted', 'customer', $c->id, 0, 999, '2204'); // عربون مستبعد

        $svc = app(PartyLedgerService::class);
        $map = $svc->balancesByParty('customer');
        foreach ([$a, $b, $c, $d] as $cu) {
            $this->assertEqualsWithDelta($svc->customerBalance($cu->id), $map[$cu->id] ?? 0.0, 0.001, 'عميل '.$cu->name);
        }
        $this->assertEqualsWithDelta(850.32, $map[$a->id], 0.001);
        $this->assertEqualsWithDelta(-60.0, $map[$c->id], 0.001);
        $this->assertArrayNotHasKey($d->id, $map);

        // تقييد بمعرّفات
        $only = $svc->balancesByParty('customer', [$a->id]);
        $this->assertSame([$a->id], array_keys($only));
    }

    public function test_supplier_aggregate_equals_ledger_with_opposite_sign(): void
    {
        $this->acct('2201');
        $s1 = Supplier::create(['name' => 'مورد 1']);
        $s2 = Supplier::create(['name' => 'مورد 2']);
        $this->opening('supplier', $s1->id, 0, 300);
        $this->entry('purchase_invoice', 'posted', 'supplier', $s1->id, 0, 1200.45, '2201');
        $this->entry('payment_voucher', 'posted', 'supplier', $s1->id, 500, 0, '2201');
        $this->entry('payment_voucher', 'posted', 'supplier', $s2->id, 90, 0, '2201');
        $this->entry('offer_return', 'posted', 'supplier', $s2->id, 1000, 0, '2201'); // مستبعد

        $svc = app(PartyLedgerService::class);
        $map = $svc->balancesByParty('supplier');
        foreach ([$s1, $s2] as $s) {
            $this->assertEqualsWithDelta($svc->supplierBalance($s->id), $map[$s->id] ?? 0.0, 0.001);
        }
        $this->assertEqualsWithDelta(1000.45, $map[$s1->id], 0.001);
        $this->assertEqualsWithDelta(-90.0, $map[$s2->id], 0.001);
    }
}
