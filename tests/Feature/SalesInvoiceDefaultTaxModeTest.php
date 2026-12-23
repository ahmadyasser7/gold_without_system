<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesInvoiceDefaultTaxModeTest extends TestCase
{
    use RefreshDatabase;

    private function createPageHtml(): string
    {
        return $this->withViewErrors([])->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->get(route('sales-invoices.create'))
            ->assertOk()
            ->getContent();
    }

    public function test_default_tax_mode_is_exclusive_when_the_workspace_has_no_preference(): void
    {
        $this->assertMatchesRegularExpression('#id="summary-tax-mode" value="exclusive"#', $this->createPageHtml());
    }

    public function test_workspace_can_default_new_sales_invoices_to_inclusive_tax(): void
    {
        Setting::current()->update(['sales_default_tax_mode' => 'inclusive']);

        $this->assertMatchesRegularExpression('#id="summary-tax-mode" value="inclusive"#', $this->createPageHtml());
    }

    public function test_an_unknown_saved_value_falls_back_to_exclusive(): void
    {
        Setting::current()->update(['sales_default_tax_mode' => 'weird']);

        $this->assertMatchesRegularExpression('#id="summary-tax-mode" value="exclusive"#', $this->createPageHtml());
    }

    public function test_saving_without_any_piece_returns_a_clear_arabic_message(): void
    {
        $response = $this->withViewErrors([])->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->post(route('sales-invoices.store'), [
                'customer_type' => 'walk_in', 'walk_in_name' => 'عميل', 'tax_mode' => 'inclusive',
            ]);

        $response->assertSessionHasErrors(['lines' => 'أضف قطعة واحدة على الأقل للفاتورة قبل الحفظ.']);
    }
}
