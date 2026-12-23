<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\LineImage;
use App\Models\ProductCategory;
use App\Models\ProductVariantDefinition;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseVoucher;
use App\Models\CashAccount;
use App\Models\ReceiptVoucher;
use App\Models\Warehouse;
use App\Services\CashDocumentPostingService;
use App\Support\CurrentEmployee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PurchaseVoucherTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\UsesNationality;

    private ProductCategory $category;

    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->category = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'R', 'is_active' => true]);
        $this->warehouse = Warehouse::create(['name' => 'المخزن الرئيسي', 'code' => '01', 'type' => 'inventory']);
    }

    public function test_cash_voucher_is_saved_with_items_images_and_blurred_id_copy(): void
    {
        $response = $this->actingAsEmployee()->post(route('purchase-vouchers.store'), $this->cashPayload(['after_save' => 'preview']));

        $voucher = PurchaseVoucher::firstOrFail();
        $response->assertRedirect(route('purchase-vouchers.show', $voucher));

        $this->assertSame('cash', $voucher->customer_type);
        $this->assertSame('محمد النقدي', $voucher->partyName());
        $this->assertNull($voucher->customer_id);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{48}$/', $voucher->share_token);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $voucher->share_pin);
        $this->assertCount(2, $voucher->items);
        $this->assertCount(3, $voucher->images()->where('kind', 'item')->get());

        $idImage = $voucher->idImages()->firstOrFail();
        $this->assertNotNull($idImage->blurred_path);
        Storage::disk('local')->assertExists([$idImage->path, $idImage->blurred_path]);
        $this->assertNotSame(Storage::disk('local')->get($idImage->path), Storage::disk('local')->get($idImage->blurred_path));
        // الصور خاصة — لا شيء على القرص العام
        $this->assertStringStartsWith('purchase-vouchers/'.$voucher->id.'/', $idImage->path);
    }

    public function test_registered_voucher_requires_customer_and_every_item_needs_an_image(): void
    {
        $payload = $this->cashPayload(['customer_type' => 'registered', 'customer_id' => null]);
        $payload['lines'][1]['images'] = [];
        unset($payload['id_images']);

        $this->actingAsEmployee()
            ->from(route('purchase-vouchers.create'))
            ->post(route('purchase-vouchers.store'), $payload)
            ->assertRedirect(route('purchase-vouchers.create'))
            ->assertSessionHasErrors(['customer_id', 'lines.1.images', 'id_images']);

        $this->assertDatabaseCount('purchase_vouchers', 0);
    }

    public function test_phone_and_id_number_are_required(): void
    {
        $this->actingAsEmployee()
            ->post(route('purchase-vouchers.store'), $this->cashPayload(['customer_phone' => '', 'customer_id_number' => '']))
            ->assertSessionHasErrors(['customer_phone', 'customer_id_number']);

        // العميل المسجل: الجوال من بطاقته — بدون جوال يُرفض برسالة واضحة
        $noPhone = Customer::create(['name' => 'عميل بلا جوال']);
        $this->actingAsEmployee()
            ->post(route('purchase-vouchers.store'), $this->cashPayload(['customer_type' => 'registered', 'customer_id' => $noPhone->id, 'customer_phone' => '']))
            ->assertSessionHasErrors('customer_id');

        $withPhone = Customer::create(['name' => 'عميل بجوال', 'phone' => '0551112222']);
        $this->actingAsEmployee()
            ->post(route('purchase-vouchers.store'), $this->cashPayload(['customer_type' => 'registered', 'customer_id' => $withPhone->id, 'customer_phone' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, PurchaseVoucher::count());
    }

    public function test_registered_customer_from_another_workspace_is_rejected(): void
    {
        // workspace_id وهمي بدل إنشاء Workspace — اتصال central بالاختبارات يشير لقاعدة central.sqlite الحقيقية
        $foreign = Customer::withoutGlobalScopes()->forceCreate(['workspace_id' => CurrentWorkspace::id() + 1000, 'name' => 'عميل شركة أخرى', 'number' => 999]);

        $this->actingAsEmployee()
            ->post(route('purchase-vouchers.store'), $this->cashPayload(['customer_type' => 'registered', 'customer_id' => $foreign->id]))
            ->assertSessionHasErrors('customer_id');
    }

    public function test_shared_link_hides_everything_until_correct_pin(): void
    {
        $voucher = $this->createVoucher();
        $idImage = $voucher->idImages()->firstOrFail();
        $token = $voucher->share_token;
        $this->withMiddleware();

        // قبل الرمز: بوابة إدخال فقط — ولا بيان من السند، ولا صورة
        $this->get(route('shared.purchase-vouchers.show', $token))
            ->assertOk()
            ->assertDontSee($voucher->voucher_no)
            ->assertDontSee($voucher->customer_id_number)
            ->assertDontSee('بيانات العميل', false)
            ->assertSee('هذا المستند محمي برمز', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get(route('shared.purchase-vouchers.image', [$token, $idImage->id]))->assertNotFound();

        $this->post(route('shared.purchase-vouchers.unlock', $token), ['pin' => $this->wrongPin($voucher)])
            ->assertRedirect(route('shared.purchase-vouchers.show', $token))
            ->assertSessionHas('pin_error');

        $this->post(route('shared.purchase-vouchers.unlock', $token), ['pin' => $voucher->share_pin])
            ->assertSessionHas('shared_purchase_vouchers_unlocked', [$token]);

        // بعد الرمز: المستند يظهر، وصورة الهوية مموّهة لأن التمويه هو الافتراضي
        $this->withSession(['shared_purchase_vouchers_unlocked' => [$token]])
            ->get(route('shared.purchase-vouchers.show', $token))
            ->assertOk()
            ->assertSee($voucher->voucher_no);

        $blurred = $this->withSession(['shared_purchase_vouchers_unlocked' => [$token]])
            ->get(route('shared.purchase-vouchers.image', [$token, $idImage->id]));
        $blurred->assertOk();
        $this->assertSame(Storage::disk('local')->get($idImage->blurred_path), $blurred->streamedContent());
    }

    public function test_owner_can_turn_off_id_blur_for_the_shared_link(): void
    {
        $voucher = $this->createVoucher();
        $idImage = $voucher->idImages()->firstOrFail();
        $token = $voucher->share_token;

        $this->assertTrue($voucher->share_blur_id, 'التمويه يجب أن يكون الافتراضي');

        $this->actingAsEmployee()->patch(route('purchase-vouchers.share-blur', $voucher), ['share_blur_id' => 0])
            ->assertRedirect(route('purchase-vouchers.show', $voucher));
        $this->assertFalse($voucher->fresh()->share_blur_id);

        $this->withMiddleware();
        $original = $this->withSession(['shared_purchase_vouchers_unlocked' => [$token]])
            ->get(route('shared.purchase-vouchers.image', [$token, $idImage->id]));
        $original->assertOk();
        $this->assertSame(Storage::disk('local')->get($idImage->path), $original->streamedContent());

        // ومع ذلك تبقى البوابة سارية: بلا رمز لا صورة ولا مستند
        $this->flushSession();
        $this->get(route('shared.purchase-vouchers.image', [$token, $idImage->id]))->assertNotFound();
        $this->get(route('shared.purchase-vouchers.show', $token))
            ->assertOk()
            ->assertDontSee($voucher->voucher_no);
    }

    public function test_shared_link_cannot_reach_images_of_another_voucher_or_unknown_tokens(): void
    {
        $first = $this->createVoucher();
        $second = $this->createVoucher();
        $foreignImage = $second->images()->firstOrFail();
        $this->withMiddleware();

        // بجلسة مفتوحة للسند الأول، حتى يُختبر عزل الملكية لا البوابة
        $this->withSession(['shared_purchase_vouchers_unlocked' => [$first->share_token]])
            ->get(route('shared.purchase-vouchers.image', [$first->share_token, $foreignImage->id]))->assertNotFound();
        $this->get(route('shared.purchase-vouchers.show', str_repeat('a', 48)))->assertNotFound();
        $this->get('/v/not-a-valid-token')->assertNotFound();
    }

    public function test_pin_attempts_are_rate_limited(): void
    {
        $voucher = $this->createVoucher();
        $token = $voucher->share_token;
        $this->withMiddleware();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('shared.purchase-vouchers.unlock', $token), ['pin' => $this->wrongPin($voucher)]);
        }

        $this->post(route('shared.purchase-vouchers.unlock', $token), ['pin' => $voucher->share_pin])
            ->assertSessionHas('pin_error')
            ->assertSessionMissing('shared_purchase_vouchers_unlocked');

        RateLimiter::clear('shared-purchase-voucher-pin:'.$voucher->id);
    }

    public function test_regenerating_share_link_invalidates_the_old_one(): void
    {
        $voucher = $this->createVoucher();
        $oldToken = $voucher->share_token;

        $this->actingAsEmployee()->patch(route('purchase-vouchers.regenerate-share', $voucher))
            ->assertRedirect(route('purchase-vouchers.show', $voucher));
        $this->withMiddleware();

        $this->get(route('shared.purchase-vouchers.show', $oldToken))->assertNotFound();
        $this->get(route('shared.purchase-vouchers.show', $voucher->fresh()->share_token))->assertOk();
    }

    public function test_deleted_voucher_link_stops_working(): void
    {
        $voucher = $this->createVoucher();

        $this->actingAsEmployee()->delete(route('purchase-vouchers.destroy', $voucher))
            ->assertRedirect(route('purchase-vouchers.index'));

        $this->assertSoftDeleted($voucher);
        $this->withMiddleware();
        $this->get(route('shared.purchase-vouchers.show', $voucher->share_token))->assertNotFound();
    }

    public function test_share_link_expires_after_thirty_days(): void
    {
        $voucher = $this->createVoucher();

        $this->assertTrue($voucher->share_expires_at->between(now()->addDays(29), now()->addDays(31)));

        $voucher->update(['share_expires_at' => now()->subMinute()]);
        $this->withMiddleware();
        $this->get(route('shared.purchase-vouchers.show', $voucher->share_token))->assertNotFound();

        $voucher->update(['share_expires_at' => now()->addDay()]);
        $this->get(route('shared.purchase-vouchers.show', $voucher->share_token))->assertOk();
    }

    public function test_locked_voucher_cannot_be_edited_or_deleted(): void
    {
        $voucher = $this->createVoucher();

        $this->actingAsEmployee()->patch(route('purchase-vouchers.lock', $voucher));
        $this->assertTrue($voucher->fresh()->isLocked());

        $this->actingAsEmployee()->get(route('purchase-vouchers.edit', $voucher))
            ->assertRedirect(route('purchase-vouchers.show', $voucher));
        $this->actingAsEmployee()->put(route('purchase-vouchers.update', $voucher), $this->cashPayload())
            ->assertSessionHas('error');
        $this->actingAsEmployee()->delete(route('purchase-vouchers.destroy', $voucher))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($voucher);
        $this->assertCount(2, $voucher->fresh()->items);
    }

    public function test_update_keeps_selected_images_and_removes_the_rest_from_disk(): void
    {
        $voucher = $this->createVoucher();
        $firstItem = $voucher->items()->firstOrFail();
        [$keep, $drop] = $firstItem->images()->get()->all();
        $secondItem = $voucher->items()->skip(1)->firstOrFail();
        $secondItemImage = $secondItem->images()->firstOrFail();
        $idImage = $voucher->idImages()->firstOrFail();

        $this->actingAsEmployee()->put(route('purchase-vouchers.update', $voucher), [
            'customer_type' => 'cash',
            'customer_name' => 'محمد المعدّل',
            'customer_phone' => '0501234567',
            'customer_id_number' => '1012345678',
            'customer_nationality_country_id' => $this->nationalityId(),
            'voucher_date' => '2026-09-19',
            'lines' => [
                $this->line(['id' => $firstItem->id, 'description' => 'خاتم معدّل', 'keep_image_ids' => [$keep->id]]),
                $this->line(['description' => 'قطعة جديدة', 'images' => [UploadedFile::fake()->image('new.jpg')]]),
            ],
            'keep_id_image_ids' => [$idImage->id],
        ])->assertRedirect(route('purchase-vouchers.index'));

        $voucher->refresh();
        $this->assertSame('محمد المعدّل', $voucher->customer_name);
        $this->assertSame(['خاتم معدّل', 'قطعة جديدة'], $voucher->items->pluck('description')->all());
        $this->assertDatabaseMissing('purchase_voucher_items', $this->line(['id' => $secondItem->id]));
        $this->assertDatabaseMissing('purchase_voucher_images', $this->line(['id' => $drop->id]));
        $this->assertDatabaseMissing('purchase_voucher_images', $this->line(['id' => $secondItemImage->id]));
        Storage::disk('local')->assertMissing([$drop->path, $secondItemImage->path]);
        Storage::disk('local')->assertExists([$keep->path, $idImage->path, $idImage->blurred_path]);
    }

    public function test_item_cannot_keep_only_an_image_belonging_to_another_item(): void
    {
        $voucher = $this->createVoucher();
        [$first, $second] = $voucher->items()->get()->all();
        $firstItemImage = $first->images()->firstOrFail();

        $this->actingAsEmployee()->put(route('purchase-vouchers.update', $voucher), [
            'customer_type' => 'cash',
            'customer_name' => 'محمد',
            'customer_phone' => '0501234567',
            'customer_id_number' => '1012345678',
            'customer_nationality_country_id' => $this->nationalityId(),
            'voucher_date' => '2026-09-19',
            'lines' => [
                $this->line(['id' => $first->id, 'description' => 'أ', 'keep_image_ids' => [$firstItemImage->id]]),
                $this->line(['id' => $second->id, 'description' => 'ب', 'keep_image_ids' => [$firstItemImage->id]]),
            ],
            'keep_id_image_ids' => [$voucher->idImages()->first()->id],
        ])->assertSessionHasErrors('lines.1.images');
    }

    public function test_voucher_of_a_since_deleted_registered_customer_stays_editable(): void
    {
        $customer = Customer::create(['name' => 'عميل سيُحذف', 'phone' => '0550000000']);
        $this->actingAsEmployee()->post(route('purchase-vouchers.store'), $this->cashPayload(['customer_type' => 'registered', 'customer_id' => $customer->id]))
            ->assertSessionHasNoErrors();
        $voucher = PurchaseVoucher::latest('id')->firstOrFail();
        $customer->delete();

        $item = $voucher->items()->firstOrFail();
        $this->actingAsEmployee()->put(route('purchase-vouchers.update', $voucher), [
            'customer_type' => 'registered',
            'customer_id' => $customer->id,
            'customer_id_number' => '1012345678',
            'customer_nationality_country_id' => $this->nationalityId(),
            'voucher_date' => '2026-09-19',
            'lines' => [$this->line(['id' => $item->id, 'description' => 'معدّل', 'keep_image_ids' => $item->images()->pluck('id')->all()])],
            'keep_id_image_ids' => $voucher->idImages()->pluck('id')->all(),
        ])->assertSessionHasNoErrors();

        // عميل محذوف آخر (ليس عميل السند) يبقى مرفوضًا
        $otherDeleted = Customer::create(['name' => 'محذوف آخر']);
        $otherDeleted->delete();
        $this->actingAsEmployee()->post(route('purchase-vouchers.store'), $this->cashPayload(['customer_type' => 'registered', 'customer_id' => $otherDeleted->id]))
            ->assertSessionHasErrors('customer_id');
    }

    public function test_image_ids_from_another_voucher_cannot_be_hijacked_on_update(): void
    {
        $voucher = $this->createVoucher();
        $other = $this->createVoucher();
        $foreignImage = $other->images()->firstOrFail();
        $item = $voucher->items()->firstOrFail();

        $this->actingAsEmployee()->put(route('purchase-vouchers.update', $voucher), [
            'customer_type' => 'cash',
            'customer_name' => 'محمد',
            'customer_phone' => '0501234567',
            'customer_id_number' => '1012345678',
            'customer_nationality_country_id' => $this->nationalityId(),
            'voucher_date' => '2026-09-19',
            'lines' => [$this->line(['id' => $item->id, 'description' => 'x', 'keep_image_ids' => [$foreignImage->id]])],
            'keep_id_image_ids' => [$voucher->idImages()->first()->id],
        ])->assertSessionHasErrors('lines.0.keep_image_ids.0');

        $this->assertSame($other->id, $foreignImage->fresh()->purchase_voucher_id);
    }

    public function test_voucher_items_store_the_full_purchase_line_data_and_variants(): void
    {
        $definition = ProductVariantDefinition::create(['name' => 'ألماس', 'is_active' => true]);
        $payload = $this->cashPayload();
        $payload['lines'][0] = $this->line([
            // حتى لو وصل مستودع بالطلب فلا يُكتب بالسند — المستودع مرحلة مستقلة عند إنشاء الفاتورة
            'warehouse_id' => $this->warehouse->id,
            'description' => 'خاتم سوليتير',
            'name' => 'خاتم سوليتير',
            'model_number' => 'M-7',
            'karat' => '18',
            'purity' => 'VS1',
            'color' => 'D',
            'weight_g' => 4.25,
            'cost' => 3200,
            'sell_price' => 5000,
            'condition' => 'used',
            'variants' => [['variant_definition_id' => $definition->id, 'value' => '0.5'], ['variant_definition_id' => $definition->id, 'value' => '']],
            'images' => [UploadedFile::fake()->image('ring.jpg')],
        ]);

        $this->actingAsEmployee()->post(route('purchase-vouchers.store'), $payload)->assertSessionHasNoErrors();

        $item = PurchaseVoucher::firstOrFail()->items()->firstOrFail();
        $this->assertSame('خاتم سوليتير', $item->name);
        $this->assertSame($this->category->id, $item->category_id);
        $this->assertNull($item->warehouse_id);
        $this->assertSame(['18', 'VS1', 'D', 'used', 'M-7'], [$item->karat, $item->purity, $item->color, $item->condition, $item->model_number]);
        $this->assertSame('4.250', $item->weight_g);
        $this->assertSame('3200.00', $item->cost);
        $this->assertSame('5000.00', $item->sell_price);
        $this->assertCount(1, $item->variantValues, 'المتغير الفارغ يُتجاهل مثل فاتورة الشراء');
    }

    public function test_voucher_line_requires_category_weight_and_cost_but_not_a_warehouse(): void
    {
        $payload = $this->cashPayload();
        unset($payload['lines'][0]['category_id'], $payload['lines'][0]['weight_g'], $payload['lines'][0]['cost']);

        $this->actingAsEmployee()->post(route('purchase-vouchers.store'), $payload)
            ->assertSessionHasErrors(['lines.0.category_id', 'lines.0.weight_g', 'lines.0.cost'])
            ->assertSessionDoesntHaveErrors(['lines.0.warehouse_id', 'lines.1.warehouse_id']);
    }

    public function test_voucher_is_saved_without_a_warehouse_and_ignores_one_in_the_request(): void
    {
        $voucher = $this->createVoucher();

        $this->assertCount(2, $voucher->items);
        $this->assertSame([null, null], $voucher->items->pluck('warehouse_id')->all());

        // سطر يحمل مستودعًا بالطلب (واجهة قديمة أو طلب مباشر) لا يُكتب ولا يُرفض
        $payload = $this->cashPayload();
        $payload['lines'][0]['warehouse_id'] = $this->warehouse->id;
        $payload['lines'][1]['warehouse_id'] = 999999;
        $this->actingAsEmployee()->post(route('purchase-vouchers.store'), $payload)->assertSessionHasNoErrors();

        $this->assertSame([null, null], PurchaseVoucher::latest('id')->firstOrFail()->items->pluck('warehouse_id')->all());
    }

    public function test_editing_an_old_voucher_never_touches_its_saved_warehouse(): void
    {
        $voucher = $this->createVoucher();
        $other = Warehouse::create(['name' => 'مستودع آخر', 'code' => '02', 'type' => 'inventory']);
        [$first, $second] = $voucher->items()->get()->all();
        // سند قديم: قطعتاه حُفظتا بمستودع قبل هذا التغيير
        $first->forceFill(['warehouse_id' => $this->warehouse->id])->save();
        $second->forceFill(['warehouse_id' => $this->warehouse->id])->save();
        $idImage = $voucher->idImages()->firstOrFail();

        $this->actingAsEmployee()->put(route('purchase-vouchers.update', $voucher), [
            'customer_type' => 'cash',
            'customer_name' => 'محمد',
            'customer_phone' => '0501234567',
            'customer_id_number' => '1012345678',
            'customer_nationality_country_id' => $this->nationalityId(),
            'voucher_date' => '2026-09-19',
            'lines' => [
                // الأولى بلا مستودع بالطلب، والثانية تحاول تغييره — كلتاهما تحتفظ بالمحفوظ
                $this->line(['id' => $first->id, 'description' => 'معدّلة 1', 'keep_image_ids' => $first->images()->pluck('id')->all()]),
                $this->line(['id' => $second->id, 'description' => 'معدّلة 2', 'warehouse_id' => $other->id, 'keep_image_ids' => $second->images()->pluck('id')->all()]),
                $this->line(['description' => 'قطعة جديدة', 'warehouse_id' => $other->id, 'images' => [UploadedFile::fake()->image('n.jpg')]]),
            ],
            'keep_id_image_ids' => [$idImage->id],
        ])->assertSessionHasNoErrors();

        $items = $voucher->fresh()->items;
        $this->assertSame(['معدّلة 1', 'معدّلة 2', 'قطعة جديدة'], $items->pluck('description')->all());
        $this->assertSame([$this->warehouse->id, $this->warehouse->id, null], $items->pluck('warehouse_id')->all());
    }

    public function test_purchase_invoice_from_voucher_copies_lines_and_images_then_links_and_locks(): void
    {
        $voucher = $this->createVoucher();
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);

        $this->actingAsEmployee()->post(route('purchase-invoices.store'), $this->invoicePayloadFrom($voucher, $cash->id))
            ->assertSessionHasNoErrors();

        $invoice = PurchaseInvoice::firstOrFail();
        $voucher->refresh();
        $this->assertSame($invoice->id, $voucher->purchase_invoice_id);
        $this->assertTrue($voucher->isLocked());
        $this->assertSame($voucher->id, $invoice->purchaseVoucher->id);
        $this->assertCount(2, $invoice->lines);

        $lineImages = LineImage::all();
        $this->assertCount(3, $lineImages);
        foreach ($lineImages as $lineImage) {
            $this->assertStringStartsWith('purchase-invoice-lines/', $lineImage->path);
            Storage::disk('public')->assertExists($lineImage->path);
        }
        // الأصل يبقى خاصًا بالسند
        Storage::disk('local')->assertExists($voucher->images()->where('kind', 'item')->pluck('path')->all());

        // إعادة الإرسال لا تنشئ فاتورة ثانية
        $this->actingAsEmployee()->post(route('purchase-invoices.store'), $this->invoicePayloadFrom($voucher, $cash->id))
            ->assertSessionHasErrors('purchase_voucher_id');
        $this->assertSame(1, PurchaseInvoice::count());

        // صفحة الإنشاء من سند مرتبط ترجع للسند (بدون old() متبقٍ من المحاولة المرفوضة)
        $this->flushSession();
        $this->actingAsEmployee()->get(route('purchase-invoices.create', ['purchase_voucher' => $voucher->id]))
            ->assertRedirect(route('purchase-vouchers.show', $voucher));

        // إلغاء الفاتورة يسمح بإنشاء فاتورة جديدة من نفس السند
        $invoice->update(['status' => 'canceled']);
        $this->assertTrue($voucher->fresh()->canCreatePurchaseInvoice());
        $this->actingAsEmployee()->post(route('purchase-invoices.store'), $this->invoicePayloadFrom($voucher->fresh(), $cash->id))
            ->assertSessionHasNoErrors();
        $this->assertSame(PurchaseInvoice::latest('id')->first()->id, $voucher->fresh()->purchase_invoice_id);
    }

    public function test_invoice_cannot_pull_images_of_another_voucher(): void
    {
        $voucher = $this->createVoucher();
        $other = $this->createVoucher();
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        $payload = $this->invoicePayloadFrom($voucher, $cash->id);
        $payload['lines'][0]['voucher_image_ids'] = [$other->images()->where('kind', 'item')->first()->id];

        $this->actingAsEmployee()->post(route('purchase-invoices.store'), $payload)
            ->assertSessionHasErrors('lines.0.voucher_image_ids.0');
        $this->assertSame(0, PurchaseInvoice::count());
        $this->assertNull($voucher->fresh()->purchase_invoice_id);
    }

    public function test_invoice_rejects_pending_image_paths_outside_import_tmp(): void
    {
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        Storage::disk('public')->put('purchase-invoice-lines/existing.jpg', 'x');
        $payload = $this->invoicePayloadFrom($this->createVoucher(), $cash->id);
        unset($payload['purchase_voucher_id']);
        $payload['lines'][0]['voucher_image_ids'] = [];
        $payload['lines'][0]['pending_image_path'] = 'purchase-invoice-lines/existing.jpg';

        $this->actingAsEmployee()->post(route('purchase-invoices.store'), $payload)
            ->assertSessionHasErrors('lines.0.pending_image_path');
        Storage::disk('public')->assertExists('purchase-invoice-lines/existing.jpg');
    }

    public function test_invoice_line_category_from_another_workspace_is_rejected(): void
    {
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        $foreignCategory = ProductCategory::withoutGlobalScopes()->forceCreate([
            'workspace_id' => CurrentWorkspace::id() + 1000, 'name' => 'صنف شركة أخرى', 'code_prefix' => 'X', 'is_active' => true,
        ]);
        $payload = $this->invoicePayloadFrom($this->createVoucher(), $cash->id);
        unset($payload['purchase_voucher_id']);
        $payload['lines'][0]['voucher_image_ids'] = [];
        $payload['lines'][0]['category_id'] = $foreignCategory->id;

        $this->actingAsEmployee()->post(route('purchase-invoices.store'), $payload)
            ->assertSessionHasErrors('lines.0.category_id');
    }

    public function test_invoice_update_cannot_hijack_images_of_another_invoice(): void
    {
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        $first = $this->createVoucher();
        $second = $this->createVoucher();
        $this->actingAsEmployee()->post(route('purchase-invoices.store'), $this->invoicePayloadFrom($first, $cash->id))->assertSessionHasNoErrors();
        $this->actingAsEmployee()->post(route('purchase-invoices.store'), $this->invoicePayloadFrom($second, $cash->id))->assertSessionHasNoErrors();
        [$invoiceA, $invoiceB] = PurchaseInvoice::orderBy('id')->get()->all();
        $foreignImage = $invoiceB->lines()->first()->images()->first();

        $payload = $this->invoicePayloadFrom($first, $cash->id);
        unset($payload['purchase_voucher_id']);
        $payload['lines'] = [$payload['lines'][0]];
        $payload['lines'][0]['voucher_image_ids'] = [];
        $payload['lines'][0]['keep_image_ids'] = [$foreignImage->id];

        $this->actingAsEmployee()->put(route('purchase-invoices.update', $invoiceA), $payload)
            ->assertSessionHasErrors('lines.0.keep_image_ids.0');
        $this->assertSame($invoiceB->lines()->first()->id, $foreignImage->fresh()->lineable_id);
    }

    public function test_invoice_from_a_voucher_without_warehouses_redirects_back_asking_for_one(): void
    {
        $voucher = $this->createVoucher();

        // لا مستودع بالرابط، أو مستودع فارغ — كلاهما يرجع لصفحة السند بالخطأ نفسه
        foreach ([[], ['warehouse_id' => '']] as $query) {
            $this->actingAsEmployee()
                ->get(route('purchase-invoices.create', ['purchase_voucher' => $voucher->id] + $query))
                ->assertRedirect(route('purchase-vouchers.show', $voucher))
                ->assertSessionHas('error', 'اختر المستودع أولًا لإنشاء الفاتورة.');
        }
    }

    public function test_invoice_from_a_voucher_rejects_a_warehouse_the_user_cannot_use(): void
    {
        $voucher = $this->createVoucher();
        $foreign = Warehouse::withoutGlobalScopes()->forceCreate([
            'workspace_id' => CurrentWorkspace::id() + 1000, 'name' => 'مستودع شركة أخرى', 'code' => '90', 'type' => 'inventory',
        ]);
        $offerType = Warehouse::create(['name' => 'مستودع أمانات', 'code' => '91', 'type' => 'offer']);
        $notAllowed = Warehouse::create(['name' => 'مستودع غير مسموح', 'code' => '92', 'type' => 'inventory']);

        $employee = Employee::factory()->create();
        $employee->allowedWarehouses()->attach($this->warehouse->id, ['workspace_id' => CurrentWorkspace::id()]);
        $this->withoutMiddleware([
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\ResolveWorkspace::class,
            \App\Http\Middleware\EnsureSubscriptionActive::class,
            \App\Http\Middleware\CheckPagePermission::class,
        ])->actingAs($employee);
        CurrentEmployee::set($employee);

        foreach ([$foreign->id, $offerType->id, $notAllowed->id, 999999, 'abc', '1.5', [$this->warehouse->id]] as $bad) {
            $this->get(route('purchase-invoices.create', ['purchase_voucher' => $voucher->id, 'warehouse_id' => $bad]))
                ->assertRedirect(route('purchase-vouchers.show', $voucher))
                ->assertSessionHas('error', 'المستودع المحدد غير صالح — اختر مستودعًا من القائمة لإنشاء الفاتورة.');
        }
    }

    public function test_invoice_from_a_voucher_opens_with_the_chosen_warehouse_on_every_line(): void
    {
        $voucher = $this->createVoucher();
        $chosen = Warehouse::create(['name' => 'مستودع الاستلام', 'code' => '02', 'type' => 'inventory']);

        $this->actingAsAdminAccount();
        $response = $this->get(route('purchase-invoices.create', ['purchase_voucher' => $voucher->id, 'warehouse_id' => $chosen->id]))->assertOk();

        $lines = $response->viewData('existingLines');
        $this->assertCount(2, $lines);
        $this->assertSame([$chosen->id, $chosen->id], $lines->pluck('warehouse_id')->all());
        $this->assertSame($voucher->id, $response->viewData('fromVoucher')->id);
    }

    public function test_invoice_from_an_old_voucher_with_saved_warehouses_needs_no_choice_but_accepts_one(): void
    {
        $voucher = $this->createVoucher();
        $chosen = Warehouse::create(['name' => 'مستودع الاستلام', 'code' => '02', 'type' => 'inventory']);
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        \App\Models\PurchaseVoucherItem::where('purchase_voucher_id', $voucher->id)->update(['warehouse_id' => $this->warehouse->id]);

        $this->actingAsAdminAccount();
        // بلا warehouse_id بالرابط: يعمل كالسابق بالمستودع المحفوظ لكل قطعة
        $this->get(route('purchase-invoices.create', ['purchase_voucher' => $voucher->id]))
            ->assertOk()
            ->assertViewHas('existingLines', fn ($lines) => $lines->pluck('warehouse_id')->all() === [$this->warehouse->id, $this->warehouse->id]);

        // والمختار له الأولوية على المحفوظ
        $this->get(route('purchase-invoices.create', ['purchase_voucher' => $voucher->id, 'warehouse_id' => $chosen->id]))
            ->assertOk()
            ->assertViewHas('existingLines', fn ($lines) => $lines->pluck('warehouse_id')->all() === [$chosen->id, $chosen->id]);

        // الفاتورة تُحفظ بالمستودع المحفوظ وتربط السند وتقفله
        $this->actingAsEmployee()->post(route('purchase-invoices.store'), $this->invoicePayloadFrom($voucher->fresh(), $cash->id))
            ->assertSessionHasNoErrors();
        $this->assertTrue($voucher->fresh()->isLocked());
        $this->assertSame([$this->warehouse->id, $this->warehouse->id], PurchaseInvoice::firstOrFail()->lines()->orderBy('id')->pluck('warehouse_id')->all());
    }

    public function test_invoice_store_without_a_warehouse_on_the_lines_is_rejected_and_the_voucher_stays_free(): void
    {
        $voucher = $this->createVoucher();
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        $payload = $this->invoicePayloadFrom($voucher, $cash->id);
        unset($payload['lines'][0]['warehouse_id'], $payload['lines'][1]['warehouse_id']);

        $this->actingAsEmployee()->post(route('purchase-invoices.store'), $payload)
            ->assertSessionHasErrors(['lines.0.warehouse_id', 'lines.1.warehouse_id']);

        $voucher->refresh();
        $this->assertSame(0, PurchaseInvoice::count());
        $this->assertNull($voucher->purchase_invoice_id);
        $this->assertFalse($voucher->isLocked());
    }

    public function test_voucher_without_warehouse_becomes_a_posted_invoice_stocked_in_the_chosen_warehouse(): void
    {
        $inventory = $this->ledgerAccount('1301', 'asset', 'debit');
        $chosen = Warehouse::create(['name' => 'مستودع الاستلام', 'code' => '05', 'type' => 'inventory', 'inventory_account_id' => $inventory->id]);
        $cash = $this->fundedCashAccount();
        $voucher = $this->createVoucher();

        $this->actingAsAdminAccount();
        $this->get(route('purchase-invoices.create', ['purchase_voucher' => $voucher->id, 'warehouse_id' => $chosen->id]))
            ->assertOk()
            ->assertViewHas('existingLines', fn ($lines) => $lines->pluck('warehouse_id')->all() === [$chosen->id, $chosen->id]);

        $this->actingAsEmployee()->post(
            route('purchase-invoices.store'),
            $this->invoicePayloadFrom($voucher, $cash->id, $chosen->id) + ['post_immediately' => 1],
        )->assertSessionHasNoErrors();

        $invoice = PurchaseInvoice::firstOrFail();
        $voucher->refresh();
        $this->assertSame('posted', $invoice->status);
        $this->assertSame($invoice->id, $voucher->purchase_invoice_id);
        $this->assertTrue($voucher->isLocked());

        $items = JewelryItem::orderBy('id')->get();
        $this->assertCount(2, $items);
        $this->assertSame([$chosen->id, $chosen->id], $items->pluck('warehouse_id')->all());
        $this->assertSame(2, ItemMovement::where('movement_type', 'purchase_in')->where('ref_type', 'purchase_invoice')->where('ref_id', $invoice->id)->count());

        // قيد المخزون على حساب مخزون المستودع المختار (تكلفة القطعتين 1000 + 1000)
        $entry = $invoice->fresh()->journalEntry()->with('lines')->firstOrFail();
        $this->assertEqualsWithDelta(2000, (float) $entry->lines->where('accounting_account_id', $inventory->id)->sum('debit'), 0.001);
    }

    public function test_show_page_receives_the_warehouses_and_a_suggested_one(): void
    {
        $voucher = $this->createVoucher();
        $this->actingAsAdminAccount();
        $show = fn () => $this->get(route('purchase-vouchers.show', $voucher))->assertOk();

        // مستودع وحيد متاح: يُقترح
        $response = $show();
        $this->assertSame([$this->warehouse->id], $response->viewData('warehouses')->pluck('id')->all());
        $this->assertSame($this->warehouse->id, $response->viewData('suggestedWarehouseId'));

        // أكثر من مستودع وقطع بلا مستودع: لا اقتراح، ومستودع الأمانات لا يظهر
        $second = Warehouse::create(['name' => 'مستودع ثانٍ', 'code' => '02', 'type' => 'inventory']);
        Warehouse::create(['name' => 'مستودع أمانات', 'code' => '03', 'type' => 'offer']);
        $response = $show();
        $this->assertEqualsCanonicalizing([$this->warehouse->id, $second->id], $response->viewData('warehouses')->pluck('id')->all());
        $this->assertNull($response->viewData('suggestedWarehouseId'));

        // سند قديم كل قطعه بمستودع واحد: هو المقترح
        [$first, $other] = $voucher->items()->get()->all();
        $first->forceFill(['warehouse_id' => $second->id])->save();
        $other->forceFill(['warehouse_id' => $second->id])->save();
        $this->assertSame($second->id, $show()->viewData('suggestedWarehouseId'));

        // مستودعات مختلفة بين القطع: لا اقتراح
        $other->forceFill(['warehouse_id' => $this->warehouse->id])->save();
        $this->assertNull($show()->viewData('suggestedWarehouseId'));
    }

    /**
     * عقد الـHTML (لا viewData وحدها): السند بلا حقل مستودع، وصفحته فيها مودال المستودع، والبطاقة المشتركة
     * تبقى بحقل مستودعها في فاتورة الشراء. حساب حقيقي منذ البداية: actingAsEmployee() يعطّل ResolveWorkspace
     * لبقية الاختبار فيصير canCreateInvoice false ويختفي المودال.
     */
    public function test_rendered_pages_keep_the_warehouse_contract(): void
    {
        $this->actingAsAdminAccount()->post(route('purchase-vouchers.store'), $this->cashPayload())->assertSessionHasNoErrors();
        $voucher = PurchaseVoucher::latest('id')->firstOrFail();

        $this->assertStringNotContainsString('[warehouse_id]', $this->get(route('purchase-vouchers.create'))->assertOk()->getContent());
        $this->assertStringNotContainsString('[warehouse_id]', $this->get(route('purchase-vouchers.edit', $voucher))->assertOk()->getContent());

        $show = $this->get(route('purchase-vouchers.show', $voucher))->assertOk()->getContent();
        $this->assertStringContainsString('id="invoiceWarehouseModal"', $show);
        $this->assertStringContainsString('name="purchase_voucher"', $show);
        $this->assertStringContainsString('name="warehouse_id"', $show);

        $this->assertStringContainsString('[warehouse_id]', $this->get(route('purchase-invoices.create'))->assertOk()->getContent());
    }

    /**
     * صفحات index/create/show/edit تحتاج Account حقيقي بقاعدة central (الـlayout يستدعي workspaces())،
     * وهذي القاعدة بالاختبارات هي الملف الحقيقي — فنكتفي هنا بصفحة الطباعة المستقلة ونقاط الصور.
     */
    public function test_print_page_and_internal_image_endpoint(): void
    {
        $voucher = $this->createVoucher();
        $image = $voucher->images()->firstOrFail();
        $other = $this->createVoucher();

        $this->actingAsEmployee()->get(route('purchase-vouchers.print', $voucher))->assertOk()->assertSee($voucher->voucher_no);
        $this->actingAsEmployee()->get(route('purchase-vouchers.image', [$voucher, $image]))->assertOk();
        $this->actingAsEmployee()->get(route('purchase-vouchers.image', [$voucher, $other->images()->first()]))->assertNotFound();
    }

    /** يتجاوز فقط وسائط الدخول/الشركة/الصلاحيات — الجلسة وربط الموديلات (SubstituteBindings) تبقى فعّالة. */
    private function actingAsEmployee(): static
    {
        return $this->withoutMiddleware([
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\ResolveWorkspace::class,
            \App\Http\Middleware\EnsureSubscriptionActive::class,
            \App\Http\Middleware\CheckPagePermission::class,
        ])->actingAs(Employee::factory()->create());
    }

    /** حساب حقيقي بقاعدة central مثل بقية اختبارات الصفحات — الـlayout يقرأ workspaces() منه. */
    private function actingAsAdminAccount(): static
    {
        $account = Account::create([
            'name' => 'مدير', 'email' => 'pv-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account);
    }

    private int $ledgerCodeCounter = 0;

    private function ledgerAccount(string $prefix, string $type, string $normalBalance): AccountingAccount
    {
        $n = ++$this->ledgerCodeCounter;

        return AccountingAccount::create([
            'code' => $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT), 'name_ar' => 'حساب اختبار '.$prefix.'-'.$n,
            'account_type' => $type, 'normal_balance' => $normalBalance, 'is_group' => false, 'is_active' => true,
        ]);
    }

    /** صندوق مربوط بحساب أستاذ ومموَّل بسند قبض مُرحّل، حتى تمر فاتورة شراء فورية مُرحّلة. */
    private function fundedCashAccount(): CashAccount
    {
        $cashLedger = $this->ledgerAccount('1201', 'asset', 'debit');
        $funding = $this->ledgerAccount('4101', 'revenue', 'credit');
        $cash = CashAccount::create([
            'name' => 'صندوق الاختبار', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true,
        ]);
        app(CashDocumentPostingService::class)->postReceipt(ReceiptVoucher::create([
            'voucher_no' => 'RV-FUND-PV',
            'cash_account_id' => $cash->id,
            'counter_account_id' => $funding->id,
            'voucher_date' => now()->subDays(60)->toDateString(),
            'payer_type' => 'other',
            'payer_name' => 'تمويل الاختبار',
            'amount' => 200000,
            'method' => 'cash',
            'status' => 'draft',
        ]));

        return $cash;
    }

    /** سطر قطعة بنفس حقول فاتورة الشراء الإلزامية (بلا مستودع — يُختار عند إنشاء الفاتورة) + ما يُمرَّر. */
    private function line(array $extra): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'weight_g' => 5,
            'cost' => 1000,
            'condition' => 'used',
        ], $extra);
    }

    /** مستودع الفاتورة: المختار صراحة، وإلا المحفوظ بقطعة السند (قديم)، وإلا مستودع الاختبار الافتراضي. */
    private function invoicePayloadFrom(PurchaseVoucher $voucher, int $cashAccountId, ?int $warehouseId = null): array
    {
        return [
            'purchase_voucher_id' => $voucher->id,
            'party_type' => 'cash_customer',
            'walk_in_name' => $voucher->customer_name,
            'walk_in_identity_number' => $voucher->customer_id_number,
            'walk_in_nationality_country_id' => $voucher->customer_nationality_country_id,
            'invoice_date' => now()->toDateString(),
            'payment_timing' => 'immediate',
            'cash_account_id' => $cashAccountId,
            'tax_mode' => 'no_tax',
            'lines' => $voucher->items()->with('images')->get()->map(fn ($item) => [
                'category_id' => $item->category_id,
                'warehouse_id' => $warehouseId ?? $item->warehouse_id ?? $this->warehouse->id,
                'weight_g' => $item->weight_g,
                'cost' => $item->cost,
                'condition' => $item->condition,
                'description' => $item->description,
                'voucher_image_ids' => $item->images->pluck('id')->all(),
            ])->all(),
        ];
    }

    private function cashPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_type' => 'cash',
            'customer_name' => 'محمد النقدي',
            'customer_phone' => '0501234567',
            'customer_id_number' => '1012345678',
            'customer_nationality_country_id' => $this->nationalityId(),
            'voucher_date' => '2026-09-19',
            'notes' => 'شراء ذهب مستعمل',
            'lines' => [
                $this->line(['description' => 'خاتم ذهب عيار 21', 'images' => [UploadedFile::fake()->image('r1.jpg'), UploadedFile::fake()->image('r2.jpg')]]),
                $this->line(['description' => 'سلسلة ذهب', 'images' => [UploadedFile::fake()->image('c1.jpg')]]),
            ],
            'id_images' => [UploadedFile::fake()->image('id.jpg', 600, 380)],
        ], $overrides);
    }

    private function createVoucher(): PurchaseVoucher
    {
        $this->actingAsEmployee()->post(route('purchase-vouchers.store'), $this->cashPayload())->assertSessionHasNoErrors();

        return PurchaseVoucher::latest('id')->firstOrFail();
    }

    private function wrongPin(PurchaseVoucher $voucher): string
    {
        return $voucher->share_pin === '000000' ? '111111' : '000000';
    }
}
