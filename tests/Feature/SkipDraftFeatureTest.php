<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\OfferReturn;
use App\Models\OfferVoucher;
use App\Models\PriceQuote;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use App\Support\DocumentEditFeatures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * المميزات › «تخطي المسودة» (قرار المالك 2026-12-30): مفتاح لكل نوع مستند (بيع/شراء/عروض أسعار/سندات عرض ومرتجعاتها)،
 * معطّل افتراضيًا. عند تفعيله «حفظ» يرحّل مباشرة لمن يملك صلاحية الترحيل؛ تعذّر الترحيل يُبقي المسودة.
 */
class SkipDraftFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const KEYS = [
        'skip_draft_sales_invoice', 'skip_draft_sales_return', 'skip_draft_price_quote', 'skip_draft_quotation_return',
        'skip_draft_purchase_invoice', 'skip_draft_purchase_return', 'skip_draft_offer_voucher', 'skip_draft_offer_return',
    ];

    public function test_every_skip_draft_switch_is_off_by_default(): void
    {
        $this->admin();
        $all = DocumentEditFeatures::all();

        foreach (self::KEYS as $key) {
            $this->assertFalse($all[$key], $key.' must default to off');
            $this->assertFalse(DocumentEditFeatures::skipDraft(substr($key, strlen('skip_draft_'))), $key);
        }
    }

    public function test_features_page_lists_the_switches_and_saves_them(): void
    {
        $this->admin();

        $html = $this->get(route('settings.features'))->assertOk()->getContent();
        $this->assertTrue(str_contains($html, 'data-testid="skip-draft-features"'));
        foreach (self::KEYS as $key) {
            $this->assertTrue(str_contains($html, 'name="'.$key.'"'), 'classic page misses '.$key);
        }

        $this->put(route('settings.features.update'), ['skip_draft_sales_invoice' => '1'])->assertSessionHasNoErrors();
        $all = DocumentEditFeatures::all();
        $this->assertTrue($all['skip_draft_sales_invoice']);
        $this->assertFalse($all['skip_draft_purchase_invoice']);
        $this->assertTrue($all['purchase_posted_edit'], 'other features keep their values');

        $v2 = $this->withUnencryptedCookie('ui_version', 'v2')->get(route('settings.features'))->assertOk()->getContent();
        $this->assertTrue(str_contains($v2, 'data-testid="skip-draft-features"'));
        $this->assertTrue(str_contains($v2, 'name="skip_draft_sales_invoice"'));
    }

    public function test_sales_invoice_save_posts_directly_only_when_enabled(): void
    {
        $category = $this->noStockWorkspace();
        $payload = $this->invoicePayload($category);

        $this->post(route('sales-invoices.store'), $payload)->assertSessionHasNoErrors();
        $this->assertSame('draft', SalesInvoice::latest('id')->firstOrFail()->status, 'off by default: plain save keeps a draft');

        DocumentEditFeatures::save(['skip_draft_sales_invoice' => true]);
        $this->post(route('sales-invoices.store'), $payload)->assertSessionHasNoErrors();
        $this->assertSame('posted', SalesInvoice::latest('id')->firstOrFail()->status);

        // تعديل مسودة قائمة يرحّلها أيضًا.
        $draft = SalesInvoice::where('status', 'draft')->firstOrFail();
        $this->put(route('sales-invoices.update', $draft), $payload)->assertSessionHasNoErrors();
        $this->assertSame('posted', $draft->fresh()->status);
    }

    public function test_employee_without_post_permission_still_saves_a_draft(): void
    {
        $category = $this->noStockWorkspace();
        DocumentEditFeatures::save(['skip_draft_sales_invoice' => true]);

        $account = Account::create(['name' => 'بائع', 'email' => 'sd-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'sales_invoices', 'actions' => ['view', 'create', 'edit']]);
        $this->actingAs($account);
        \App\Support\CurrentEmployee::set($employee);

        $this->assertFalse(DocumentEditFeatures::skipDraft('sales_invoice'), 'no post permission: save stays a draft');

        EmployeePagePermission::where('employee_id', $employee->id)->update(['actions' => ['view', 'create', 'edit', 'post']]);
        app()->forgetInstance(\App\Services\PagePermissionService::class);
        \App\Support\CurrentEmployee::set($employee->fresh());
        $this->assertTrue(DocumentEditFeatures::skipDraft('sales_invoice'), 'with post permission it posts directly');
    }

    public function test_price_quote_save_marks_it_posted_when_enabled(): void
    {
        $category = $this->noStockWorkspace();
        $payload = [
            'customer_type' => 'walk_in', 'payment_method' => 'cash', 'walk_in_name' => 'مشتري', 'walk_in_phone' => '0500000001',
            'walk_in_identity_type' => 'national_id', 'walk_in_identity_number' => '1000000000',
            'lines' => [['product_category_id' => $category->id, 'weight_g' => 10, 'sale_price' => 5000, 'gold_price_per_gram' => 400]],
        ];

        $this->post(route('price-quotes.store'), $payload)->assertSessionHasNoErrors();
        $this->assertNull(PriceQuote::latest('id')->firstOrFail()->posted_at);

        DocumentEditFeatures::save(['skip_draft_price_quote' => true]);
        $this->post(route('price-quotes.store'), $payload)->assertSessionHasNoErrors();
        $this->assertNotNull(PriceQuote::latest('id')->firstOrFail()->posted_at);
    }

    public function test_offer_return_draft_update_posts_when_enabled(): void
    {
        $this->admin();
        $d = $this->offerDeps();
        $voucher = $this->postedVoucher($d);
        $line = $voucher->lines->first();
        $return = OfferReturn::create(['return_no' => OfferReturn::nextNumber(), 'offer_voucher_id' => $voucher->id, 'return_date' => now()->toDateString(), 'status' => 'draft']);
        $return->lines()->create(['offer_voucher_line_id' => $line->id, 'jewelry_item_id' => $line->jewelry_item_id, 'line_type' => 'serialized', 'reason' => 'انتهت مدة العرض']);
        $payload = ['party_type' => 'supplier', 'party_id' => $d['supplier']->id, 'return_date' => now()->toDateString(), 'line_ids' => [$line->id], 'reasons' => [$line->id => 'انتهت مدة العرض']];

        $this->put(route('offer-returns.update', $return), $payload)->assertSessionHasNoErrors();
        $this->assertSame('draft', $return->fresh()->status);

        DocumentEditFeatures::save(['skip_draft_offer_return' => true]);
        $this->put(route('offer-returns.update', $return), $payload)->assertSessionHasNoErrors();
        $this->assertSame('posted', $return->fresh()->status, (string) session('error'));
    }

    private function admin(): Account
    {
        $a = Account::create(['name' => 'مدير', 'email' => 'sd-'.str()->uuid().'@example.test', 'password' => 'password']);
        $a->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $a->id, 'is_admin' => true]);
        $this->actingAs($a);

        return $a;
    }

    /** مساحة «وزن بدون مخزون» بشجرة الحسابات الافتراضية (الترحيل يعمل)، وتصنيف وزن. */
    private function noStockWorkspace(): ProductCategory
    {
        $admin = Account::create(['name' => 'مدير', 'email' => 'sd-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $admin->id, 'is_admin' => true]);
        $admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($admin)
            ->post(route('workspaces.store'), ['name' => 'فرع تخطي المسودة', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])
            ->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع تخطي المسودة')->firstOrFail());

        return ProductCategory::create(['name' => 'عيار 21', 'code_prefix' => 'SD', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
    }

    private function invoicePayload(ProductCategory $category): array
    {
        $cash = CashAccount::create([
            'name' => 'صندوق تخطي المسودة', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true,
            'ledger_account_id' => AccountingAccount::where('code', 'like', '1207%')->where('is_group', false)->value('id'),
        ]);

        return [
            'payment_method' => 'cash', 'cash_account_id' => $cash->id,
            'customer_type' => 'walk_in', 'walk_in_name' => 'مشتري', 'walk_in_phone' => '0500000000',
            'tax_mode' => 'inclusive',
            'lines' => [['line_type' => 'weight_pool', 'product_category_id' => $category->id, 'weight_g' => 10, 'sale_price' => 5000, 'gold_price_per_gram' => 400]],
        ];
    }

    private function acc(string $code, string $name, string $type, string $normal, bool $group = false): AccountingAccount
    {
        return AccountingAccount::firstOrCreate(['code' => $code], ['name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normal, 'is_group' => $group, 'is_active' => true]);
    }

    private function offerDeps(): array
    {
        $this->acc('2201', 'الموردون', 'liability', 'credit', true);
        $this->acc('2203', 'دائنون', 'liability', 'credit', true);
        $wh = Warehouse::create([
            'name' => 'مستودع العرض', 'code' => 'SW', 'type' => 'offer',
            'offer_holding_account_id' => $this->acc('12010001', 'سجل الأمانات', 'asset', 'debit')->id,
            'offer_liability_customer_account_id' => $this->acc('22080001', 'أمانات عملاء', 'liability', 'credit')->id,
            'offer_liability_supplier_account_id' => $this->acc('22080002', 'أمانات موردين', 'liability', 'credit')->id,
        ]);

        return [
            'cat' => ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]),
            'wh' => $wh,
            'supplier' => Supplier::create(['number' => 9101, 'name' => 'مورد العرض']),
            'customer' => Customer::create(['number' => 7101, 'name' => 'عميل العرض', 'phone' => '0500000002']),
        ];
    }

    private function postedVoucher(array $d): OfferVoucher
    {
        $v = OfferVoucher::create([
            'voucher_no' => OfferVoucher::nextNumber(), 'party_type' => 'supplier', 'supplier_id' => $d['supplier']->id,
            'voucher_date' => now()->toDateString(), 'payment_timing' => 'deferred', 'subtotal' => 5200, 'status' => 'draft',
        ]);
        $v->lines()->create(['category_id' => $d['cat']->id, 'line_type' => 'serialized', 'name' => 'خاتم', 'warehouse_id' => $d['wh']->id, 'karat' => '18', 'weight_g' => 4.25, 'cost' => 5200, 'additional_cost' => 0, 'sell_price' => 6000, 'condition' => 'used']);
        app(\App\Services\PurchaseDocumentPostingService::class)->postOfferVoucher($v->refresh());

        return $v->refresh()->load('lines');
    }
}
