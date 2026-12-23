<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\CustomerReservation;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** صفحة إنشاء فاتورة البيع V2: حفظ وترحيل لكل المساحات، قوائم F4/F2 بلا نص، وبيانات الحجز دون إعادة تحميل. */
class SalesInvoiceCreateV2EndpointsTest extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Account::create(['name' => 'مدير', 'email' => 'v2-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($this->admin)->post(route('workspaces.store'), ['name' => 'فرع قطع', 'sub_kind' => 'pieces', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع قطع')->firstOrFail());
    }

    private function cash(): CashAccount
    {
        return CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true, 'ledger_account_id' => AccountingAccount::where('code', 'like', '1207%')->where('is_group', false)->value('id')]);
    }

    public function test_post_after_save_is_honoured_in_a_regular_workspace(): void
    {
        $item = $this->item('POST-1');
        $response = $this->actingAs($this->admin)
            ->post(route('sales-invoices.store'), $this->payload($item->id) + ['post_after_save' => '1', 'payment_method' => 'cash', 'cash_account_id' => $this->cash()->id]);

        $invoice = SalesInvoice::latest('id')->firstOrFail();
        $response->assertRedirect(route('sales-invoices.show', $invoice));
        $this->assertSame('posted', $invoice->status, json_encode(session('warning'), JSON_UNESCAPED_UNICODE));
        $this->assertSame('sold', $item->fresh()->status);
    }

    public function test_without_post_after_save_the_invoice_stays_draft(): void
    {
        $item = $this->item('DRAFT-1');
        $this->actingAs($this->admin)
            ->post(route('sales-invoices.store'), $this->payload($item->id))
            ->assertRedirect();

        $this->assertSame('draft', SalesInvoice::latest('id')->firstOrFail()->status);
    }

    public function test_items_search_list_mode_returns_items_without_a_term_and_empty_otherwise(): void
    {
        $this->item('LIST-A');
        $this->item('LIST-B');
        
        $this->actingAs($this->admin)->getJson(route('items.search'))->assertOk()->assertExactJson([]);
        $this->actingAs($this->admin)->getJson(route('items.search', ['list' => 1, 'status' => 'in_stock']))
            ->assertOk()->assertJsonCount(2)->assertJsonPath('0.item_code', 'LIST-A');
    }

    public function test_reservation_data_returns_customer_item_price_and_deposit(): void
    {
        $item = $this->item('RSV-ITEM');
        $customer = Customer::create(['name' => 'عميل حجز', 'phone' => '0500000000']);
        $reservation = CustomerReservation::create([
            'reservation_no' => 'RSV-T1', 'customer_id' => $customer->id, 'jewelry_item_id' => $item->id,
            'cash_account_id' => $this->cash()->id, 'status' => 'active', 'agreed_price' => 140, 'deposit_amount' => 40, 'deposit_applied' => 0,
            'deposit_refunded' => 0, 'refundable' => true, 'expires_at' => now()->addDays(3),
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('sales-invoices.reservation-data', $reservation))
            ->assertOk()
            ->assertJsonPath('reservation_no', 'RSV-T1')
            ->assertJsonPath('customer.id', $customer->id)
            ->assertJsonPath('agreed_price', 140)
            ->assertJsonPath('deposit_applied', 40)
            ->assertJsonPath('item.item_code', 'RSV-ITEM')
            ->assertJsonPath('item.unit_price', 140);

        $reservation->update(['status' => 'cancelled']);
        $this->actingAs($this->admin)
            ->getJson(route('sales-invoices.reservation-data', $reservation))->assertStatus(422);
    }

    public function test_v2_create_page_renders_with_real_field_names_and_inline_js_is_valid(): void
    {
        config(['ui.v2_all' => true]);
        $this->item('PG-1');
        $this->cash();
        \App\Models\Setting::current()->update(['cash_transaction_threshold' => 100]);
        ProductCategory::create(['name' => 'ذهب عيار 21', 'code_prefix' => 'W21', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
        $html = $this->actingAs($this->admin)->get(route('sales-invoices.create'))
            ->assertOk()->assertSee('gk-root', false)->assertSee('name="tax_mode"', false)->assertSee('name="notes"', false)->getContent();
        $this->assertStringNotContainsString('name="warehouse', $html);
        preg_match_all('#<script>(.*?)</script>#s', $html, $m);
        $js = collect($m[1])->first(fn ($x) => str_contains($x, 'var CFG ='));
        $this->assertNotNull($js);
        file_put_contents(sys_get_temp_dir().'/v2-create-inline.js', $js);
        file_put_contents(sys_get_temp_dir().'/v2-create-page.html', $html);
    }

    public function test_v2_create_page_prefills_reservation_link(): void
    {
        config(['ui.v2_all' => true]);
        $item = $this->item('PG-2');
        $customer = Customer::create(['name' => 'عميل حجز', 'phone' => '0500000000']);
        $r = CustomerReservation::create(['reservation_no' => 'RSV-T1', 'customer_id' => $customer->id, 'jewelry_item_id' => $item->id, 'agreed_price' => 140, 'deposit_amount' => 40, 'cash_account_id' => $this->cash()->id, 'payment_method' => 'cash', 'status' => 'active', 'expires_at' => now()->addDays(3)]);
        $this->actingAs($this->admin)->get(route('sales-invoices.create', ['customer_reservation' => $r->id]))
            ->assertOk()->assertSee('RSV-T1', false);
    }
    public function test_v2_create_page_renders_in_weight_and_no_stock_workspaces(): void
    {
        config(['ui.v2_all' => true]);
        foreach (['weight_no_stock' => '"noStock":true', 'weight' => '"weightWs":true'] as $kind => $needle) {
            $this->actingAs($this->admin)->post(route('workspaces.store'), ['name' => 'ws-'.$kind, 'sub_kind' => $kind, 'chart_setup' => 'default'])->assertSessionHasNoErrors();
            CurrentWorkspace::set(Workspace::where('name', 'ws-'.$kind)->firstOrFail());
            $this->actingAs($this->admin)->get(route('sales-invoices.create'))->assertOk()->assertSee('gk-root', false)->assertSee($needle, false);
        }
    }
    public function test_entry_preview_returns_balanced_lines_and_leaves_no_trace(): void
    {
        $item = $this->item('PRV-1');
        $before = [SalesInvoice::count(), \App\Models\AccountingJournalEntry::count()];
        $noInv = SalesInvoice::nextNumber();
        $noJe = \App\Models\AccountingJournalEntry::nextNumber();
        $res = $this->actingAs($this->admin)->postJson(route('sales-invoices.entry-preview'), $this->payload($item->id) + ['payment_method' => 'cash', 'cash_account_id' => $this->cash()->id])->assertOk();
        $this->assertGreaterThan(1, count($res->json('lines')));
        $this->assertEquals($res->json('total_debit'), $res->json('total_credit'));
        $this->assertSame($before, [SalesInvoice::count(), \App\Models\AccountingJournalEntry::count()]);
        $this->assertSame('in_stock', $item->fresh()->status);
        // أرقام المستندات تُشتق من MAX(رقم) لا من عدّاد: المعاينة لا تستهلك رقمًا ولا تترك فجوة.
        $this->assertSame($noInv, SalesInvoice::nextNumber());
        $this->assertSame($noJe, \App\Models\AccountingJournalEntry::nextNumber());
        $this->assertSame(0, \App\Models\ActivityLog::where('subject_type', SalesInvoice::class)->count());
    }

    public function test_entry_preview_reports_validation_errors_without_saving(): void
    {
        $this->item('PRV-2');
        $this->actingAs($this->admin)->postJson(route('sales-invoices.entry-preview'), ['customer_type' => 'walk_in', 'tax_mode' => 'exclusive'])->assertStatus(422);
        $this->assertSame(0, SalesInvoice::count());
    }

    public function test_save_and_print_redirects_to_print_page(): void
    {
        $item = $this->item('PRT-1');
        $this->actingAs($this->admin)->post(route('sales-invoices.store'), $this->payload($item->id) + ['print_after_save' => '1'])
            ->assertRedirect(route('sales-invoices.print', SalesInvoice::latest('id')->firstOrFail()));
    }

    public function test_item_and_gold_movement_endpoints_are_read_only_json(): void
    {
        $item = $this->item('MOV-1');
        \App\Models\ItemMovement::create(['jewelry_item_id' => $item->id, 'movement_type' => 'purchase_in', 'ref_no' => 'P-1', 'party_name' => 'مورد', 'amount' => 100, 'moved_at' => now()]);
        $r = $this->actingAs($this->admin)->getJson(route('items.movements', $item))->assertOk();
        $this->assertSame('P-1', $r->json('movements.0.ref_no'));
        $this->actingAs($this->admin)->getJson(route('gold-balances.movements', ['category' => $item->category_id, 'warehouse' => $item->warehouse_id]))->assertOk()->assertJsonStructure(['movements']);
    }
    private function item(string $code): JewelryItem
    {
        $category = ProductCategory::first() ?? ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);
        $mk = fn (string $c, string $n, string $ty, string $nb) => AccountingAccount::firstOrCreate(['code' => $c], ['name_ar' => $n, 'account_type' => $ty, 'normal_balance' => $nb, 'is_group' => false, 'is_active' => true]);
        $inv = $mk('13019992', 'مخزون', 'asset', 'debit'); $rev = $mk('41019992', 'إيرادات', 'revenue', 'credit'); $cos = $mk('51019992', 'تكلفة مبيعات', 'cost_of_sales', 'debit');
        $warehouse = Warehouse::first() ?? Warehouse::create(['name' => 'المخزن الرئيسي', 'code' => '01', 'type' => 'inventory', 'inventory_account_id' => $inv->id, 'revenue_account_id' => $rev->id, 'cost_of_sales_account_id' => $cos->id]);

        return JewelryItem::create([
            'item_code' => $code, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة اختبار', 'cost' => 100, 'sell_price' => 150, 'status' => 'in_stock', 'condition' => 'new',
        ]);
    }

    private function payload(int $itemId): array
    {
        return [
            'customer_type' => 'walk_in', 'party_id' => null, 'walk_in_name' => 'عميل نقدي', 'walk_in_phone' => '0501234567',
            'tax_mode' => 'exclusive', 'payment_mode' => 'single',
            'lines' => [['jewelry_item_id' => $itemId, 'unit_price' => 150]],
        ];
    }
}
