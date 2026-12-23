<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\UsesNationality;
use Tests\TestCase;

/**
 * هوية العميل النقدي بفاتورة الشراء وسند الشراء: رقم الهوية والجنسية إلزاميان، وتاريخ الميلاد اختياري.
 */
class CashCustomerIdentityTest extends TestCase
{
    use RefreshDatabase;
    use UsesNationality;

    public function test_cash_customer_invoice_requires_identity_number_and_nationality(): void
    {
        $payload = $this->invoicePayload();
        unset($payload['walk_in_identity_number'], $payload['walk_in_nationality_country_id']);

        $this->postInvoice($payload)->assertSessionHasErrors(['walk_in_identity_number', 'walk_in_nationality_country_id']);

        $this->assertDatabaseCount('purchase_invoices', 0);
    }

    public function test_birth_date_is_optional_and_saved_when_given(): void
    {
        $this->postInvoice($this->invoicePayload())->assertSessionHasNoErrors();
        $this->assertNull(PurchaseInvoice::firstOrFail()->walk_in_birth_date);

        $this->postInvoice($this->invoicePayload(['walk_in_birth_date' => '1990-05-17', 'walk_in_identity_number' => '٢٠٢٣٤٥٦٧٨٩']))->assertSessionHasNoErrors();

        $invoice = PurchaseInvoice::latest('id')->firstOrFail();
        $this->assertSame('1990-05-17', $invoice->walk_in_birth_date->toDateString());
        $this->assertSame('2023456789', $invoice->walk_in_identity_number);
        $this->assertSame($this->nationalityId(), (int) $invoice->walk_in_nationality_country_id);
    }

    public function test_a_future_birth_date_or_unknown_country_is_rejected(): void
    {
        $this->postInvoice($this->invoicePayload(['walk_in_birth_date' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('walk_in_birth_date');
        $this->postInvoice($this->invoicePayload(['walk_in_nationality_country_id' => 999999]))
            ->assertSessionHasErrors('walk_in_nationality_country_id');

        $this->assertDatabaseCount('purchase_invoices', 0);
    }

    public function test_create_and_show_pages_render_the_identity_fields(): void
    {
        $this->actingAsAdminAccount();

        $this->get(route('purchase-invoices.create'))
            ->assertOk()
            ->assertSee('walk_in_identity_number', false)
            ->assertSee('walk_in_birth_date', false);

        $this->postInvoice($this->invoicePayload(['walk_in_birth_date' => '1990-05-17']));
        $invoice = PurchaseInvoice::firstOrFail();

        $this->actingAsAdminAccount();
        $this->get(route('purchase-invoices.show', $invoice))
            ->assertOk()
            ->assertSee('1012345678')
            ->assertSee('السعودية')
            ->assertSee('1990/05/17');
        $this->get(route('purchase-invoices.edit', $invoice))->assertOk()->assertSee('1012345678');
    }

    public function test_voucher_requires_nationality_and_stores_birth_date(): void
    {
        Storage::fake('local');
        $this->asEmployee();
        [$category, $warehouse] = $this->catalog();

        $payload = [
            'customer_type' => 'cash', 'customer_name' => 'محمد النقدي', 'customer_phone' => '0501234567',
            'customer_id_number' => '1012345678', 'voucher_date' => '2026-09-19',
            'lines' => [[
                'category_id' => $category->id, 'warehouse_id' => $warehouse->id, 'weight_g' => 5, 'cost' => 100,
                'condition' => 'used', 'description' => 'خاتم', 'images' => [UploadedFile::fake()->image('r.jpg')],
            ]],
            'id_images' => [UploadedFile::fake()->image('id.jpg', 600, 380)],
        ];

        $this->post(route('purchase-vouchers.store'), $payload)->assertSessionHasErrors('customer_nationality_country_id');
        $this->assertDatabaseCount('purchase_vouchers', 0);

        $payload['customer_nationality_country_id'] = $this->nationalityId();
        $payload['customer_birth_date'] = '1985-01-02';
        $payload['lines'][0]['images'] = [UploadedFile::fake()->image('r2.jpg')];
        $payload['id_images'] = [UploadedFile::fake()->image('id2.jpg', 600, 380)];
        $this->post(route('purchase-vouchers.store'), $payload)->assertSessionHasNoErrors();

        $voucher = \App\Models\PurchaseVoucher::firstOrFail();
        $this->assertSame('1985-01-02', $voucher->customer_birth_date->toDateString());
        $this->assertSame('السعودية', $voucher->nationality->country_name_ar);

        $this->actingAsAdminAccount();
        $this->get(route('purchase-vouchers.create'))->assertOk()->assertSee('customer_nationality_country_id', false);
        $this->get(route('purchase-vouchers.edit', $voucher))->assertOk()->assertSee('1985-01-02');
    }

    private function actingAsAdminAccount(): static
    {
        $account = \App\Models\Account::create([
            'name' => 'مدير', 'email' => 'id-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        $account->workspaces()->attach(\App\Support\CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account);
    }

    private function asEmployee(): static
    {
        return $this->withoutMiddleware([
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\ResolveWorkspace::class,
            \App\Http\Middleware\EnsureSubscriptionActive::class,
            \App\Http\Middleware\CheckPagePermission::class,
        ])->actingAs(Employee::factory()->create());
    }

    private function postInvoice(array $payload)
    {
        return $this->asEmployee()
            ->from(route('purchase-invoices.create'))
            ->post(route('purchase-invoices.store'), $payload);
    }

    private function catalog(): array
    {
        $category = ProductCategory::firstOrCreate(['code_prefix' => 'RG'], ['name' => 'خواتم', 'is_active' => true]);
        $warehouse = Warehouse::firstOrCreate(['code' => 'W1'], ['name' => 'المخزن', 'type' => 'inventory']);

        return [$category, $warehouse];
    }

    private function invoicePayload(array $overrides = []): array
    {
        [$category, $warehouse] = $this->catalog();
        $cash = CashAccount::firstOrCreate(['name' => 'الصندوق'], ['type' => 'cash', 'opening_balance' => 1000, 'is_active' => true]);

        return array_merge([
            'party_type' => 'cash_customer', 'party_id' => null, 'walk_in_name' => 'أحمد النقدي', 'walk_in_phone' => '0501234567',
            'walk_in_identity_number' => '1012345678', 'walk_in_nationality_country_id' => $this->nationalityId(),
            'invoice_date' => now()->toDateString(), 'payment_timing' => 'immediate', 'cash_account_id' => $cash->id, 'tax_mode' => 'no_tax',
            'lines' => [[
                'category_id' => $category->id, 'name' => 'قطعة', 'warehouse_id' => $warehouse->id,
                'weight_g' => 10, 'cost' => 100, 'condition' => 'used',
            ]],
        ], $overrides);
    }
}
