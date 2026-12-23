<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\JewelryItemImage;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** تعديل القطعة: تثبيت صورة رئيسية واحدة والبقية فرعية (الرئيسية = أول صورة بالترتيب، كما تعتمدها القوائم والمستندات). */
class ItemMainImageTest extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = Account::create(['name' => 'مدير', 'email' => 'imi-'.str()->uuid().'@example.test', 'password' => 'password']);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
    }

    private function item(string $code = 'ITM-000001'): JewelryItem
    {
        $warehouse = Warehouse::first() ?? Warehouse::create(['name' => 'المخزن', 'code' => '01', 'type' => 'inventory']);
        $category = ProductCategory::first() ?? ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);

        return JewelryItem::create([
            'category_id' => $category->id,
            'item_code' => $code, 'warehouse_id' => $warehouse->id, 'weight_g' => 5, 'cost' => 100, 'sell_price' => 150, 'status' => 'in_stock',
        ]);
    }

    private function image(JewelryItem $item, string $name, int $order): JewelryItemImage
    {
        Storage::disk('public')->put("items/$name.jpg", 'x');

        return $item->images()->create(['path' => "items/$name.jpg", 'sort_order' => $order]);
    }

    private function save(JewelryItem $item, array $extra = [])
    {
        return $this->actingAs($this->admin)->put(route('items.update', $item), array_merge([
            'category_id' => $item->category_id,
            'warehouse_id' => $item->warehouse_id,
            'cost' => 100,
            'sell_price' => 150,
            'condition' => 'new',
        ], $extra));
    }

    /** @return list<int> ids بترتيب القطعة الحالي (نفس ترتيب `images()` المعتمد بالتطبيق) */
    private function order(JewelryItem $item): array
    {
        return $item->fresh()->images()->get()->pluck('id')->all();
    }

    public function test_picking_a_main_image_moves_it_first_and_keeps_the_others_in_order(): void
    {
        $item = $this->item();
        $a = $this->image($item, 'a', 1);
        $b = $this->image($item, 'b', 2);
        $c = $this->image($item, 'c', 3);

        $this->save($item, ['main_image_id' => $c->id])->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->assertSame([$c->id, $a->id, $b->id], $this->order($item));
        $this->assertSame([1, 2, 3], $item->images()->pluck('sort_order')->all());
        // هذا ما تقرؤه القوائم والمستندات: images->first()
        $this->assertSame($c->id, $item->fresh()->images->first()->id);
    }

    public function test_picking_the_image_that_is_already_main_changes_nothing(): void
    {
        $item = $this->item();
        $a = $this->image($item, 'a', 1);
        $b = $this->image($item, 'b', 2);

        $this->save($item, ['main_image_id' => $a->id])->assertSessionHas('status');

        $this->assertSame([$a->id, $b->id], $this->order($item));
        $this->assertSame([1, 2], $item->images()->pluck('sort_order')->all());
    }

    public function test_saving_without_a_choice_keeps_the_order(): void
    {
        $item = $this->item();
        $a = $this->image($item, 'a', 1);
        $b = $this->image($item, 'b', 2);

        $this->save($item)->assertSessionHas('status');

        $this->assertSame([$a->id, $b->id], $this->order($item));
    }

    public function test_an_image_of_another_item_is_ignored(): void
    {
        $item = $this->item('ITM-000001');
        $other = $this->item('ITM-000002');
        $a = $this->image($item, 'a', 1);
        $b = $this->image($item, 'b', 2);
        $foreign = $this->image($other, 'f', 5);

        $this->save($item, ['main_image_id' => $foreign->id])->assertSessionHas('status');

        $this->assertSame([$a->id, $b->id], $this->order($item));
        $this->assertSame(5, $foreign->fresh()->sort_order);
    }

    public function test_a_single_image_is_left_untouched(): void
    {
        $item = $this->item();
        $only = $this->image($item, 'only', 7);

        $this->save($item, ['main_image_id' => $only->id])->assertSessionHas('status');

        $this->assertSame(7, $only->fresh()->sort_order);
    }

    public function test_legacy_images_with_equal_sort_order_are_renumbered_deterministically(): void
    {
        $item = $this->item();
        $a = $this->image($item, 'a', 0);
        $b = $this->image($item, 'b', 0);
        $c = $this->image($item, 'c', 0);

        $this->save($item, ['main_image_id' => $b->id])->assertSessionHas('status');

        $this->assertSame([$b->id, $a->id, $c->id], $this->order($item));
        $this->assertSame([1, 2, 3], $item->images()->pluck('sort_order')->all());
    }

    public function test_new_uploads_are_appended_after_the_chosen_main_image(): void
    {
        $item = $this->item();
        $a = $this->image($item, 'a', 1);
        $b = $this->image($item, 'b', 2);

        $this->save($item, [
            'main_image_id' => $b->id,
            'images' => [UploadedFile::fake()->image('n1.jpg', 100, 100), UploadedFile::fake()->image('n2.jpg', 100, 100)],
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $order = $this->order($item);
        $this->assertCount(4, $order);
        $this->assertSame([$b->id, $a->id], array_slice($order, 0, 2));
        $this->assertSame([1, 2, 3, 4], $item->images()->pluck('sort_order')->all());
    }

    public function test_a_non_numeric_choice_is_rejected_without_changes(): void
    {
        $item = $this->item();
        $a = $this->image($item, 'a', 1);
        $b = $this->image($item, 'b', 2);

        $this->save($item, ['main_image_id' => 'abc'])->assertSessionHasErrors('main_image_id');

        $this->assertSame([$a->id, $b->id], $this->order($item));
    }

    public function test_removing_the_main_image_makes_the_next_one_main(): void
    {
        $item = $this->item();
        $a = $this->image($item, 'a', 1);
        $b = $this->image($item, 'b', 2);
        $c = $this->image($item, 'c', 3);

        $this->actingAs($this->admin)->delete(route('items.remove-image', [$item, $a]))->assertSessionHas('status');

        $this->assertSame([$b->id, $c->id], $this->order($item));
        $this->assertSame($b->id, $item->fresh()->images->first()->id);
    }

    public function test_the_edit_page_marks_the_main_image_and_offers_a_star_only_with_several_images(): void
    {
        $item = $this->item();
        $a = $this->image($item, 'a', 1);
        $b = $this->image($item, 'b', 2);
        $c = $this->image($item, 'c', 3);

        $html = $this->actingAs($this->admin)->get(route('items.edit', $item))->assertOk()->getContent();

        $this->assertStringContainsString('name="main_image_id" value="'.$a->id.'"', $html);
        $this->assertSame(3, substr_count($html, 'data-set-main-image="'));
        $this->assertSame(3, substr_count($html, 'data-main-chip class="'));
        // شارة «رئيسية» ظاهرة لواحدة فقط (البقية invisible)، والنجمة مخفية عن الرئيسية وحدها
        $this->assertSame(2, preg_match_all('/data-main-chip class="[^"]*\binvisible\b/', $html));
        $this->assertSame(1, preg_match_all('/data-set-main-image="'.$a->id.'"[^>]*class="[^"]*\binvisible\b/', $html));
        $this->assertSame(0, preg_match_all('/data-set-main-image="'.$b->id.'"[^>]*class="[^"]*\binvisible\b/', $html));
        $this->assertSame(0, preg_match_all('/data-set-main-image="'.$c->id.'"[^>]*class="[^"]*\binvisible\b/', $html));
    }

    public function test_the_edit_page_shows_no_main_controls_for_zero_or_one_image(): void
    {
        $none = $this->item('ITM-000001');
        $one = $this->item('ITM-000002');
        $this->image($one, 'solo', 1);

        foreach ([$none, $one] as $item) {
            $html = $this->actingAs($this->admin)->get(route('items.edit', $item))->assertOk()->getContent();
            // (أسماء السمات تظهر بنص سكربت التثبيت كمحددات؛ لذلك نفحص العناصر نفسها لا الاسم المجرد)
            $this->assertStringNotContainsString('name="main_image_id"', $html);
            $this->assertStringNotContainsString('data-set-main-image="', $html);
            $this->assertStringNotContainsString('data-main-chip class="', $html);
        }
    }

    public function test_the_edit_page_reflects_a_changed_main_after_saving(): void
    {
        $item = $this->item();
        $a = $this->image($item, 'a', 1);
        $b = $this->image($item, 'b', 2);

        $this->save($item, ['main_image_id' => $b->id]);
        $html = $this->actingAs($this->admin)->get(route('items.edit', $item))->assertOk()->getContent();

        $this->assertStringContainsString('name="main_image_id" value="'.$b->id.'"', $html);
    }
}
