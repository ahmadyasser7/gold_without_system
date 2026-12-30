<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * مساحة «الوزن»: (1) فاتورة البيع تفتح بحساب المستودع الافتراضي لا العام، (2) عمود «رقم القطعة» يعرض العيار في الطباعة.
 */
class SalesDefaultsAndKaratCodeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'sk-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    public function test_the_sales_invoice_opens_with_the_default_warehouse_accounts_before_any_line(): void
    {
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));
        $main = CashAccount::create(['name' => 'الصندوق الرئيسي', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        $expo = CashAccount::create(['name' => 'صندوق مبيعات المعرض', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        $net = CashAccount::create(['name' => 'صندوق مراقبة الشبكات', 'type' => 'bank', 'opening_balance' => 0, 'is_active' => true]);
        \App\Models\Setting::current()->update(['default_cash_account_id' => $main->id, 'default_transfer_account_id' => $expo->id, 'default_card_account_id' => $net->id]);
        Warehouse::create(['name' => 'مستودع الذهب', 'code' => 'G1', 'type' => 'inventory',
            'default_cash_account_id' => $expo->id, 'default_transfer_account_id' => $expo->id, 'default_card_account_id' => $net->id]);

        $html = $this->actingAs($this->admin())->get(route('sales-invoices.create'))->assertOk()->getContent();

        // '*' (قبل اختيار أي مستودع) = افتراضيات المستودع الوحيد: نقدي ← المعرض (وليس الصندوق الرئيسي العام)
        $this->assertMatchesRegularExpression('#"\*":\{"cash":'.$expo->id.',"transfer":'.$expo->id.',"card":'.$net->id.'\}#', $html);
        $this->assertDoesNotMatchRegularExpression('#"\*":\{"cash":'.$main->id.'#', $html);
    }

    public function test_the_printed_sales_invoice_shows_the_karat_as_the_piece_number_for_weight_lines(): void
    {
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));
        $warehouse = Warehouse::create(['name' => 'مستودع الذهب', 'code' => 'G1', 'type' => 'inventory']);
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G18', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 18]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('sales-invoices.store'), [
            'customer_type' => 'walk_in', 'payment_method' => 'cash', 'cash_account_id' => \App\Models\CashAccount::firstOrCreate(['name' => 'صندوق الاختبار'], ['type' => 'cash', 'opening_balance' => 0, 'is_active' => true])->id, 'walk_in_name' => 'عميل', 'tax_mode' => 'none',
            'lines' => [['line_type' => 'weight_pool', 'product_category_id' => $category->id, 'warehouse_id' => $warehouse->id,
                'weight_g' => 10, 'gold_price_per_gram' => 300, 'manufacturing_fee' => 0]],
        ])->assertSessionHasNoErrors();

        $html = $this->actingAs($admin)->get(route('sales-invoices.print', SalesInvoice::firstOrFail()))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<td class="number-cell">18</td>#', $html);
        $this->assertStringNotContainsString('<td class="number-cell">وزن</td>', $html);
    }
}
