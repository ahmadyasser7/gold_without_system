<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Services\PagePermissionService;
use App\Support\CurrentWorkspace;
use App\Support\ImageFileUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** تعديل القطعة: حذف صورة (بلا كسر الملفات المشتركة مع سطور السندات) وإضافة صورة. */
class ItemImageRemovalTest extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = Account::create(['name' => 'مدير', 'email' => 'iir-'.str()->uuid().'@example.test', 'password' => 'password']);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
    }

    private function item(string $code = 'ITM-000001', string $status = 'in_stock'): JewelryItem
    {
        $warehouse = Warehouse::first() ?? Warehouse::create(['name' => 'المخزن', 'code' => '01', 'type' => 'inventory']);
        $category = ProductCategory::first() ?? ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);

        return JewelryItem::create([
            'category_id' => $category->id,
            'item_code' => $code, 'warehouse_id' => $warehouse->id, 'weight_g' => 5, 'cost' => 100, 'sell_price' => 150, 'status' => $status,
        ]);
    }

    private function imageWithFile(JewelryItem $item, string $path, int $order = 1)
    {
        Storage::disk('public')->put($path, 'x');

        return $item->images()->create(['path' => $path, 'sort_order' => $order]);
    }

    public function test_removing_an_image_deletes_the_row_and_its_unshared_file(): void
    {
        $item = $this->item();
        $a = $this->imageWithFile($item, 'items/a.jpg', 1);
        $b = $this->imageWithFile($item, 'items/b.jpg', 2);

        $this->actingAs($this->admin)->from(route('items.edit', $item))->delete(route('items.remove-image', [$item, $a]))
            ->assertRedirect(route('items.edit', $item))
            ->assertSessionHas('status', 'تم حذف الصورة.');

        $this->assertDatabaseMissing('jewelry_item_images', ['id' => $a->id]);
        $this->assertDatabaseHas('jewelry_item_images', ['id' => $b->id]);
        Storage::disk('public')->assertMissing('items/a.jpg');
        Storage::disk('public')->assertExists('items/b.jpg');
    }

    public function test_the_last_image_can_be_removed_too(): void
    {
        $item = $this->item();
        $only = $this->imageWithFile($item, 'items/only.jpg');

        $this->actingAs($this->admin)->delete(route('items.remove-image', [$item, $only]))->assertSessionHas('status');

        $this->assertSame(0, $item->images()->count());
        Storage::disk('public')->assertMissing('items/only.jpg');
    }

    private function lineImage(string $type, string $path, int $lineId = 1): void
    {
        DB::table('line_images')->insert(['workspace_id' => CurrentWorkspace::id(), 'lineable_type' => 'App\\Models\\'.$type, 'lineable_id' => $lineId, 'path' => $path, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_removing_an_image_deletes_it_from_every_place_that_uses_it_and_then_the_file(): void
    {
        $first = $this->item('ITM-000001');
        $copy = $this->item('ITM-000002');
        $img = $this->imageWithFile($first, 'items/shared.jpg');
        $copy->images()->create(['path' => 'items/shared.jpg', 'sort_order' => 1]);   // قطعة منسوخة (مثل عودة قطعة من معرض)
        $this->lineImage('PurchaseInvoiceLine', 'items/shared.jpg');
        $this->lineImage('OfferVoucherLine', 'items/shared.jpg');
        $this->lineImage('ExhibitionProduct', 'items/shared.jpg');
        // صور أخرى لا علاقة لها تبقى كما هي
        $keep = $this->imageWithFile($first, 'items/other.jpg', 2);
        $this->lineImage('ExhibitionProduct', 'items/other.jpg', 2);

        $this->actingAs($this->admin)->delete(route('items.remove-image', [$first, $img]))
            ->assertSessionHas('status', 'تم حذف الصورة من القطعة ومن 4 مكان آخر كان يستخدمها.');

        $this->assertSame(0, DB::table('jewelry_item_images')->where('path', 'items/shared.jpg')->count());
        $this->assertSame(0, DB::table('line_images')->where('path', 'items/shared.jpg')->count());
        Storage::disk('public')->assertMissing('items/shared.jpg');
        // الصورة الأخرى وسطرها وملفها سليمة
        $this->assertDatabaseHas('jewelry_item_images', ['id' => $keep->id]);
        $this->assertSame(1, DB::table('line_images')->where('path', 'items/other.jpg')->count());
        Storage::disk('public')->assertExists('items/other.jpg');
    }

    public function test_an_unshared_image_gets_the_plain_message(): void
    {
        $item = $this->item();
        $img = $this->imageWithFile($item, 'items/alone.jpg');

        $this->actingAs($this->admin)->delete(route('items.remove-image', [$item, $img]))->assertSessionHas('status', 'تم حذف الصورة.');
    }

    public function test_removal_also_works_across_workspaces_for_copies_in_other_workspaces(): void
    {
        $item = $this->item();
        $img = $this->imageWithFile($item, 'items/cross.jpg');
        // نسخة بمساحة عمل أخرى (قطعة معرض/فرع): الحذف يشملها لأنه مبني على المسار لا على مساحة العمل الحالية.
        DB::table('line_images')->insert(['workspace_id' => CurrentWorkspace::id() + 999, 'lineable_type' => 'App\\Models\\ExhibitionProduct', 'lineable_id' => 5, 'path' => 'items/cross.jpg', 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->admin)->delete(route('items.remove-image', [$item, $img]))->assertSessionHas('status');

        $this->assertSame(0, DB::table('line_images')->where('path', 'items/cross.jpg')->count());
        Storage::disk('public')->assertMissing('items/cross.jpg');
    }

    public function test_the_file_is_kept_when_an_ai_generation_record_still_references_it(): void
    {
        $item = $this->item();
        $img = $this->imageWithFile($item, 'items/ai.jpg');
        \App\Models\AiImageGeneration::create(['jewelry_item_id' => $item->id, 'status' => 'completed', 'generated_image_path' => 'items/ai.jpg']);

        $this->actingAs($this->admin)->delete(route('items.remove-image', [$item, $img]))->assertSessionHas('status');

        // الصورة اختفت من القطعة، وسجل التوليد يحتفظ بملفه
        $this->assertSame(0, $item->images()->count());
        Storage::disk('public')->assertExists('items/ai.jpg');
    }

    public function test_an_image_of_another_item_cannot_be_removed_through_this_one(): void
    {
        $mine = $this->item('ITM-000001');
        $other = $this->item('ITM-000002');
        $foreign = $this->imageWithFile($other, 'items/foreign.jpg');

        $this->actingAs($this->admin)->delete(route('items.remove-image', [$mine, $foreign]))->assertNotFound();

        $this->assertDatabaseHas('jewelry_item_images', ['id' => $foreign->id]);
        Storage::disk('public')->assertExists('items/foreign.jpg');
    }

    public function test_a_sold_item_keeps_its_images(): void
    {
        $item = $this->item('ITM-000001', 'sold');
        $img = $this->imageWithFile($item, 'items/sold.jpg');

        $this->actingAs($this->admin)->delete(route('items.remove-image', [$item, $img]))->assertSessionHas('error');

        $this->assertDatabaseHas('jewelry_item_images', ['id' => $img->id]);
        Storage::disk('public')->assertExists('items/sold.jpg');
    }

    public function test_the_permission_is_edit_not_delete(): void
    {
        $this->assertSame(['page_key' => 'items', 'action' => 'edit'], app(PagePermissionService::class)->resolve('items.remove-image'));
    }

    public function test_a_view_only_employee_cannot_remove_an_image_but_an_edit_employee_can(): void
    {
        $item = $this->item();
        $img = $this->imageWithFile($item, 'items/p.jpg');

        $this->actingAsEmployee(['items' => ['view']])->delete(route('items.remove-image', [$item, $img]))->assertForbidden();
        $this->assertDatabaseHas('jewelry_item_images', ['id' => $img->id]);

        $this->actingAsEmployee(['items' => ['view', 'edit']])->delete(route('items.remove-image', [$item, $img]))->assertSessionHas('status');
        $this->assertDatabaseMissing('jewelry_item_images', ['id' => $img->id]);
    }

    public function test_the_edit_page_has_a_delete_form_and_button_per_image_plus_an_add_tile(): void
    {
        $item = $this->item();
        $a = $this->imageWithFile($item, 'items/a.jpg', 1);
        $b = $this->imageWithFile($item, 'items/b.jpg', 2);

        $html = $this->actingAs($this->admin)->get(route('items.edit', $item))->assertOk()->getContent();

        foreach ([$a, $b] as $img) {
            $this->assertStringContainsString('id="item-image-delete-'.$img->id.'"', $html);
            $this->assertStringContainsString('form="item-image-delete-'.$img->id.'"', $html);
            $this->assertStringContainsString(route('items.remove-image', [$item, $img]), $html);
        }
        $this->assertSame(2, substr_count($html, 'data-remove-item-image'));
        $this->assertStringContainsString('data-item-image-input', $html);
        $this->assertStringContainsString('name="images[]"', $html);
        // التأكيد قبل الحذف عبر مودال النظام لا confirm() المتصفح
        $this->assertStringContainsString('data-confirm-tone="danger"', $html);
    }

    public function test_the_delete_confirmation_warns_about_other_places_and_counts_them(): void
    {
        $item = $this->item();
        $shared = $this->imageWithFile($item, 'items/s.jpg', 1);
        $alone = $this->imageWithFile($item, 'items/z.jpg', 2);
        $copy = $this->item('ITM-000002');
        $copy->images()->create(['path' => 'items/s.jpg', 'sort_order' => 1]);
        $this->lineImage('ExhibitionProduct', 'items/s.jpg');
        $this->lineImage('ExhibitionProduct', 'items/s.jpg', 2);
        $this->lineImage('PurchaseInvoiceLine', 'items/s.jpg');

        $html = $this->actingAs($this->admin)->get(route('items.edit', $item))->assertOk()->getContent();

        // كل نماذج الحذف تحمل التحذير العام (المعارض/أسطر الفواتير/القطع المنسوخة)
        $this->assertSame(2, substr_count($html, 'ستُحذف أيضًا من كل مكان يستخدمها'));
        // والمشتركة فقط تذكر الأماكن بأعدادها
        $this->assertSame(1, substr_count($html, 'مستخدمة الآن في:'));
        $this->assertStringContainsString('قطع أخرى: 1، منتجات معارض: 2، أسطر فواتير شراء: 1', $html);

        $this->assertSame(
            ['items' => 1, 'lines' => ['ExhibitionProduct' => 2, 'PurchaseInvoiceLine' => 1]],
            ImageFileUsage::otherUsages([$shared])[$shared->id]
        );
        $this->assertSame(['items' => 0, 'lines' => []], ImageFileUsage::otherUsages([$alone])[$alone->id]);
        $this->assertSame('', ImageFileUsage::describe(['items' => 0, 'lines' => []]));
    }

    public function test_there_is_no_minimum_number_of_images(): void
    {
        $item = $this->item();
        $a = $this->imageWithFile($item, 'items/a.jpg', 1);
        $b = $this->imageWithFile($item, 'items/b.jpg', 2);

        $this->actingAs($this->admin)->delete(route('items.remove-image', [$item, $a]))->assertSessionHas('status');
        $this->actingAs($this->admin)->delete(route('items.remove-image', [$item, $b]))->assertSessionHas('status');

        $this->assertSame(0, $item->images()->count());
    }

    public function test_the_edit_page_for_an_item_without_images_still_offers_adding(): void
    {
        $item = $this->item();

        $html = $this->actingAs($this->admin)->get(route('items.edit', $item))->assertOk()->getContent();

        $this->assertSame(0, substr_count($html, 'data-remove-item-image'));
        $this->assertStringContainsString('data-item-image-input', $html);
    }

    public function test_saving_the_edit_form_with_new_files_appends_them_after_existing_images(): void
    {
        $item = $this->item();
        $this->imageWithFile($item, 'items/old.jpg', 3);

        $payload = [
            'category_id' => $item->category_id,
            'warehouse_id' => $item->warehouse_id,
            'cost' => 100,
            'sell_price' => 150,
            'condition' => 'new',
            'images' => [UploadedFile::fake()->image('n1.jpg', 200, 200), UploadedFile::fake()->image('n2.png', 200, 200)],
        ];

        $this->actingAs($this->admin)->put(route('items.update', $item), $payload)->assertSessionHasNoErrors()->assertSessionHas('status');

        $orders = $item->images()->pluck('sort_order')->all();
        $this->assertSame(3, count($orders));
        $this->assertSame([3, 4, 5], $orders);
    }

    public function test_adding_images_rejects_non_images(): void
    {
        $item = $this->item();

        $this->actingAs($this->admin)->post(route('items.add-images', $item), ['images' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]])
            ->assertSessionHasErrors('images.0');
        $this->assertSame(0, $item->images()->count());
    }

    public function test_every_image_table_with_a_path_column_is_registered_in_the_usage_guard(): void
    {
        $tables = collect(Schema::getTableListing())
            ->map(fn ($t) => str_contains($t, '.') ? substr($t, strrpos($t, '.') + 1) : $t)
            ->filter(fn ($t) => str_ends_with($t, '_images') && Schema::hasColumn($t, 'path'))
            ->values()->all();

        $this->assertNotEmpty($tables);
        foreach ($tables as $table) {
            $this->assertArrayHasKey($table, ImageFileUsage::PATH_COLUMNS, "جدول $table يحمل مسارات صور ولم يُسجَّل في ImageFileUsage::PATH_COLUMNS");
        }
        foreach (ImageFileUsage::PATH_COLUMNS as $table => $column) {
            $this->assertTrue(Schema::hasColumn($table, $column), "$table.$column غير موجود");
        }
        // الحذف المتسلسل يقتصر على جداول صور القطع/الأسطر، وصور سندات الشراء الخاصة (هوية) لا تُحذف أبدًا بمسار قطعة
        $this->assertSame(['jewelry_item_images', 'line_images'], ImageFileUsage::CASCADE_TABLES);
        $this->assertNotContains('purchase_voucher_images', ImageFileUsage::CASCADE_TABLES);
    }

    private function actingAsEmployee(array $grants): self
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'iir-emp-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => false]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        foreach ($grants as $pageKey => $actions) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => $pageKey, 'actions' => $actions]);
        }

        return $this->actingAs($account);
    }
}
