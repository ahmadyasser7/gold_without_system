<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashCustomerPurchaseInvoiceTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\UsesNationality;

    public function test_purchase_can_be_saved_with_cash_customer_details(): void
    {
        [$category, $warehouse, $cashAccount] = $this->formDependencies();

        $response = $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->post(route('purchase-invoices.store'), $this->payload(
                $category->id,
                $warehouse->id,
                $cashAccount->id,
            ));

        $invoice = PurchaseInvoice::latest('id')->firstOrFail();

        $response->assertRedirect(route('purchase-invoices.index'));
        $this->assertSame('customer', $invoice->party_type);
        $this->assertNull($invoice->customer_id);
        $this->assertNull($invoice->supplier_id);
        $this->assertSame('أحمد النقدي', $invoice->walk_in_name);
        $this->assertSame('0501234567', $invoice->walk_in_phone);
        $this->assertSame('immediate', $invoice->payment_timing);
        $this->assertSame('أحمد النقدي', $invoice->partyName());
        $this->assertDatabaseCount('purchase_invoice_lines', 1);
        $this->assertSame('VS1', $invoice->lines()->firstOrFail()->purity);
        $this->assertSame('D', $invoice->lines()->firstOrFail()->color);
    }

    public function test_cash_customer_purchase_cannot_be_deferred(): void
    {
        [$category, $warehouse, $cashAccount] = $this->formDependencies();
        $payload = $this->payload($category->id, $warehouse->id, $cashAccount->id);
        $payload['payment_timing'] = 'deferred';
        $payload['cash_account_id'] = null;

        $response = $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->from(route('purchase-invoices.create'))
            ->post(route('purchase-invoices.store'), $payload);

        $response->assertRedirect(route('purchase-invoices.create'));
        $response->assertSessionHasErrors('payment_timing');
        $this->assertDatabaseCount('purchase_invoices', 0);
    }

    public function test_cash_customer_name_is_required(): void
    {
        [$category, $warehouse, $cashAccount] = $this->formDependencies();
        $payload = $this->payload($category->id, $warehouse->id, $cashAccount->id);
        $payload['walk_in_name'] = '';

        $response = $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->from(route('purchase-invoices.create'))
            ->post(route('purchase-invoices.store'), $payload);

        $response->assertRedirect(route('purchase-invoices.create'));
        $response->assertSessionHasErrors('walk_in_name');
        $this->assertDatabaseCount('purchase_invoices', 0);
    }

    public function test_arabic_and_persian_digits_are_converted_before_saving_purchase_lines(): void
    {
        [$category, $warehouse, $cashAccount] = $this->formDependencies();
        $payload = $this->payload($category->id, $warehouse->id, $cashAccount->id);
        $payload['walk_in_phone'] = '٠٥۰١٢٣٤٥٦٧';
        $payload['lines'][0] = array_merge($payload['lines'][0], [
            'extra_number' => '١٢۳',
            'model_number' => 'M-٤۵',
            'karat' => '٢١',
            'weight_g' => '١٠.٥',
            'cost' => '١٠٠.٥٠',
            'sell_price' => '۲۵۰',
            'card_price' => '۲۵۰',
            'description' => 'قطعة رقم ٧',
        ]);

        $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->post(route('purchase-invoices.store'), $payload)
            ->assertRedirect(route('purchase-invoices.index'));

        $invoice = PurchaseInvoice::latest('id')->firstOrFail();
        $line = $invoice->lines()->firstOrFail();

        $this->assertSame('0501234567', $invoice->walk_in_phone);
        $this->assertSame('123', $line->extra_number);
        $this->assertSame('M-45', $line->model_number);
        $this->assertSame('21', $line->karat);
        $this->assertSame('10.500', $line->weight_g);
        $this->assertSame('100.50', $line->cost);
        $this->assertSame('250.00', $line->sell_price);
        $this->assertSame('250.00', $line->card_price);
        $this->assertSame('قطعة رقم 7', $line->description);
    }

    private function formDependencies(): array
    {
        $category = ProductCategory::create([
            'name' => 'ذهب',
            'code_prefix' => 'G',
            'is_active' => true,
        ]);
        $warehouse = Warehouse::create([
            'name' => 'المخزن الرئيسي',
            'code' => '01',
            'type' => 'inventory',
        ]);
        $cashAccount = CashAccount::create([
            'name' => 'الصندوق الرئيسي',
            'type' => 'cash',
            'opening_balance' => 1000,
            'is_active' => true,
        ]);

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
                'purity' => 'VS1',
                'color' => 'D',
                'weight_g' => 10,
                'cost' => 100,
                'condition' => 'used',
            ]],
        ];
    }
}
