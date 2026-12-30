<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ProductCategory;
use App\Models\PurchaseVoucher;
use App\Models\PurchaseVoucherItem;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
use App\Services\AccountingPostingService;
use App\Services\ExpensePostingService;
use App\Services\VatReturnService;
use App\Support\CurrentWorkspace;
use App\Support\WorkspaceModules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** وحدة «الإقرار الضريبي»: خاصة بـ«وزن بدون مخزون»، مطفأة افتراضيًا، وخاناتها (1/3 مبيعات، 7 مشتريات، 13/16 الصافي) ومطابقتها. */
class VatReturnTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $subKind): void
    {
        $a = Account::create(['name' => 'مدير', 'email' => 'vr-'.str()->uuid().'@example.test', 'password' => 'password']);
        $a->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $a->id, 'is_admin' => true]);
        $this->actingAs($a);
        $ws = current_workspace();
        $ws->forceFill(['type' => 'sub', 'sub_kind' => $subKind])->save();
        CurrentWorkspace::set($ws->fresh());
    }

    public function test_not_offered_for_pieces_or_weight_workspaces(): void
    {
        foreach (['pieces', 'weight'] as $kind) {
            $this->admin($kind);
            $ws = current_workspace();
            $ws->forceFill(['enabled_modules' => ['vat_return' => true]])->save();
            CurrentWorkspace::set($ws->fresh());

            $this->assertFalse(WorkspaceModules::enabled('vat_return'), $kind);
            $this->get(route('reports.vat-return'))->assertNotFound();
            $this->get(route('settings.modules'))->assertOk()->assertDontSee('الإقرار الضريبي');
        }
    }

    public function test_boxes_adjustments_net_and_ledger_check(): void
    {
        $this->admin('weight_no_stock');
        $this->get(route('reports.vat-return'))->assertNotFound();
        $this->post(route('settings.modules.toggle', 'vat_return'), ['on' => 1])->assertSessionHasNoErrors();
        CurrentWorkspace::set(current_workspace()->fresh());

        $acc = fn ($code, $name, $type, $bal = 'debit') => AccountingAccount::create(['code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $bal, 'is_group' => false, 'is_active' => true]);
        $cashLedger = $acc('11101', 'الصندوق', 'asset');
        $capital = $acc('31001', 'رأس المال', 'equity', 'credit');
        $acc('12110001', 'ضريبة المشتريات', 'asset');
        $acc('22090001', 'ضريبة المبيعات', 'liability', 'credit');
        $rent = $acc('51001', 'الإيجار', 'expense');
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true]);
        $posting = app(AccountingPostingService::class);
        $posting->post($posting->createDraft('رصيد', [['accounting_account_id' => $cashLedger->id, 'debit' => 5000], ['accounting_account_id' => $capital->id, 'credit' => 5000]], '2026-12-01'));

        $g24 = ProductCategory::create(['name' => 'سبائك 24', 'code_prefix' => 'G24', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 24]);
        $g21 = ProductCategory::create(['name' => 'عيار 21', 'code_prefix' => 'G21', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
        $line = fn (SalesInvoice $i, ProductCategory $c, float $w, float $total, float $tax) => SalesInvoiceLine::forceCreate([
            'sales_invoice_id' => $i->id, 'line_type' => 'weight_pool', 'product_category_id' => $c->id, 'qty' => 1, 'weight_g' => $w,
            'unit_price' => $total, 'line_total' => $total, 'line_tax' => $tax, 'tax_mode' => $tax > 0 ? 'inclusive' : 'none',
        ]);
        $inv = fn ($no, $status, $mode, $at) => SalesInvoice::forceCreate(['invoice_no' => $no, 'walk_in_name' => 'عميل', 'status' => $status, 'tax_mode' => $mode, 'subtotal' => 0, 'tax' => 0, 'total' => 0, 'payment_method' => 'cash', 'posted_at' => $at]);

        $i1 = $inv('SI-1', 'posted', 'mixed', '2026-12-20 10:00:00');
        $line($i1, $g24, 2, 800, 0);
        $l21 = $line($i1, $g21, 3, 1150, 150);
        $line($inv('SI-2', 'posted', 'inclusive', '2026-12-21 10:00:00'), $g21, 1, 575, 75);
        $line($inv('SI-3', 'posted', 'none', '2026-12-22 10:00:00'), $g24, 1, 400, 0);
        $line($inv('SI-4', 'canceled', 'none', '2026-12-22 10:00:00'), $g24, 9, 9999, 0);      // ملغاة
        $line($inv('SI-5', 'posted', 'inclusive', '2026-11-15 10:00:00'), $g21, 1, 575, 75);   // خارج الفترة
        $ret = SalesReturn::forceCreate(['return_no' => 'SR-1', 'sales_invoice_id' => $i1->id, 'return_date' => '2026-12-23', 'status' => 'posted', 'posted_at' => '2026-12-23 10:00:00']);
        SalesReturnLine::forceCreate(['sales_return_id' => $ret->id, 'sales_invoice_line_id' => $l21->id, 'line_type' => 'weight_pool', 'weight_g_returned' => 1]);

        $exp = fn ($mode, $amount) => Expense::create(['expense_no' => Expense::nextNumber(), 'expense_date' => '2026-12-22', 'cash_account_id' => $cash->id, 'expense_account_id' => $rent->id, 'description' => 'مصروف', 'tax_mode' => $mode,
            'amount' => Expense::split($amount, $mode)[0], 'vat_amount' => Expense::split($amount, $mode)[1], 'total' => Expense::split($amount, $mode)[2], 'status' => 'draft']);
        app(ExpensePostingService::class)->post($exp('inclusive', 1150));
        app(ExpensePostingService::class)->post($exp('none', 200));
        $exp('exclusive', 999); // مسودة: لا تُحتسب

        $v = PurchaseVoucher::forceCreate(['voucher_no' => 'PV-1', 'voucher_date' => '2026-12-23', 'customer_type' => PurchaseVoucher::TYPE_CASH, 'customer_name' => 'بائع', 'share_token' => str()->random(32), 'share_pin' => '1']);
        PurchaseVoucherItem::forceCreate(['purchase_voucher_id' => $v->id, 'name' => 'كسر', 'karat' => 21, 'weight_g' => 2, 'cost' => 400, 'sort_order' => 0]);

        $d = app(VatReturnService::class)->build('2026-12-01', '2026-12-31');

        $this->assertSame(['amount' => 1500.0, 'adjust' => -333.33, 'vat' => 225.0, 'adjust_vat' => -50.0, 'count' => 2], $d['sales']['standard']);
        $this->assertSame(['amount' => 1200.0, 'adjust' => 0.0, 'vat' => 0.0, 'adjust_vat' => 0.0, 'count' => 2], $d['sales']['zero']);
        $this->assertSame(175.0, $d['sales_vat']);
        $this->assertSame(['amount' => 1000.0, 'adjust' => 0.0, 'vat' => 150.0, 'adjust_vat' => 0.0, 'count' => 1], $d['purchases']['standard']);
        $this->assertSame(150.0, $d['purchases_vat']);
        $this->assertSame(25.0, $d['net_vat']);
        $this->assertSame(['scrap_vouchers' => 1, 'scrap_amount' => 400.0, 'scrap_weight' => 2.0, 'non_vat_expenses' => 200.0, 'non_vat_expenses_count' => 1], $d['outside']);
        // مطابقة: المدخلات مرحّلة من المصروف = مطابقة؛ الفواتير هنا بلا قيود فيظهر فرق المخرجات
        $this->assertSame(['output' => 0.0, 'input' => 150.0, 'output_diff' => -175.0, 'input_diff' => 0.0], $d['gl']);

        $boxes = VatReturnService::boxes($d);
        $this->assertSame(['1', '2', '3', '4', '5', '6'], array_column($boxes['sales'], 'no'));
        $this->assertSame(175.0, $boxes['sales'][0]['vat']);
        $this->assertSame(2700.0, $boxes['sales'][5]['amount']);
        $this->assertSame(25.0, $boxes['net'][3]['vat']);

        $q = ['date_from' => '2026-12-01', 'date_to' => '2026-12-31'];
        $this->get(route('reports.vat-return', $q))->assertOk()->assertSee('صافي الضريبة المستحقة')->assertSee('SR-1')->assertSee('333.33');
        $this->get(route('reports.vat-return', ['preset' => 'last_quarter']))->assertOk();
        $this->get(route('reports.vat-return.export', $q))->assertOk();
        $this->get(route('reports.vat-return.print', $q))->assertOk()->assertSee('الإقرار الضريبي')->assertSee('25.00');
        config(['ui.test_force_v2' => true]);
        $html = $this->get(route('reports.vat-return', $q))->assertOk()->getContent();
        foreach (['المبيعات', 'المشتريات', 'صافي الضريبة', 'المستندات', 'SI-2'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }
}
