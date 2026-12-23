<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseSalesDefaultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_and_payment_defaults_are_saved_per_warehouse_and_exposed_to_sales_form(): void
    {
        $account = Account::create([
            'name' => 'مدير افتراضيات البيع',
            'email' => 'sales-defaults-'.str()->uuid().'@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        $inventory = $this->account('13017701', 'مخزون افتراضي', 'asset', 'debit');
        $revenue = $this->account('41017701', 'إيراد افتراضي', 'revenue', 'credit');
        $cost = $this->account('51017701', 'تكلفة افتراضية', 'cost_of_sales', 'debit');
        $cashLedger = $this->account('12077701', 'صندوق افتراضي', 'asset', 'debit');
        $cashAccount = CashAccount::create([
            'name' => 'الصندوق الافتراضي للمستودع', 'type' => 'cash',
            'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true,
        ]);
        $warehouse = Warehouse::create(['name' => 'مستودع الافتراضيات', 'code' => 'D77', 'type' => 'inventory']);

        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->put(route('settings.sales-defaults.update'), [
                'warehouses' => [$warehouse->id => [
                    'inventory_account_id' => $inventory->id,
                    'revenue_account_id' => $revenue->id,
                    'cost_of_sales_account_id' => $cost->id,
                    'default_cash_account_id' => $cashAccount->id,
                    'default_transfer_account_id' => $cashAccount->id,
                    'default_card_account_id' => $cashAccount->id,
                ]],
            ])->assertRedirect();

        $warehouse->refresh();
        $this->assertSame($inventory->id, $warehouse->inventory_account_id);
        $this->assertSame($revenue->id, $warehouse->revenue_account_id);
        $this->assertSame($cost->id, $warehouse->cost_of_sales_account_id);
        $this->assertSame($cashAccount->id, $warehouse->default_cash_account_id);
        $this->assertSame($cashAccount->id, $warehouse->default_transfer_account_id);
        $this->assertSame($cashAccount->id, $warehouse->default_card_account_id);

        $category = ProductCategory::create(['name' => 'ذهب افتراضي', 'code_prefix' => 'DF', 'is_active' => true]);
        JewelryItem::create([
            'item_code' => 'DEFAULT-WH-ITEM', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة الافتراضيات', 'cost' => 100, 'sell_price' => 150, 'status' => 'in_stock', 'condition' => 'new',
        ]);

        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->get(route('settings.sales-defaults'))
            ->assertOk()->assertSee('افتراضيات البيع والحسابات والدفع')->assertSee($warehouse->name);

        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->get(route('sales-invoices.create'))
            ->assertOk()
            ->assertSee('var paymentDefaults =', false)
            ->assertSee('"cash":'.$cashAccount->id, false);

        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->get(route('customer-reservations.create'))
            ->assertOk()
            ->assertSee('var paymentDefaults =', false)
            ->assertSee('"transfer":'.$cashAccount->id, false);

        $this->withoutMiddleware()->actingAs($account)
            ->getJson(route('items.search', ['q' => 'DEFAULT-WH-ITEM', 'status' => 'in_stock']))
            ->assertOk()->assertJsonPath('0.warehouse_id', $warehouse->id);
    }

    private function account(string $code, string $name, string $type, string $normal): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code, 'name_ar' => $name, 'account_type' => $type,
            'normal_balance' => $normal, 'is_group' => false, 'is_active' => true,
        ]);
    }
}
