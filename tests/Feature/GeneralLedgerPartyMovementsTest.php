<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\OpeningEntry;
use App\Models\Supplier;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * دفتر الأستاذ: حركة عميل/مورد كاملة في كل الحسابات (الرصيد الافتتاحي + كل سطور القيود الموسومة به).
 */
class GeneralLedgerPartyMovementsTest extends TestCase
{
    use RefreshDatabase;

    private int $ws;

    private function admin(): Account
    {
        $account = Account::create([
            'name' => 'مدير', 'email' => 'gl-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function accountRow(string $code, string $name, string $type, string $normal): int
    {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $this->ws, 'parent_id' => null, 'code' => $code, 'name_ar' => $name, 'account_type' => $type,
            'normal_balance' => $normal, 'is_group' => false, 'is_system' => false, 'allow_manual_entries' => true,
            'level' => 1, 'sort_order' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function entry(int $no, string $date, string $source, array $lines): void
    {
        $now = now();
        $yearId = DB::table('accounting_fiscal_years')->where('workspace_id', $this->ws)->value('id')
            ?? DB::table('accounting_fiscal_years')->insertGetId([
                'workspace_id' => $this->ws, 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
                'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
        $periodId = DB::table('accounting_periods')->where('workspace_id', $this->ws)->value('id')
            ?? DB::table('accounting_periods')->insertGetId([
                'workspace_id' => $this->ws, 'fiscal_year_id' => $yearId, 'name' => 'السنة',
                'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
        $entryId = DB::table('accounting_journal_entries')->insertGetId([
            'workspace_id' => $this->ws, 'entry_no' => 'GL-'.$no, 'entry_date' => $date, 'fiscal_year_id' => $yearId,
            'period_id' => $periodId, 'status' => 'posted', 'source_type' => $source, 'posted_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach ($lines as $i => [$accountId, $debit, $credit, $partyType, $partyId]) {
            DB::table('accounting_journal_entry_lines')->insert([
                'workspace_id' => $this->ws, 'journal_entry_id' => $entryId, 'accounting_account_id' => $accountId,
                'line_no' => $i + 1, 'debit' => $debit, 'credit' => $credit, 'party_type' => $partyType, 'party_id' => $partyId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function test_the_page_lists_every_movement_of_a_customer_across_accounts_with_a_running_balance(): void
    {
        $this->ws = CurrentWorkspace::id();
        $customer = Customer::create(['number' => 9001, 'name' => 'عميل دفتر الأستاذ']);
        $cash = $this->accountRow('12070001', 'الصندوق', 'asset', 'debit');
        $payable = $this->accountRow('22030001', 'ذمم العملاء', 'liability', 'credit');
        $other = $this->accountRow('22040001', 'سندات عرض', 'liability', 'credit');

        $opening = OpeningEntry::create(['entry_no' => OpeningEntry::nextNumber('customers'), 'entry_type' => 'customers', 'status' => 'posted', 'posted_at' => '2026-01-05']);
        $opening->lines()->create(['party_type' => 'customer', 'customer_id' => $customer->id, 'debit' => 0, 'credit' => 1000, 'note' => 'رصيد قديم']);

        $this->entry(1, '2026-02-01', 'payment_voucher', [[$cash, 0, 300, null, null], [$payable, 300, 0, 'customer', $customer->id]]);
        $this->entry(2, '2026-03-01', 'offer_voucher', [[$other, 0, 500, 'customer', $customer->id], [$cash, 500, 0, null, null]]);

        $html = $this->actingAs($this->admin())
            ->get(route('accounting.reports.general-ledger', ['party_type' => 'customer', 'party' => '9001 — عميل دفتر الأستاذ']))
            ->assertOk()->assertSee('party-ledger', false)->getContent();

        $this->assertSame(3, substr_count($html, 'data-testid="party-ledger-row"'));
        $this->assertStringContainsString('22030001', $html);
        $this->assertStringContainsString('22040001', $html);
        // مدين − دائن: −1000 ثم −700 ثم −1200
        $this->assertMatchesRegularExpression('/data-testid="party-ledger-closing">-1,200\.00</', $html);
    }

    public function test_a_supplier_is_resolved_by_name_and_the_date_filter_carries_the_opening_forward(): void
    {
        $this->ws = CurrentWorkspace::id();
        $this->accountRow('2201', 'الموردون', 'liability', 'credit'); // مجموعة حسابات الموردين التي يُنشأ تحتها حساب كل مورد
        $supplier = Supplier::create(['number' => 8001, 'name' => 'مورد اختبار']);
        $payable = $this->accountRow('21010001', 'ذمم الموردين', 'liability', 'credit');
        $cash = $this->accountRow('12070001', 'الصندوق', 'asset', 'debit');
        $this->entry(1, '2026-01-10', 'purchase_invoice', [[$cash, 0, 0, null, null], [$payable, 0, 400, 'supplier', $supplier->id]]);
        $this->entry(2, '2026-04-10', 'payment_voucher', [[$payable, 150, 0, 'supplier', $supplier->id], [$cash, 0, 150, null, null]]);

        $html = $this->actingAs($this->admin())
            ->get(route('accounting.reports.general-ledger', ['party_type' => 'supplier', 'party' => 'مورد اختبار', 'from' => '2026-03-01']))
            ->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-testid="party-ledger-row"'));
        // الافتتاح 400 (دائن − مدين) ثم سداد 150
        $this->assertMatchesRegularExpression('/data-testid="party-ledger-closing">250\.00</', $html);
    }

    public function test_print_includes_the_party_group_and_unknown_party_shows_a_message(): void
    {
        $this->ws = CurrentWorkspace::id();
        $customer = Customer::create(['number' => 9002, 'name' => 'عميل للطباعة']);
        $opening = OpeningEntry::create(['entry_no' => OpeningEntry::nextNumber('customers'), 'entry_type' => 'customers', 'status' => 'posted', 'posted_at' => '2026-01-05']);
        $opening->lines()->create(['party_type' => 'customer', 'customer_id' => $customer->id, 'debit' => 0, 'credit' => 250, 'note' => 'مبالغ مستحقة']);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('accounting.reports.general-ledger.print', ['party_type' => 'customer', 'party' => '9002 — عميل للطباعة']))
            ->assertOk()->assertSee('حركة العميل #9002', false)->assertSee('مبالغ مستحقة');

        $this->actingAs($admin)
            ->get(route('accounting.reports.general-ledger', ['party_type' => 'customer', 'party' => 'لا يوجد']))
            ->assertOk()->assertSee('لم أجد');
    }
}
