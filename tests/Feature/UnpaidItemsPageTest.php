<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\ArabicSearch;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * «قطع مستحقة الدفع»: جدول واحد متصل بعمود إجراءات، مع بحث ذكي (تطبيع عربي، كلمات متعددة، مشغّلات مبلغ) وفلاتر.
 */
class UnpaidItemsPageTest extends TestCase
{
    use RefreshDatabase;

    private ProductCategory $rings;
    private ProductCategory $necklaces;
    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        // مجموعة حسابات الموردين لازمة لإنشاء المورد (فتح حسابه تلقائيًا).
        \App\Models\AccountingAccount::create(['code' => '2201', 'name_ar' => 'الموردون', 'account_type' => 'liability', 'normal_balance' => 'credit',
            'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);
        $this->rings = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'RG', 'is_active' => true]);
        $this->necklaces = ProductCategory::create(['name' => 'قلائد', 'code_prefix' => 'NK', 'is_active' => true]);
        $this->warehouse = Warehouse::create(['name' => 'مخزن', 'code' => 'UW1', 'type' => 'inventory']);
    }

    private function consign(string $partyType, $party, string $code, string $name, float $cost, ProductCategory $category, string $payout = 'unpaid'): JewelryItem
    {
        $item = JewelryItem::create([
            'item_code' => $code, 'category_id' => $category->id, 'warehouse_id' => $this->warehouse->id, 'name' => $name,
            'cost' => $cost, 'sell_price' => $cost * 2, 'status' => 'sold', 'payout_status' => $payout, 'condition' => 'new', 'karat' => '18', 'weight_g' => 4,
        ]);
        $voucher = OfferVoucher::create([
            'voucher_no' => 'OV-'.$code, 'party_type' => $partyType, 'customer_id' => $partyType === 'customer' ? $party->id : null,
            'supplier_id' => $partyType === 'supplier' ? $party->id : null, 'voucher_date' => now()->subDays(3)->toDateString(),
            'payment_timing' => 'deferred', 'subtotal' => $cost, 'status' => 'posted', 'posted_at' => now()->subDays(3),
        ]);
        $line = $voucher->lines()->create([
            'jewelry_item_id' => $item->id, 'category_id' => $category->id, 'warehouse_id' => $this->warehouse->id, 'name' => $name,
            'weight_g' => 4, 'cost' => $cost, 'condition' => 'new',
        ]);
        $item->update(['offer_voucher_line_id' => $line->id]);

        return $item;
    }

    private function seedParties(): void
    {
        $ahmad = Customer::create(['name' => 'أحمد العتيبي', 'phone' => '0500000011']);
        $sara = Customer::create(['name' => 'سارة القحطاني', 'phone' => '0500000012']);
        $noor = Supplier::create(['name' => 'مورد النور', 'phone' => '0500000013']);

        $this->consign('customer', $ahmad, 'RG-001', 'خاتم سوليتير', 1000, $this->rings);
        $this->consign('customer', $ahmad, 'RG-002', 'خاتم ألماس كبير', 6000, $this->rings);
        $this->consign('supplier', $noor, 'NK-001', 'قلادة لؤلؤ', 3000, $this->necklaces);
        $this->consign('customer', $sara, 'RG-003', 'خاتم بسيط', 500, $this->rings, 'partial');
    }

    private function open(array $query = [])
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'unpaid-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account)->get(route('unpaid-items.index', $query))->assertOk();
    }

    public function test_arabic_search_helper_normalizes_and_parses_amount_operators(): void
    {
        $this->assertSame(ArabicSearch::normalize('أحمد'), ArabicSearch::normalize('احمد'));
        $this->assertSame(ArabicSearch::normalize('ساعة'), ArabicSearch::normalize('ساعه'));
        $this->assertSame('100', ArabicSearch::normalize('١٠٠'));
        $parsed = ArabicSearch::parse('خاتم >5000 <9000');
        $this->assertSame(['خاتم'], $parsed['terms']);
        $this->assertSame(5000.0, $parsed['min']);
        $this->assertSame(9000.0, $parsed['max']);
    }

    public function test_items_render_in_one_connected_table_with_an_actions_column(): void
    {
        $this->seedParties();
        $html = $this->open()->getContent();

        $this->assertSame(1, substr_count($html, '<table'), 'one connected table, not a table per party');
        $this->assertStringContainsString('الإجراءات', $html);
        $this->assertSame(4, substr_count($html, 'صرف القطعة</a>') + substr_count($html, 'صرف القطعة'), 'one row action per item');
        foreach (['RG-001', 'RG-002', 'NK-001', 'RG-003', 'أحمد العتيبي', 'مورد النور'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertStringContainsString('بحث ذكي', $html);
    }

    public function test_smart_search_matches_arabic_variants_and_multiple_words(): void
    {
        $this->seedParties();

        $html = $this->open(['q' => 'احمد'])->getContent();   // بدون همزة
        $this->assertStringContainsString('RG-001', $html);
        $this->assertStringNotContainsString('NK-001', $html);

        $html = $this->open(['q' => 'خاتم احمد'])->getContent(); // كلمتان
        $this->assertStringContainsString('RG-002', $html);
        $this->assertStringNotContainsString('RG-003', $html);

        $html = $this->open(['q' => 'قلاده'])->getContent();   // ة ← ه
        $this->assertStringContainsString('NK-001', $html);
        $this->assertStringNotContainsString('RG-001', $html);

        $html = $this->open(['q' => 'ov-rg-003'])->getContent(); // رقم السند
        $this->assertStringContainsString('RG-003', $html);
        $this->assertStringNotContainsString('RG-002', $html);
    }

    public function test_amount_operators_and_filters_narrow_the_table_and_the_totals(): void
    {
        $this->seedParties();

        $html = $this->open(['q' => '>2500'])->getContent();
        $this->assertStringContainsString('RG-002', $html);
        $this->assertStringContainsString('NK-001', $html);
        $this->assertStringNotContainsString('RG-001', $html);

        $html = $this->open(['party_type' => 'supplier'])->getContent();
        $this->assertStringContainsString('NK-001', $html);
        $this->assertStringNotContainsString('RG-001', $html);

        $html = $this->open(['payout_status' => 'partial'])->getContent();
        $this->assertStringContainsString('RG-003', $html);
        $this->assertStringNotContainsString('RG-001', $html);

        $html = $this->open(['category_id' => $this->necklaces->id])->getContent();
        $this->assertStringContainsString('NK-001', $html);
        $this->assertStringNotContainsString('RG-002', $html);

        $html = $this->open(['min' => 900, 'max' => 3100])->getContent();
        $this->assertStringContainsString('RG-001', $html);
        $this->assertStringContainsString('NK-001', $html);
        $this->assertStringNotContainsString('RG-002', $html);   // 6000
        $this->assertStringNotContainsString('RG-003', $html);   // 500

        // إجمالي الملخص يعكس التصفية (1000 + 6000 = 7000 لأحمد)
        $html = $this->open(['party' => 'customer-'.Customer::where('name', 'أحمد العتيبي')->value('id')])->getContent();
        $this->assertStringContainsString('7,000.00', $html);
        $this->assertStringNotContainsString('NK-001', $html);
    }

    public function test_no_match_shows_an_empty_state_and_pagination_works(): void
    {
        $this->seedParties();
        $this->assertStringContainsString('لا توجد قطع مطابقة لهذه التصفية', $this->open(['q' => 'لاتوجد-كلمة'])->getContent());

        $bulk = Customer::create(['name' => 'عميل كثير القطع', 'phone' => '0500000099']);
        for ($i = 1; $i <= 27; $i++) {
            $this->consign('customer', $bulk, sprintf('BK-%03d', $i), 'قطعة '.$i, 100 + $i, $this->rings);
        }
        $page1 = $this->open(['q' => 'BK-', 'per_page' => 25, 'sort' => 'code'])->getContent();
        $this->assertStringContainsString('BK-001', $page1);
        $this->assertStringNotContainsString('BK-027', $page1);
        $page2 = $this->open(['q' => 'BK-', 'per_page' => 25, 'sort' => 'code', 'page' => 2])->getContent();
        $this->assertStringContainsString('BK-027', $page2);
        $this->assertStringNotContainsString('BK-001', $page2);
    }
}
