<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\PriceQuote;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** نافذة «إتمام البيع/العرض» الخاصة بمساحات «وزن بدون مخزون» فقط، و«حفظ وترحيل». */
class NoStockCheckoutDialogTest extends TestCase
{
    use RefreshDatabase;

    private ProductCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Account::create(['name' => 'مدير', 'email' => 'co-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $admin->id, 'is_admin' => true]);
        $admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($admin)
            ->post(route('workspaces.store'), ['name' => 'فرع النافذة', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])
            ->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع النافذة')->firstOrFail());
        $this->category = ProductCategory::create(['name' => 'عيار 21', 'code_prefix' => 'CO', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
    }

    public function test_invoice_and_quote_pages_use_the_checkout_dialog_with_cash_tab_first(): void
    {
        // نقارن نصوصًا قصيرة بدل assertSee حتى لا تُطبع صفحة كاملة عند الفشل.
        $invoice = $this->get(route('sales-invoices.create'))->assertOk()->getContent();
        foreach (['id="checkoutDialog"', 'data-open-checkout', 'إتمام البيع', 'حفظ وترحيل'] as $needle) {
            $this->assertTrue(str_contains($invoice, $needle), 'invoice page misses: '.$needle);
        }
        $this->assertFalse(str_contains($invoice, 'هل يوجد رقم ضريبي؟') && ! str_contains($invoice, 'class="hidden"'));
        $this->assertLessThan(strpos($invoice, 'data-customer-type-btn="registered"'), strpos($invoice, 'data-customer-type-btn="walk_in"'), 'cash tab must come first');

        $quote = $this->get(route('price-quotes.create'))->assertOk()->getContent();
        foreach (['id="checkoutDialog"', 'إتمام عرض السعر', 'حفظ عرض السعر', 'نوع الوثيقة'] as $needle) {
            $this->assertTrue(str_contains($quote, $needle), 'quote page misses: '.$needle);
        }
        $this->assertFalse(str_contains($quote, 'هل يوجد رقم ضريبي؟'));
    }

    public function test_save_and_post_posts_the_invoice_and_plain_save_keeps_a_draft(): void
    {
        $cash = \App\Models\CashAccount::create([
            'name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true,
            'ledger_account_id' => \App\Models\AccountingAccount::where('code', 'like', '1207%')->where('is_group', false)->value('id'),
        ]);
        $payload = [
            'payment_method' => 'cash', 'cash_account_id' => $cash->id,
            'customer_type' => 'walk_in', 'walk_in_name' => 'مشتري', 'walk_in_phone' => '0500000000',
            'tax_mode' => 'inclusive',
            'lines' => [['line_type' => 'weight_pool', 'product_category_id' => $this->category->id, 'weight_g' => 10, 'sale_price' => 5000, 'gold_price_per_gram' => 400]],
        ];

        $this->post(route('sales-invoices.store'), $payload)->assertSessionHasNoErrors();
        $this->assertSame('draft', SalesInvoice::firstOrFail()->status);

        $this->post(route('sales-invoices.store'), $payload + ['post_after_save' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('posted', SalesInvoice::latest('id')->firstOrFail()->status);

        // بلا صندوق: تُحفظ مسودة ويظهر السبب بدل أن تضيع البيانات.
        unset($payload['payment_method'], $payload['cash_account_id']);
        $this->post(route('sales-invoices.store'), $payload + ['post_after_save' => '1'])->assertSessionHas('warning');
        $this->assertSame('draft', SalesInvoice::latest('id')->firstOrFail()->status);
    }

    public function test_quote_saves_from_the_dialog_with_a_cash_buyer(): void
    {
        $this->post(route('price-quotes.store'), [
            'customer_type' => 'walk_in', 'payment_method' => 'cash', 'walk_in_name' => 'مشتري', 'walk_in_phone' => '0500000001',
            'walk_in_identity_type' => 'national_id', 'walk_in_identity_number' => '1000000000',
            'lines' => [['product_category_id' => $this->category->id, 'weight_g' => 10, 'sale_price' => 5000, 'gold_price_per_gram' => 400]],
        ])->assertSessionHasNoErrors();

        $this->assertSame('مشتري', PriceQuote::firstOrFail()->walk_in_name);
    }

    public function test_price_quote_template_editor_has_the_same_payment_options_as_the_sales_invoice(): void
    {
        $options = [];
        foreach (['sales_invoice', 'price_quote'] as $type) {
            $template = \App\Models\PrintTemplate::create(['name' => $type, 'document_type' => $type, 'is_default' => true, 'config' => []]);
            $html = $this->get(route('print-templates.edit', $template))->assertOk()->getContent();
            preg_match_all('/name="config\[(show_[a-z_]+|hide_[a-z_]+)\]"/', $html, $m);
            $options[$type] = array_unique($m[1]);
        }

        foreach (['show_payment_method', 'show_payment_breakdown', 'show_payment_total', 'show_payment_remaining', 'hide_zero_payment_methods'] as $key) {
            $this->assertContains($key, $options['price_quote'], $key);
        }
        $this->assertSame([], array_values(array_diff($options['sales_invoice'], $options['price_quote'], ['show_commission_rows'])));
    }
}
