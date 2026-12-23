<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\Setting;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * فاتورة الشراء: بدل حقل «الصندوق» الوحيد تُختار «طريقة السداد» (نقدًا / تحويل بنكي / بطاقة) ويُعبَّأ الحساب الافتراضي لها.
 */
class PurchaseInvoicePaymentMethodTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\UsesNationality;

    private function deps(): array
    {
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'المخزن الرئيسي', 'code' => '01', 'type' => 'inventory']);
        $cash = CashAccount::create(['name' => 'الصندوق الرئيسي', 'type' => 'cash', 'opening_balance' => 1000, 'is_active' => true]);
        $bank = CashAccount::create(['name' => 'حساب البنك', 'type' => 'bank', 'opening_balance' => 0, 'is_active' => true]);

        return [$category, $warehouse, $cash, $bank];
    }

    private function payload($category, $warehouse, array $over = []): array
    {
        return array_replace([
            'party_type' => 'cash_customer', 'party_id' => null, 'walk_in_name' => 'أحمد', 'walk_in_phone' => '0501234567',
            'walk_in_identity_number' => '1012345678', 'walk_in_nationality_country_id' => $this->nationalityId(),
            'invoice_date' => now()->toDateString(), 'payment_timing' => 'immediate', 'tax_mode' => 'no_tax',
            'lines' => [[
                'category_id' => $category->id, 'name' => 'قطعة', 'warehouse_id' => $warehouse->id,
                'purity' => 'VS1', 'color' => 'D', 'weight_g' => 10, 'cost' => 100, 'condition' => 'used',
            ]],
        ], $over);
    }

    private function store($payload)
    {
        return $this->withoutMiddleware()->actingAs(Employee::factory()->create())->post(route('purchase-invoices.store'), $payload);
    }

    public function test_the_form_asks_for_the_payment_method_and_passes_the_default_accounts(): void
    {
        [, , $cash, $bank] = $this->deps();
        Setting::current()->update(['default_cash_account_id' => $cash->id, 'default_transfer_account_id' => $bank->id]);

        $html = $this->withViewErrors([])->withoutMiddleware()->actingAs(Employee::factory()->create())->get(route('purchase-invoices.create'))->assertOk()->getContent();

        $this->assertStringContainsString('purchase-payment-method-select', $html);
        $this->assertStringContainsString('طريقة السداد', $html);
        // خيارات القائمة تُخزَّن مُرمَّزة داخل الصفحة، فنتحقق من مفاتيح الطرق الثلاث
        foreach (['cash', 'transfer', 'card'] as $method) {
            $this->assertStringContainsString('&quot;id&quot;:&quot;'.$method.'&quot;', $html);
        }
        $this->assertStringContainsString('purchase-cash-account-select', $html);
        // افتراضيات الحساب لكل طريقة تصل للواجهة (القيم نفسها تتبع صلاحيات الموظف، فنتحقق من وصول المتغير)
        $this->assertMatchesRegularExpression('#var paymentDefaults = \{"cash":#', $html);
    }

    public function test_each_payment_method_is_saved_on_an_immediate_invoice(): void
    {
        [$category, $warehouse, $cash, $bank] = $this->deps();

        foreach (['cash' => $cash, 'transfer' => $bank, 'card' => $bank] as $method => $account) {
            $this->store($this->payload($category, $warehouse, ['payment_method' => $method, 'cash_account_id' => $account->id]))->assertSessionHasNoErrors();
            $invoice = PurchaseInvoice::latest('id')->firstOrFail();
            $this->assertSame($method, $invoice->payment_method);
            $this->assertSame($account->id, $invoice->cash_account_id);
        }
    }

    public function test_an_invoice_without_a_method_defaults_to_cash_and_deferred_has_none(): void
    {
        [$category, $warehouse, $cash] = $this->deps();

        $this->store($this->payload($category, $warehouse, ['cash_account_id' => $cash->id]))->assertSessionHasNoErrors();
        $this->assertSame('cash', PurchaseInvoice::latest('id')->firstOrFail()->payment_method);

        // إنشاء المورد يُجهّز حسابه المحاسبي (غير مُهيّأ في بيئة الاختبار)؛ لا يعنينا هنا فنتجاوز أحداثه.
        $supplier = \App\Models\Supplier::withoutEvents(fn () => \App\Models\Supplier::forceCreate(['name' => 'مورد', 'number' => 1, 'workspace_id' => \App\Support\CurrentWorkspace::id()]));
        $this->store($this->payload($category, $warehouse, [
            'party_type' => 'supplier', 'party_id' => $supplier->id, 'payment_timing' => 'deferred', 'payment_method' => 'card',
        ]))->assertSessionHasNoErrors();
        $this->assertNull(PurchaseInvoice::latest('id')->firstOrFail()->payment_method, 'الآجل بلا طريقة سداد');
    }

    public function test_an_unknown_method_is_rejected(): void
    {
        [$category, $warehouse, $cash] = $this->deps();

        $this->store($this->payload($category, $warehouse, ['payment_method' => 'cheque', 'cash_account_id' => $cash->id]))
            ->assertSessionHasErrors('payment_method');
        $this->assertSame(0, PurchaseInvoice::count());
    }
}
