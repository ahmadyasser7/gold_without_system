<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * قرار المالك 2026-12-30: طريقة الدفع في فاتورة البيع إلزامية، و«آجل» خيار صريح للعميل المسجّل.
 * «آجل» يُخزَّن كما كان (payment_method = null) فلا يتغير الترحيل ولا كشوف الحساب.
 */
class SalesInvoicePaymentRequiredTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_without_payment_method_is_rejected(): void
    {
        $this->admin();

        $this->withoutMiddleware()->from(route('sales-invoices.create'))
            ->post(route('sales-invoices.store'), $this->registered())
            ->assertSessionHasErrors(['payment_method' => 'اختر طريقة الدفع: نقدي أو شبكة أو تحويل أو مختلط أو آجل.']);
        $this->assertDatabaseCount('sales_invoices', 0);
    }

    public function test_explicit_credit_for_a_registered_customer_is_stored_as_credit(): void
    {
        $this->admin();

        $this->withoutMiddleware()->post(route('sales-invoices.store'), $this->registered() + ['payment_method' => 'credit'])
            ->assertSessionHasNoErrors();

        $invoice = SalesInvoice::firstOrFail();
        $this->assertNull($invoice->payment_method);
        $this->assertNull($invoice->cash_account_id);
        $this->assertNull($invoice->payment_allocations);
    }

    public function test_walk_in_customer_cannot_buy_on_credit(): void
    {
        $this->admin();

        $this->withoutMiddleware()->post(route('sales-invoices.store'), $this->walkIn() + ['payment_method' => 'credit'])
            ->assertSessionHasErrors(['payment_method' => 'العميل النقدي لا يُباع له آجل — اختر نقدي أو شبكة أو تحويل أو مختلط.']);
        $this->assertDatabaseCount('sales_invoices', 0);
    }

    public function test_cash_payment_still_requires_the_receiving_account(): void
    {
        $this->admin();

        $this->withoutMiddleware()->post(route('sales-invoices.store'), $this->walkIn() + ['payment_method' => 'cash'])
            ->assertSessionHasErrors('cash_account_id');

        $this->flushSession();
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        $this->withoutMiddleware()->post(route('sales-invoices.store'), $this->walkIn() + ['payment_method' => 'cash', 'cash_account_id' => $cash->id])
            ->assertSessionHasNoErrors();
        $this->assertSame('cash', SalesInvoice::firstOrFail()->payment_method);
    }

    public function test_modern_form_marks_payment_as_required_and_offers_credit(): void
    {
        $this->admin();

        $this->get(route('sales-invoices.create'))->assertOk()
            ->assertSee('طريقة الدفع *', false)
            ->assertSee('آجل (على حساب العميل)', false)
            ->assertDontSee('طريقة الدفع (اختياري)', false);
    }

    private function admin(): void
    {
        $a = Account::create(['name' => 'مدير', 'email' => 'spr-'.str()->uuid().'@example.test', 'password' => 'password']);
        $a->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $a->id, 'is_admin' => true]);
        $this->actingAs($a);
    }

    private function registered(): array
    {
        return [
            'customer_type' => 'registered',
            'party_id' => Customer::create(['name' => 'عميل مسجّل', 'phone' => '0500000009'])->id,
            'tax_mode' => 'exclusive',
            'payment_mode' => 'single',
            'lines' => [['jewelry_item_id' => $this->item()->id, 'unit_price' => 150]],
        ];
    }

    private function walkIn(): array
    {
        return [
            'customer_type' => 'walk_in',
            'walk_in_name' => 'عميل نقدي',
            'tax_mode' => 'exclusive',
            'payment_mode' => 'single',
            'lines' => [['jewelry_item_id' => $this->item()->id, 'unit_price' => 150]],
        ];
    }

    private function item(): JewelryItem
    {
        $category = ProductCategory::firstOrCreate(['name' => 'ذهب'], ['code_prefix' => 'G', 'is_active' => true]);
        $warehouse = Warehouse::firstOrCreate(['code' => '01'], ['name' => 'المخزن الرئيسي', 'type' => 'inventory']);

        return JewelryItem::create([
            'item_code' => 'ITEM-'.uniqid(), 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة اختبار', 'cost' => 100, 'sell_price' => 150, 'status' => 'in_stock', 'condition' => 'new',
        ]);
    }
}
