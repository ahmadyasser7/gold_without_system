<?php

namespace Tests\Feature;

use App\Http\Controllers\FinancialReportController;
use App\Models\Account;
use App\Models\CashAccount;
use App\Services\FinancialReportService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class CashFlowStatementTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_flow_classifies_entries_by_activity_and_reconciles_with_the_cash_balance(): void
    {
        $ws = CurrentWorkspace::id();
        $assets = $this->account($ws, null, '1', 'الأصول', 'asset', 'debit', true, 1);
        $nonCurrent = $this->account($ws, $assets, '11', 'الأصول غير المتداولة', 'asset', 'debit', true, 2);
        $fixed = $this->account($ws, $nonCurrent, '11010001', 'الأثاث', 'asset', 'debit', false, 3);
        $cashLedgerA = $this->account($ws, $assets, '12070001', 'الصندوق الرئيسي', 'asset', 'debit', false, 3);
        $cashLedgerB = $this->account($ws, $assets, '12070002', 'صندوق الفرع', 'asset', 'debit', false, 3);
        $revenue = $this->account($ws, null, '41010001', 'المبيعات', 'revenue', 'credit', false, 1);
        $equity = $this->account($ws, null, '31010001', 'رأس المال', 'equity', 'credit', false, 1);

        CashAccount::create(['name' => 'الصندوق الرئيسي', 'type' => 'cash', 'ledger_account_id' => $cashLedgerA, 'opening_balance' => 0, 'is_active' => true]);
        CashAccount::create(['name' => 'صندوق الفرع', 'type' => 'cash', 'ledger_account_id' => $cashLedgerB, 'opening_balance' => 0, 'is_active' => true]);

        $this->entry($ws, 1, '2026-08-10', 'sales_invoice', [[$cashLedgerA, 1000, 0], [$revenue, 0, 1000]]);
        // سند قبض بحساب مقابل رأس مال: تمويلي
        $this->entry($ws, 2, '2026-08-11', 'receipt_voucher', [[$cashLedgerA, 5000, 0], [$equity, 0, 5000]]);
        // سند صرف بحساب مقابل أصل غير متداول: استثماري
        $this->entry($ws, 3, '2026-08-12', 'payment_voucher', [[$fixed, 300, 0], [$cashLedgerA, 0, 300]]);
        // شراء أصل ثابت: استثماري
        $this->entry($ws, 4, '2026-08-13', 'asset', [[$fixed, 200, 0], [$cashLedgerA, 0, 200]]);
        // تحويل بين صندوقين: يُستبعد من الأقسام ولا يغيّر الإجمالي
        $this->entry($ws, 5, '2026-08-14', 'cash_transfer', [[$cashLedgerB, 100, 0], [$cashLedgerA, 0, 100]]);
        // قيد قبل الفترة يدخل الرصيد الافتتاحي فقط
        $this->entry($ws, 6, '2026-07-01', 'sales_invoice', [[$cashLedgerA, 400, 0], [$revenue, 0, 400]]);

        $data = app(FinancialReportService::class)->cashFlow('2026-08-01', '2026-08-31');

        $this->assertSame(1000.0, (float) $data['operating']['total']);
        $this->assertSame(-500.0, (float) $data['investing']['total']);
        $this->assertSame(5000.0, (float) $data['financing']['total']);
        $this->assertSame(5500.0, (float) $data['net_change']);
        $this->assertSame(400.0, (float) $data['opening_cash']);
        $this->assertSame(5900.0, (float) $data['closing_cash_actual']);
        $this->assertSame(0.0, (float) $data['difference']);
        $this->assertSame('فاتورة بيع', $data['operating']['rows'][0]['label']);
    }

    public function test_cash_flow_page_and_print_render(): void
    {
        $account = Account::create([
            'name' => 'مدير اختبار', 'email' => 'cash-flow-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($account);

        $request = Request::create('/', 'GET', ['from' => '2026-08-01', 'to' => '2026-08-31']);
        $controller = app(FinancialReportController::class);

        $page = $controller->cashFlow($request, app(FinancialReportService::class))->with('errors', new ViewErrorBag)->render();
        $this->assertStringContainsString('الأنشطة التشغيلية', $page);
        $this->assertStringContainsString('الأنشطة التمويلية', $page);

        $print = $controller->cashFlowPrint($request, app(FinancialReportService::class))->with('errors', new ViewErrorBag)->render();
        $this->assertStringContainsString('قائمة التدفقات النقدية', $print);
    }

    private function entry(int $ws, int $no, string $date, string $source, array $lines): void
    {
        $now = now();
        $yearId = DB::table('accounting_fiscal_years')->where('workspace_id', $ws)->value('id')
            ?? DB::table('accounting_fiscal_years')->insertGetId([
                'workspace_id' => $ws, 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
                'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
        $periodId = DB::table('accounting_periods')->where('workspace_id', $ws)->value('id')
            ?? DB::table('accounting_periods')->insertGetId([
                'workspace_id' => $ws, 'fiscal_year_id' => $yearId, 'name' => 'السنة',
                'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
        $entryId = DB::table('accounting_journal_entries')->insertGetId([
            'workspace_id' => $ws, 'entry_no' => 'CF-'.$no, 'entry_date' => $date, 'fiscal_year_id' => $yearId,
            'period_id' => $periodId, 'status' => 'posted', 'source_type' => $source, 'posted_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach ($lines as $i => [$accountId, $debit, $credit]) {
            DB::table('accounting_journal_entry_lines')->insert([
                'workspace_id' => $ws, 'journal_entry_id' => $entryId, 'accounting_account_id' => $accountId,
                'line_no' => $i + 1, 'debit' => $debit, 'credit' => $credit, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    private function account(int $ws, ?int $parentId, string $code, string $name, string $type, string $normal, bool $isGroup, int $level): int
    {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $ws, 'parent_id' => $parentId, 'code' => $code, 'name_ar' => $name, 'account_type' => $type,
            'normal_balance' => $normal, 'is_group' => $isGroup, 'is_system' => false, 'allow_manual_entries' => ! $isGroup,
            'level' => $level, 'sort_order' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
