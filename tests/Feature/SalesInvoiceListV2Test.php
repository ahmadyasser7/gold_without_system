<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\SalesInvoice;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** قائمة فواتير البيع (V2): الفلاتر الجديدة (تاريخ/دفع/عدد الصفوف) وأعداد التبويبات وعرض V2 فعليًا. */
class SalesInvoiceListV2Test extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions = ['view', 'create', 'cancel'])
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'st-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'sales_invoices', 'actions' => $actions]);

        return $account;
    }

    private function inv(string $no, string $status, array $extra = []): SalesInvoice
    {
        return SalesInvoice::forceCreate($extra + [
            'invoice_no' => $no, 'walk_in_name' => 'عميل '.$no, 'channel' => 'store', 'status' => $status,
            'tax_mode' => 'none', 'subtotal' => 100, 'tax' => 0, 'total' => 100, 'payment_method' => 'cash',
        ]);
    }

    private function list(array $q = [])
    {
        return $this->actingAs($this->user())->withUnencryptedCookie('ui_version', 'v2')->get(route('sales-invoices.index', $q));
    }

    public function test_v2_view_is_served_with_counts_per_status(): void
    {
        $this->inv('SI-A', 'draft');
        $this->inv('SI-B', 'posted');
        $this->inv('SI-C', 'posted');
        $this->inv('SI-D', 'canceled');

        $res = $this->list()->assertOk();
        $res->assertSee('lst-grid', false)->assertSee('SI-A')->assertSee('SI-D');
        $this->assertEquals(['all' => 4, 'draft' => 1, 'posted' => 2, 'canceled' => 1], $res->viewData('statusCounts'));
    }

    public function test_status_tab_and_search_filter_rows_but_counts_ignore_status(): void
    {
        $this->inv('SI-A', 'draft');
        $this->inv('SI-B', 'posted');

        $res = $this->list(['status' => 'posted'])->assertOk();
        $res->assertSee('SI-B')->assertDontSee('SI-A');
        $this->assertSame(2, $res->viewData('statusCounts')['all']);

        $this->list(['search' => 'SI-A'])->assertSee('SI-A')->assertDontSee('SI-B');
    }

    public function test_date_range_filter(): void
    {
        $this->inv('SI-OLD', 'posted', ['created_at' => '2026-01-10 10:00:00']);
        $this->inv('SI-NEW', 'posted', ['created_at' => '2026-03-10 10:00:00']);

        $this->list(['from' => '2026-03-01'])->assertSee('SI-NEW')->assertDontSee('SI-OLD');
        $this->list(['to' => '2026-02-01'])->assertSee('SI-OLD')->assertDontSee('SI-NEW');
        $this->list(['from' => '2026-01-01', 'to' => '2026-01-31'])->assertSee('SI-OLD')->assertDontSee('SI-NEW');
        $this->list(['from' => 'garbage'])->assertSee('SI-OLD')->assertSee('SI-NEW');
    }

    public function test_payment_method_filter_including_mixed_and_credit(): void
    {
        $this->inv('SI-CASH', 'posted');
        $this->inv('SI-CARD', 'posted', ['payment_method' => 'card']);
        $this->inv('SI-MIX', 'posted', ['payment_method' => 'cash', 'payment_allocations' => [['method' => 'cash', 'amount' => 50], ['method' => 'card', 'amount' => 50]]]);
        $this->inv('SI-CRED', 'posted', ['payment_method' => null]);

        $this->list(['pay' => 'cash'])->assertSee('SI-CASH')->assertDontSee('SI-CARD')->assertDontSee('SI-MIX')->assertDontSee('SI-CRED');
        $this->list(['pay' => 'card'])->assertSee('SI-CARD')->assertDontSee('SI-CASH');
        $this->list(['pay' => 'mixed'])->assertSee('SI-MIX')->assertDontSee('SI-CASH')->assertDontSee('SI-CRED');
        $this->list(['pay' => 'credit'])->assertSee('SI-CRED')->assertDontSee('SI-CASH')->assertDontSee('SI-MIX');
    }

    public function test_per_page_is_whitelisted(): void
    {
        foreach (range(1, 30) as $i) {
            $this->inv('SI-'.$i, 'posted');
        }
        $this->assertSame(20, $this->list()->viewData('invoices')->perPage());
        $this->assertSame(25, $this->list(['per' => 25])->viewData('invoices')->perPage());
        $this->assertSame(20, $this->list(['per' => 7])->viewData('invoices')->perPage());
    }

    public function test_page_total_counts_posted_only(): void
    {
        $this->inv('SI-P', 'posted', ['total' => 250]);
        $this->inv('SI-D', 'draft', ['total' => 999]);
        $this->inv('SI-X', 'canceled', ['total' => 777]);

        $this->list()->assertSee('250.00')->assertDontSee('1,249.00')->assertDontSee('2,026.00');
    }

    public function test_cancel_button_hidden_without_cancel_permission(): void
    {
        $this->inv('SI-A', 'draft');
        $res = $this->actingAs($this->user(['view']))->withUnencryptedCookie('ui_version', 'v2')->get(route('sales-invoices.index'))->assertOk();
        $res->assertDontSee('id="bCancel"', false)->assertDontSee('data-cancel=', false)->assertDontSee('id="bNew"', false);
    }

    public function test_old_ui_still_served_without_v2_cookie(): void
    {
        $this->inv('SI-A', 'draft');
        $this->actingAs($this->user())->get(route('sales-invoices.index'))->assertOk()->assertDontSee('lst-grid', false);
    }
}
