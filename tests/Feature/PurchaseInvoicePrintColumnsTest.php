<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * طباعة فاتورة الشراء: عمود «البيان» يعرض الملاحظات، وعمود «مواصفات القطعة» صار «الوزن» بوزن الصنف.
 */
class PurchaseInvoicePrintColumnsTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\UsesNationality;

    private function invoice(array $over = [], array $lineOver = []): PurchaseInvoice
    {
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'المخزن الرئيسي', 'code' => '01', 'type' => 'inventory']);
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 1000, 'is_active' => true]);

        $this->withoutMiddleware()->actingAs(Employee::factory()->create())->post(route('purchase-invoices.store'), array_replace([
            'party_type' => 'cash_customer', 'party_id' => null, 'walk_in_name' => 'أحمد', 'walk_in_phone' => '0501234567',
            'walk_in_identity_number' => '1012345678', 'walk_in_nationality_country_id' => $this->nationalityId(),
            'invoice_date' => now()->toDateString(), 'payment_timing' => 'immediate', 'cash_account_id' => $cash->id,
            'tax_mode' => 'no_tax', 'notes' => 'دفعة شهر نوفمبر — ذهب مكسور',
            'lines' => [array_replace([
                'category_id' => $category->id, 'name' => 'خاتم', 'warehouse_id' => $warehouse->id,
                'purity' => 'VS1', 'color' => 'D', 'weight_g' => 12.5, 'cost' => 100, 'condition' => 'used',
            ], $lineOver)],
        ], $over))->assertSessionHasNoErrors();

        $invoice = PurchaseInvoice::latest('id')->firstOrFail();
        $invoice->update(['invoice_no' => 'PI-2026-000001']); // الرقم يُعطى عند الترحيل؛ الطباعة تحتاجه

        return $invoice;
    }

    private function printHtml(PurchaseInvoice $invoice): string
    {
        // withoutMiddleware() في طلب الحفظ يبقى فعّالًا لبقية الاختبار وكان يعطّل ربط النموذج بالمسار (فتصل الطباعة بنموذج فارغ).
        $this->withMiddleware();
        $account = Account::create(['name' => 'مدير', 'email' => 'pp-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account)->get(route('purchase-invoices.print', $invoice))->assertOk()->getContent();
    }

    public function test_the_specs_column_is_now_the_weight_and_notes_fill_the_statement_column(): void
    {
        $html = $this->printHtml($this->invoice());

        $this->assertStringNotContainsString('مواصفات القطعة', $html);
        $this->assertMatchesRegularExpression('#<th>البيان</th><th>الوزن</th>#u', $html);
        $this->assertMatchesRegularExpression('#class="description-cell">دفعة شهر نوفمبر — ذهب مكسور</td><td class="number-cell">12\.50</td>#u', $html);
        // الملاحظات ظهرت في العمود فلا تتكرر في الصندوق السفلي
        $this->assertStringNotContainsString('<strong>ملاحظات:</strong>', $html);
    }

    public function test_a_line_description_wins_and_without_notes_the_item_name_stays(): void
    {
        $withDescription = $this->printHtml($this->invoice([], ['description' => 'خاتم سوليتير']));
        $this->assertMatchesRegularExpression('#class="description-cell">خاتم سوليتير</td><td class="number-cell">12\.50</td>#u', $withDescription);
    }

    public function test_without_any_notes_the_old_item_name_is_kept(): void
    {
        $html = $this->printHtml($this->invoice(['notes' => null]));

        $this->assertMatchesRegularExpression('#class="description-cell">خاتم</td><td class="number-cell">12\.50</td>#u', $html);
    }
}
