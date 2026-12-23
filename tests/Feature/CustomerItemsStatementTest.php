<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Services\CustomerItemsStatementService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * «كشف قطع العميل»: القطع المسجّلة تحت اسم العميل بحالتها الحالية وسدادها. عند «كل العملاء» مع تصفية على الحالة أو السداد
 * (مثل مباعة + غير مسددة) يظهر فقط العملاء الذين لديهم قطع مطابقة.
 */
class CustomerItemsStatementTest extends TestCase
{
    use RefreshDatabase;

    private Customer $withUnpaid;
    private Customer $withAvailable;
    private Customer $empty;
    private Customer $withPaid;

    protected function setUp(): void
    {
        parent::setUp();

        $category = ProductCategory::firstOrCreate(['code_prefix' => 'CI'], ['name' => 'ذهب', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مخزن', 'code' => 'CI1', 'type' => 'inventory']);

        $this->withUnpaid = Customer::create(['name' => 'عميل مباعة غير مسددة', 'phone' => '0500000001']);
        $this->withAvailable = Customer::create(['name' => 'عميل قطعة متوفرة', 'phone' => '0500000002']);
        $this->withPaid = Customer::create(['name' => 'عميل مسدد', 'phone' => '0500000004']);
        $this->empty = Customer::create(['name' => 'عميل بلا قطع', 'phone' => '0500000003']);

        $this->consign($this->withUnpaid, $category, $warehouse, 'CI-U1', 'sold', 'unpaid', 700);
        $this->consign($this->withAvailable, $category, $warehouse, 'CI-A1', 'in_stock', null, 400);
        $this->consign($this->withPaid, $category, $warehouse, 'CI-P1', 'sold', 'paid', 900);
    }

    private function consign(Customer $customer, ProductCategory $category, Warehouse $warehouse, string $code, string $status, ?string $payout, float $cost): void
    {
        $item = JewelryItem::create([
            'item_code' => $code, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id, 'name' => 'قطعة '.$code,
            'cost' => $cost, 'status' => $status, 'payout_status' => $payout, 'condition' => 'new', 'karat' => '18', 'weight_g' => 3,
        ]);
        $voucher = OfferVoucher::create([
            'voucher_no' => 'OV-'.$code, 'party_type' => 'customer', 'customer_id' => $customer->id, 'voucher_date' => now()->toDateString(),
            'payment_timing' => 'deferred', 'subtotal' => $cost, 'status' => 'posted', 'posted_at' => now()->subDay(),
        ]);
        $voucher->lines()->create([
            'jewelry_item_id' => $item->id, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id, 'name' => $item->name,
            'weight_g' => 3, 'cost' => $cost, 'condition' => 'new',
        ]);
    }

    private function actingAsAdmin(): static
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'ci-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account);
    }

    private function open(array $query)
    {
        return $this->actingAsAdmin()->get(route('customer-statement.items', $query))->assertOk()->getContent();
    }

    public function test_summary_counts_unique_items_and_separates_unpaid_from_paid_out(): void
    {
        $service = app(CustomerItemsStatementService::class);

        $rows = $service->rowsByCustomer([$this->withUnpaid->id], null, null)->get($this->withUnpaid->id);
        $summary = $service->summary($rows);
        $this->assertSame(1, $summary['count_sold']);
        $this->assertSame(1, $summary['count_sold_unpaid']);
        $this->assertSame(700.0, $summary['cost_sold_unpaid']);
        $this->assertSame(0, $summary['count_paid_out']);

        $paidRows = $service->rowsByCustomer([$this->withPaid->id], null, null)->get($this->withPaid->id);
        $paid = $service->summary($paidRows);
        $this->assertSame(1, $paid['count_paid_out']);
        $this->assertSame(0, $paid['count_sold_unpaid']);
    }

    public function test_selected_customer_shows_the_piece_and_its_payment_state(): void
    {
        $html = $this->open(['customer_id' => [$this->withUnpaid->id]]);

        $this->assertStringContainsString('CI-U1', $html);
        $this->assertStringContainsString('data-customer-items="'.$this->withUnpaid->id.'"', $html);
        $this->assertStringContainsString('غير مسدد', $html);
        $this->assertStringContainsString('OV-CI-U1', $html);
    }

    public function test_all_customers_without_filters_lists_everyone_including_empty_customers(): void
    {
        $html = $this->open(['all' => 1]);

        foreach ([$this->withUnpaid, $this->withAvailable, $this->withPaid, $this->empty] as $customer) {
            $this->assertStringContainsString('data-customer-items="'.$customer->id.'"', $html);
        }
    }

    public function test_all_customers_with_sold_and_unpaid_filters_hides_customers_without_matching_pieces(): void
    {
        $html = $this->open(['all' => 1, 'item_status_filter' => 'sold', 'payment_status_filter' => 'unpaid']);

        $this->assertStringContainsString('data-customer-items="'.$this->withUnpaid->id.'"', $html);
        foreach ([$this->withAvailable, $this->withPaid, $this->empty] as $customer) {
            $this->assertStringNotContainsString('data-customer-items="'.$customer->id.'"', $html);
        }
        $this->assertStringContainsString('CI-U1', $html);
        $this->assertStringNotContainsString('CI-A1', $html);
    }

    public function test_status_filter_alone_and_old_links_with_unpaid_inside_item_status_also_hide_empty_customers(): void
    {
        $sold = $this->open(['all' => 1, 'item_status_filter' => 'sold']);
        $this->assertStringContainsString('data-customer-items="'.$this->withPaid->id.'"', $sold);
        $this->assertStringNotContainsString('data-customer-items="'.$this->empty->id.'"', $sold);

        $legacy = $this->open(['all' => 1, 'item_status_filter' => 'unpaid']);
        $this->assertStringContainsString('data-customer-items="'.$this->withUnpaid->id.'"', $legacy);
        $this->assertStringNotContainsString('data-customer-items="'.$this->withPaid->id.'"', $legacy);
    }

    public function test_explicitly_selected_customers_stay_visible_even_when_they_have_no_matching_pieces(): void
    {
        $html = $this->open(['customer_id' => [$this->withUnpaid->id, $this->empty->id], 'item_status_filter' => 'sold']);

        $this->assertStringContainsString('data-customer-items="'.$this->empty->id.'"', $html);
        $this->assertStringContainsString('لا توجد قطع مسجّلة مطابقة', $html);
    }

    public function test_document_type_and_date_filters(): void
    {
        $offersOnly = $this->open(['all' => 1, 'doc_type' => 'purchase', 'hide_empty' => 1]);
        $this->assertStringNotContainsString('CI-U1', $offersOnly, 'purchase-only filter excludes offer vouchers');

        $future = $this->open(['all' => 1, 'from' => now()->addDay()->toDateString(), 'hide_empty' => 1]);
        $this->assertStringNotContainsString('CI-U1', $future);

        $range = $this->open(['all' => 1, 'from' => now()->subDays(3)->toDateString(), 'to' => now()->toDateString(), 'hide_empty' => 1]);
        $this->assertStringContainsString('CI-U1', $range);
    }

    public function test_the_financial_statement_page_links_to_the_pieces_report(): void
    {
        $html = $this->actingAsAdmin()->get(route('customer-statement'))->assertOk()->getContent();
        $this->assertStringContainsString(route('customer-statement.items'), $html);
    }

    public function test_the_items_statement_can_be_printed_with_the_same_search_and_filters(): void
    {
        // الشاشة فيها زر الطباعة بنفس مرشحات البحث
        $page = $this->open(['customer_id' => [$this->withUnpaid->id]]);
        $this->assertStringContainsString('items-statement-print', $page);
        $this->assertStringContainsString('customer-statement/items/print', $page);

        // طباعة عميل واحد: قطعته فقط
        $html = $this->actingAsAdmin()->get(route('customer-statement.items.print', ['customer_id' => [$this->withUnpaid->id]]))->assertOk()->getContent();
        $this->assertStringContainsString('كشف قطع العميل', $html);
        $this->assertStringContainsString('CI-U1', $html);
        $this->assertStringContainsString('غير مسدد', $html);
        $this->assertStringNotContainsString('CI-A1', $html);
        $this->assertStringNotContainsString('CI-P1', $html);

        // كل العملاء + «مباعة غير مسددة»: تُطبع القطع المطابقة فقط
        $filtered = $this->actingAsAdmin()->get(route('customer-statement.items.print', ['all' => 1, 'item_status_filter' => 'sold', 'payment_status_filter' => 'unpaid']))->assertOk()->getContent();
        $this->assertStringContainsString('CI-U1', $filtered);
        $this->assertStringNotContainsString('CI-A1', $filtered);
        $this->assertStringNotContainsString('CI-P1', $filtered);
        $this->assertStringContainsString('مباعة غير مسددة', $filtered);

        // بلا اختيار عميل: صفحة طباعة فارغة بلا أخطاء
        $this->actingAsAdmin()->get(route('customer-statement.items.print'))->assertOk();
    }
}
