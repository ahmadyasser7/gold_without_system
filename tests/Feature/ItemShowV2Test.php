<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** عرض القطعة بواجهة V2: البيانات، سجل الحركات، المصدر، الأزرار حسب الحالة والصلاحية، اللوحات. */
class ItemShowV2Test extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions = [], bool $admin = true): Account
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'is-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        if (! $admin) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'items', 'actions' => $actions]);
        }

        return $account;
    }

    private function acc(string $code, string $name, string $type, string $normal, bool $group = false): AccountingAccount
    {
        return AccountingAccount::firstOrCreate(['code' => $code], ['name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normal, 'is_group' => $group, 'is_active' => true]);
    }

    private function item(): JewelryItem
    {
        $this->acc('2201', 'الموردون', 'liability', 'credit', true);
        $this->acc('2203', 'دائنون', 'liability', 'credit', true);
        $wh = Warehouse::create([
            'name' => 'مستودع العرض', 'code' => 'OW', 'type' => 'offer',
            'offer_holding_account_id' => $this->acc('12010001', 'سجل الأمانات', 'asset', 'debit')->id,
            'offer_liability_customer_account_id' => $this->acc('22080001', 'أمانات عملاء', 'liability', 'credit')->id,
            'offer_liability_supplier_account_id' => $this->acc('22080002', 'أمانات موردين', 'liability', 'credit')->id,
        ]);
        $cat = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]);
        $supplier = Supplier::create(['number' => 9001, 'name' => 'مورد العرض']);
        $v = OfferVoucher::create([
            'voucher_no' => OfferVoucher::nextNumber(), 'party_type' => 'supplier', 'supplier_id' => $supplier->id,
            'voucher_date' => now()->toDateString(), 'payment_timing' => 'deferred', 'subtotal' => 5200, 'status' => 'draft',
        ]);
        $v->lines()->create(['category_id' => $cat->id, 'line_type' => 'serialized', 'name' => 'خاتم الاختبار', 'warehouse_id' => $wh->id, 'karat' => '18', 'weight_g' => 4.25, 'cost' => 5200, 'additional_cost' => 0, 'sell_price' => 6000, 'condition' => 'used', 'extra_number' => 'EX-77']);
        app(\App\Services\PurchaseDocumentPostingService::class)->postOfferVoucher($v->refresh());

        return JewelryItem::findOrFail($v->refresh()->lines()->first()->jewelry_item_id);
    }

    private function v2(Account $u)
    {
        return $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_show_renders_item_data_movements_source_and_actions(): void
    {
        $item = $this->item();
        $u = $this->user();
        $voucher = $item->offerVoucherLine->offerVoucher;

        $this->v2($u)->get(route('items.show', $item))->assertOk()
            ->assertSee($item->item_code)->assertSee('خاتم الاختبار')->assertSee('EX-77')->assertSee('مستعمل')
            ->assertSee($voucher->voucher_no)->assertSee('5,200.00')
            ->assertSee('id="bEdit"', false)->assertSee('id="t-images"', false)->assertSee('id="grid"', false);
    }

    public function test_sold_hides_edit_and_images_and_missing_shows_restore(): void
    {
        $item = $this->item();
        $u = $this->user();

        $item->update(['status' => 'missing']);
        $this->v2($u)->get(route('items.show', $item))->assertOk()->assertSee('id="bRestore"', false)->assertSee('id="bEdit"', false);

        $item->update(['status' => 'sold']);
        $this->v2($u)->get(route('items.show', $item))->assertOk()
            ->assertDontSee('id="bEdit"', false)->assertDontSee('id="bRestore"', false)->assertDontSee('id="imgAdd"', false)->assertSee('قطعة مباعة');
    }

    public function test_store_toggle_only_for_in_stock_and_permissions_limit_buttons(): void
    {
        $item = $this->item();
        $this->v2($this->user())->get(route('items.show', $item))->assertOk()->assertSee('id="bStore"', false);

        $viewer = $this->user(['view'], false);
        $this->v2($viewer)->get(route('items.show', $item))->assertOk()
            ->assertDontSee('id="bEdit"', false)->assertDontSee('id="bStore"', false)->assertDontSee('id="imgAdd"', false);
    }

    public function test_prev_next_links_between_items(): void
    {
        $item = $this->item();
        $u = $this->user();
        $other = $item->replicate(['item_code']);
        $other->item_code = 'GR-OTHER';
        $other->save();

        $res = $this->v2($u)->get(route('items.show', $item))->assertOk();
        $this->assertSame($other->id, $res->viewData('prevItemId'));
        $this->assertNull($res->viewData('nextItemId'));
    }

    public function test_edit_page_renders_prefilled_and_update_redirects_to_show(): void
    {
        $item = $this->item();
        $u = $this->user();
        $cat2 = ProductCategory::create(['name' => 'أساور', 'code_prefix' => 'BR', 'is_active' => true]);

        $this->v2($u)->get(route('items.edit', $item))->assertOk()
            ->assertSee('تعديل قطعة')->assertSee('خاتم الاختبار')->assertSee('EX-77')->assertSee('id="bSave"', false)->assertSee('name="_after"', false);

        $this->v2($u)->put(route('items.update', $item), [
            '_after' => 'show', 'category_id' => $cat2->id, 'name' => 'اسم جديد', 'warehouse_id' => $item->warehouse_id,
            'condition' => 'new', 'cost' => $item->cost, 'sell_price' => 7777.5, 'karat' => '21', 'weight_g' => '5.5',
            'is_featured' => 1, 'description' => 'وصف جديد',
        ])->assertRedirect(route('items.show', $item));

        $item->refresh();
        $this->assertSame('اسم جديد', $item->name);
        $this->assertSame($cat2->id, $item->category_id);
        $this->assertEquals(7777.5, (float) $item->sell_price);
        $this->assertTrue((bool) $item->is_featured);
        $this->assertFalse((bool) $item->show_in_store);
        $this->v2($u)->get(route('items.show', $item))->assertOk()->assertSee('اسم جديد');
    }

    public function test_update_validation_and_sold_guard(): void
    {
        $item = $this->item();
        $u = $this->user();
        $this->v2($u)->put(route('items.update', $item), ['_after' => 'show', 'category_id' => $item->category_id, 'warehouse_id' => $item->warehouse_id, 'condition' => 'new'])
            ->assertSessionHasErrors(['cost', 'sell_price']);

        $item->update(['status' => 'sold']);
        $this->v2($u)->get(route('items.edit', $item))->assertRedirect(route('items.show', $item));
        $this->v2($u)->put(route('items.update', $item), ['category_id' => $item->category_id, 'warehouse_id' => $item->warehouse_id, 'condition' => 'new', 'cost' => 1, 'sell_price' => 1])
            ->assertRedirect(route('items.show', $item));
        $this->assertNotEquals(1.0, (float) $item->fresh()->sell_price);
    }
}
