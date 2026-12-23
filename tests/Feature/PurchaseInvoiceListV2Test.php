<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** قائمة فواتير الشراء (V2): الفلاتر وأعداد التبويبات وحالة السداد المحسوبة وعرض V2 فعليًا. */
class PurchaseInvoiceListV2Test extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions = ['view', 'create', 'edit', 'cancel'])
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'st-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'purchase_invoices', 'actions' => $actions]);

        return $account;
    }

    private function supplier(): Supplier
    {
        AccountingAccount::firstOrCreate(['code' => '2201'], ['name_ar' => 'الموردون', 'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);

        return Supplier::firstOrCreate(['name' => 'مورد الاختبار']);
    }

    private function inv(string $no, string $status, array $extra = []): PurchaseInvoice
    {
        $supplier = $this->supplier();

        return PurchaseInvoice::forceCreate($extra + [
            'invoice_no' => $no, 'party_type' => 'supplier', 'supplier_id' => $supplier->id, 'invoice_date' => '2026-06-15',
            'payment_timing' => 'deferred', 'tax_mode' => 'no_tax', 'subtotal' => 100, 'tax_amount' => 0, 'total' => 100, 'status' => $status,
        ]);
    }

    private function list(array $q = [], ?Account $user = null)
    {
        return $this->actingAs($user ?? $this->user())->withUnencryptedCookie('ui_version', 'v2')->get(route('purchase-invoices.index', $q));
    }

    public function test_v2_view_is_served_with_counts_per_status(): void
    {
        $this->inv('PI-A', 'draft');
        $this->inv('PI-B', 'posted');
        $this->inv('PI-C', 'posted');
        $this->inv('PI-D', 'canceled');

        $res = $this->list()->assertOk();
        $res->assertSee('lst-grid', false)->assertSee('PI-A')->assertSee('PI-D')->assertSee('نوع الطرف')->assertSee('حالة السداد');
        $this->assertEquals(['all' => 4, 'draft' => 1, 'posted' => 2, 'canceled' => 1], $res->viewData('statusCounts'));
    }

    public function test_status_tab_and_search_filter_rows_but_counts_ignore_status(): void
    {
        $this->inv('PI-A', 'draft');
        $this->inv('PI-B', 'posted');

        $res = $this->list(['status' => 'posted'])->assertOk();
        $res->assertSee('PI-B')->assertDontSee('PI-A');
        $this->assertSame(2, $res->viewData('statusCounts')['all']);

        $this->list(['search' => 'PI-A'])->assertSee('PI-A')->assertDontSee('PI-B');
        $this->list(['search' => 'مورد الاختبار'])->assertSee('PI-A')->assertSee('PI-B');
    }

    public function test_date_range_filter_uses_invoice_date(): void
    {
        $this->inv('PI-OLD', 'posted', ['invoice_date' => '2026-01-10']);
        $this->inv('PI-NEW', 'posted', ['invoice_date' => '2026-03-10']);

        $this->list(['from' => '2026-03-01'])->assertSee('PI-NEW')->assertDontSee('PI-OLD');
        $this->list(['to' => '2026-02-01'])->assertSee('PI-OLD')->assertDontSee('PI-NEW');
        $this->list(['from' => '2026/01/01', 'to' => '2026/01/31'])->assertSee('PI-OLD')->assertDontSee('PI-NEW');
        $this->list(['from' => 'garbage'])->assertSee('PI-OLD')->assertSee('PI-NEW');
    }

    public function test_payment_timing_and_payment_status_filters(): void
    {
        $this->inv('PI-IMM', 'posted', ['payment_timing' => 'immediate', 'payment_method' => 'cash']);
        $this->inv('PI-DEF', 'posted');
        $this->inv('PI-DRAFT', 'draft', ['payment_timing' => 'immediate', 'payment_method' => 'cash']);

        $this->list(['pay' => 'immediate'])->assertSee('PI-IMM')->assertSee('PI-DRAFT')->assertDontSee('PI-DEF');
        $this->list(['pay' => 'deferred'])->assertSee('PI-DEF')->assertDontSee('PI-IMM');
        $this->list(['ps' => 'paid'])->assertSee('PI-IMM')->assertDontSee('PI-DEF')->assertDontSee('PI-DRAFT');
        $this->list(['ps' => 'unpaid'])->assertSee('PI-DEF')->assertDontSee('PI-IMM')->assertDontSee('PI-DRAFT');
        $this->list(['ps' => 'partial'])->assertDontSee('PI-IMM')->assertDontSee('PI-DEF');
        $this->list(['pay' => 'bogus'])->assertSee('PI-IMM')->assertSee('PI-DEF');
    }

    public function test_row_payment_snapshot_for_immediate_and_deferred(): void
    {
        $imm = $this->inv('PI-IMM', 'posted', ['payment_timing' => 'immediate', 'total' => 250]);
        $def = $this->inv('PI-DEF', 'posted', ['total' => 400]);
        $draft = $this->inv('PI-DRAFT', 'draft');

        $this->assertSame(['paid', 250.0, 0.0], $imm->fresh()->paymentSnapshot());
        $this->assertSame(['unpaid', 0.0, 400.0], $def->fresh()->paymentSnapshot());
        $this->assertSame([null, 0.0, 0.0], $draft->fresh()->paymentSnapshot());
    }

    public function test_party_type_column_and_source_link(): void
    {
        $this->inv('PI-CASH', 'posted', ['party_type' => 'customer', 'customer_id' => null, 'supplier_id' => null, 'walk_in_name' => 'زبون نقدي']);

        $this->list()->assertSee('عميل نقدي')->assertSee('زبون نقدي')->assertSee('مباشر');
    }

    public function test_per_page_is_whitelisted(): void
    {
        foreach (range(1, 30) as $i) {
            $this->inv('PI-'.$i, 'posted');
        }
        $this->assertSame(20, $this->list()->viewData('invoices')->perPage());
        $this->assertSame(25, $this->list(['per' => 25])->viewData('invoices')->perPage());
        $this->assertSame(20, $this->list(['per' => 7])->viewData('invoices')->perPage());
    }

    public function test_page_total_counts_posted_only(): void
    {
        $this->inv('PI-P', 'posted', ['total' => 250]);
        $this->inv('PI-D', 'draft', ['total' => 999]);
        $this->inv('PI-X', 'canceled', ['total' => 777]);

        $this->list()->assertSee('250.00')->assertDontSee('1,249.00')->assertDontSee('2,026.00');
    }

    public function test_buttons_hidden_without_permissions(): void
    {
        $this->inv('PI-A', 'draft');
        $res = $this->list([], $this->user(['view']))->assertOk();
        $res->assertDontSee('id="bCancel"', false)->assertDontSee('data-cancel=', false)->assertDontSee('id="bNew"', false)
            ->assertDontSee('id="bEdit"', false)->assertDontSee('data-edit=', false)->assertDontSee('id="bImport"', false);

        $full = $this->list()->assertOk();
        $full->assertSee('id="bCancel"', false)->assertSee('id="bNew"', false)->assertSee('id="bEdit"', false)->assertSee('id="bImport"', false)->assertSee('importTpl', false);
    }

    public function test_old_ui_still_served_without_v2_cookie(): void
    {
        $this->inv('PI-A', 'draft');
        $this->actingAs($this->user())->get(route('purchase-invoices.index'))->assertOk()->assertDontSee('lst-grid', false);
    }
}
