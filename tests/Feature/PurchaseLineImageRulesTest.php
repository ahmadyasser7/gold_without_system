<?php

namespace Tests\Feature;

use App\Http\Controllers\PurchaseInvoiceController;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\LineImage;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseLineImageRulesTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\UsesNationality;

    public function test_pending_image_path_outside_the_import_folder_is_rejected_and_nothing_is_deleted(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('purchase-invoice-lines/existing.jpg', 'x');
        [$category, $warehouse, $cashAccount] = $this->formDependencies();

        $payload = $this->payload($category->id, $warehouse->id, $cashAccount->id);
        $payload['lines'][0]['pending_image_path'] = 'purchase-invoice-lines/existing.jpg';

        $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->from(route('purchase-invoices.create'))
            ->post(route('purchase-invoices.store'), $payload)
            ->assertSessionHasErrors('lines.0.pending_image_path');

        $this->assertDatabaseCount('purchase_invoices', 0);
        Storage::disk('public')->assertExists('purchase-invoice-lines/existing.jpg');
    }

    public function test_import_temp_image_path_is_still_accepted(): void
    {
        Storage::fake('public');
        $path = 'import-tmp/'.'123e4567-e89b-12d3-a456-426614174000'.'/row-2.jpg';
        Storage::disk('public')->put($path, 'x');
        [$category, $warehouse, $cashAccount] = $this->formDependencies();

        $payload = $this->payload($category->id, $warehouse->id, $cashAccount->id);
        $payload['lines'][0]['pending_image_path'] = $path;

        $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->post(route('purchase-invoices.store'), $payload)
            ->assertRedirect(route('purchase-invoices.index'));

        $this->assertDatabaseCount('purchase_invoices', 1);
        Storage::disk('public')->assertExists('purchase-invoice-lines/row-2.jpg');
    }

    public function test_keep_image_ids_must_belong_to_the_edited_invoice(): void
    {
        Storage::fake('public');
        [$category, $warehouse, $cashAccount] = $this->formDependencies();
        $employee = Employee::factory()->create();
        $payload = $this->payload($category->id, $warehouse->id, $cashAccount->id);

        $this->withoutMiddleware()->actingAs($employee)->post(route('purchase-invoices.store'), $payload);
        $this->withoutMiddleware()->actingAs($employee)->post(route('purchase-invoices.store'), $payload);
        [$mine, $other] = PurchaseInvoice::orderBy('id')->get()->all();

        $otherImage = LineImage::create([
            'lineable_type' => $other->lines()->firstOrFail()->getMorphClass(),
            'lineable_id' => $other->lines()->firstOrFail()->id,
            'path' => 'purchase-invoice-lines/other.jpg',
            'sort_order' => 0,
        ]);
        $ownImage = LineImage::create([
            'lineable_type' => $mine->lines()->firstOrFail()->getMorphClass(),
            'lineable_id' => $mine->lines()->firstOrFail()->id,
            'path' => 'purchase-invoice-lines/mine.jpg',
            'sort_order' => 0,
        ]);

        // الكنترولر مباشرة: withoutMiddleware يعطّل SubstituteBindings فلا يصل الـmodel المربوط بالراوت
        $this->actingAs($employee);
        $controller = app(PurchaseInvoiceController::class);

        $stolen = $payload;
        $stolen['lines'][0]['keep_image_ids'] = [$otherImage->id];
        try {
            app()->call([$controller, 'update'], ['request' => Request::create('/', 'PUT', $stolen), 'purchaseInvoice' => $mine]);
            $this->fail('كان يجب رفض صورة تابعة لفاتورة أخرى.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lines.0.keep_image_ids.0', $e->errors());
        }

        $own = $payload;
        $own['lines'][0]['keep_image_ids'] = [$ownImage->id];
        app()->call([$controller, 'update'], ['request' => Request::create('/', 'PUT', $own), 'purchaseInvoice' => $mine]);

        // الصورة الخاصة أُعيد ربطها بالسطر الجديد، وصورة الفاتورة الأخرى ما انلمست
        $this->assertSame((int) $mine->fresh()->lines()->firstOrFail()->id, (int) LineImage::findOrFail($ownImage->id)->lineable_id);
        $this->assertSame((int) $other->lines()->firstOrFail()->id, (int) LineImage::findOrFail($otherImage->id)->lineable_id);
    }

    private function formDependencies(): array
    {
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'المخزن الرئيسي', 'code' => '01', 'type' => 'inventory']);
        $cashAccount = CashAccount::create(['name' => 'الصندوق الرئيسي', 'type' => 'cash', 'opening_balance' => 1000, 'is_active' => true]);

        return [$category, $warehouse, $cashAccount];
    }

    private function payload(int $categoryId, int $warehouseId, int $cashAccountId): array
    {
        return [
            'party_type' => 'cash_customer',
            'party_id' => null,
            'walk_in_name' => 'أحمد النقدي',
            'walk_in_phone' => '0501234567',
            'walk_in_identity_number' => '1012345678',
            'walk_in_nationality_country_id' => $this->nationalityId(),
            'invoice_date' => now()->toDateString(),
            'payment_timing' => 'immediate',
            'cash_account_id' => $cashAccountId,
            'tax_mode' => 'no_tax',
            'lines' => [[
                'category_id' => $categoryId,
                'name' => 'قطعة اختبار',
                'warehouse_id' => $warehouseId,
                'weight_g' => 10,
                'cost' => 100,
                'condition' => 'used',
            ]],
        ];
    }
}
