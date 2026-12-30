<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\CardType;
use App\Models\CashAccount;
use App\Models\CategoryWeightBalance;
use App\Models\Customer;
use App\Models\CustomerReservation;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Services\PartyAccountProvisioningService;
use App\Support\CurrentWorkspace;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * معاينة قيد فاتورة البيع (V2) محاكاة بحتة:
 *  (أ) لا تكتب أي صف في أي جدول (لا في الاتصال الافتراضي ولا المركزي)، ولا تُصدر أي استعلام كتابة ولا تفتح معاملة؛
 *  (ب) أسطرها (الحساب/المدين/الدائن بالترتيب) تطابق تمامًا القيد الذي ينتجه الترحيل الفعلي لنفس الفاتورة.
 */
class SalesInvoiceEntryPreviewPureTest extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    private ?Warehouse $goldWarehouse = null;

    private ?ProductCategory $goldCategory = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Account::create(['name' => 'مدير', 'email' => 'pure-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($this->admin)->post(route('workspaces.store'), ['name' => 'فرع قطع', 'sub_kind' => 'pieces', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع قطع')->firstOrFail());
        Setting::current(); // سجل الإعدادات يُنشأ عادةً مع أول تحميل صفحة؛ المعاينة نفسها لا تنشئه (يُختبر منفصلًا)
    }

    // ───────── أدوات ─────────

    private function ledger(string $code, string $name = 'صندوق'): int
    {
        return AccountingAccount::firstOrCreate(['code' => $code], ['name_ar' => $name, 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true])->id;
    }

    private function cash(string $ledgerCode = '12079991', string $name = 'الصندوق'): CashAccount
    {
        return CashAccount::create(['name' => $name, 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true, 'ledger_account_id' => $this->ledger($ledgerCode)]);
    }

    private function item(string $code, string $condition = 'new', float $cost = 100): JewelryItem
    {
        $category = ProductCategory::where('tracking_mode', '!=', 'weight_pool')->first() ?? ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);
        $mk = fn (string $c, string $n, string $ty, string $nb) => AccountingAccount::firstOrCreate(['code' => $c], ['name_ar' => $n, 'account_type' => $ty, 'normal_balance' => $nb, 'is_group' => false, 'is_active' => true]);
        $warehouse = Warehouse::where('code', '01')->first() ?? Warehouse::create([
            'name' => 'المخزن الرئيسي', 'code' => '01', 'type' => 'inventory',
            'inventory_account_id' => $mk('13019992', 'مخزون', 'asset', 'debit')->id,
            'revenue_account_id' => $mk('41019992', 'إيرادات', 'revenue', 'credit')->id,
            'cost_of_sales_account_id' => $mk('51019992', 'تكلفة مبيعات', 'cost_of_sales', 'debit')->id,
        ]);

        return JewelryItem::create([
            'item_code' => $code, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة '.$code, 'cost' => $cost, 'sell_price' => $cost * 1.5, 'status' => 'in_stock', 'condition' => $condition,
        ]);
    }

    private function gold(float $grams = 100, float $cost = 5000): void
    {
        $mk = fn (string $c, string $n, string $ty, string $nb) => AccountingAccount::firstOrCreate(['code' => $c], ['name_ar' => $n, 'account_type' => $ty, 'normal_balance' => $nb, 'is_group' => false, 'is_active' => true]);
        $this->goldWarehouse = Warehouse::create([
            'name' => 'مستودع الذهب', 'code' => 'GW', 'type' => 'inventory',
            'inventory_account_id' => $mk('13019981', 'مخزون الذهب', 'asset', 'debit')->id,
            'revenue_account_id' => $mk('41019981', 'مبيعات الذهب', 'revenue', 'credit')->id,
            'cost_of_sales_account_id' => $mk('51019981', 'تكلفة مبيعات الذهب', 'cost_of_sales', 'debit')->id,
            'manufacturing_revenue_account_id' => $mk('41019982', 'إيراد المصنعية', 'revenue', 'credit')->id,
        ]);
        $this->goldCategory = ProductCategory::create(['name' => 'ذهب عيار 21', 'code_prefix' => 'W21', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
        CategoryWeightBalance::receive($this->goldCategory->id, $this->goldWarehouse->id, CurrentWorkspace::id(), $grams, $cost, ['movement_type' => 'opening_in', 'moved_at' => now()]);
    }

    private function walkIn(array $lines, array $extra = []): array
    {
        // طريقة الدفع إلزامية: نقدي بصندوق الاختبار ما لم يمرّر الاختبار دفعته (يُنشأ الصندوق عند الحاجة فقط).
        $extra += isset($extra['payment_method']) || ($extra['payment_mode'] ?? null) === 'split' ? [] : ['payment_method' => 'cash', 'cash_account_id' => \App\Models\CashAccount::query()->value('id') ?? $this->cash()->id];

        return $extra + [
            'customer_type' => 'walk_in', 'walk_in_name' => 'عميل نقدي', 'walk_in_phone' => '0501234567',
            'tax_mode' => 'exclusive', 'payment_mode' => 'single', 'lines' => $lines,
        ];
    }

    /** عدد صفوف كل جدول في الاتصالين (الافتراضي والمركزي). */
    private function snapshot(): array
    {
        $out = [];
        foreach (array_unique([config('database.default'), 'central']) as $conn) {
            foreach (Schema::connection($conn)->getTableListing() as $table) {
                $out[$conn.'.'.$table] = DB::connection($conn)->table($table)->count();
            }
        }
        ksort($out);

        return $out;
    }

    /** يشغّل المعاينة ويؤكد عدم الكتابة إطلاقًا، ثم يرجع الأسطر كمصفوفة [account_id|null, debit, credit]. */
    private function previewPure(array $payload): array
    {
        $before = $this->snapshot();
        $writes = [];
        $tx = 0;
        $all = 0;
        DB::listen(function ($q) use (&$writes, &$all) {
            $all++;
            if (preg_match('/^\s*(insert|update|delete|replace|create|alter|drop|truncate|savepoint|release)\b/i', $q->sql)) {
                $writes[] = $q->sql;
            }
        });
        Event::listen(TransactionBeginning::class, function () use (&$tx) {
            $tx++;
        });

        $res = $this->actingAs($this->admin)->postJson(route('sales-invoices.entry-preview'), $payload);
        $res->assertOk();

        $this->assertGreaterThan(0, $all, 'مراقب الاستعلامات لا يعمل (لم يلتقط أي استعلام).');
        $this->assertSame([], $writes, 'المعاينة أصدرت استعلام كتابة: '.json_encode($writes, JSON_UNESCAPED_UNICODE));
        $this->assertSame(0, $tx, 'المعاينة فتحت معاملة قاعدة بيانات.');
        $this->assertSame($before, $this->snapshot(), 'تغيّر عدد صفوف جدول واحد على الأقل بسبب المعاينة.');
        $this->assertEquals($res->json('total_debit'), $res->json('total_credit'));
        $this->assertNull($res->json('invoice_no'));

        return collect($res->json('lines'))->map(fn ($l) => [$l['account_id'], round($l['debit'], 2), round($l['credit'], 2)])->all();
    }

    /** يحفظ ويرحّل الفاتورة فعليًا ويرجع أسطر قيدها بنفس الشكل. */
    private function postForReal(array $payload): array
    {
        $this->actingAs($this->admin)->post(route('sales-invoices.store'), $payload + ['post_after_save' => '1'])->assertSessionHasNoErrors();
        $invoice = SalesInvoice::latest('id')->firstOrFail();
        $this->assertSame('posted', $invoice->status, json_encode(session('warning'), JSON_UNESCAPED_UNICODE));
        $entry = AccountingJournalEntry::with('lines')->findOrFail($invoice->journal_entry_id);

        return $entry->lines->sortBy('line_no')->map(fn ($l) => [(int) $l->accounting_account_id, round((float) $l->debit, 2), round((float) $l->credit, 2)])->values()->all();
    }

    /** المعاينة ثم الترحيل الفعلي لنفس الحمولة: أسطر متطابقة (الحساب النائب يُستبدل بحساب العميل المنشأ فعليًا). */
    private function assertPreviewEqualsRealPosting(array $payload, ?int $placeholderResolvedTo = null): array
    {
        $preview = $this->previewPure($payload);
        $real = $this->postForReal($payload);

        $placeholders = array_keys(array_filter($preview, fn ($l) => $l[0] === null));
        if ($placeholders) {
            $this->assertNotNull($placeholderResolvedTo);
            foreach ($placeholders as $i) {
                $this->assertSame($placeholderResolvedTo, $real[$i][0], 'الحساب النائب يجب أن يقابل حساب العميل الذي أنشأه الترحيل.');
                $preview[$i][0] = $real[$i][0];
            }
        }
        $this->assertSame($real, $preview);
        $this->assertGreaterThan(1, count($real));

        return $real;
    }

    // ───────── (أ + ب) حالات الدفع والضريبة ─────────

    public function test_cash_exclusive_tax_matches_real_posting_and_writes_nothing(): void
    {
        $item = $this->item('P-CASH');
        $cash = $this->cash();
        $this->assertPreviewEqualsRealPosting($this->walkIn([['jewelry_item_id' => $item->id, 'unit_price' => 150]], ['payment_method' => 'cash', 'cash_account_id' => $cash->id]));
    }

    public function test_inclusive_and_none_tax_modes_match_real_posting(): void
    {
        $cash = $this->cash();
        foreach (['inclusive', 'none'] as $mode) {
            $item = $this->item('P-'.$mode);
            $this->assertPreviewEqualsRealPosting($this->walkIn([['jewelry_item_id' => $item->id, 'unit_price' => 230]], ['tax_mode' => $mode, 'payment_method' => 'cash', 'cash_account_id' => $cash->id]));
        }
    }

    public function test_used_item_margin_tax_matches_real_posting(): void
    {
        $item = $this->item('P-USED', 'used', 100);
        $cash = $this->cash();
        $this->assertPreviewEqualsRealPosting($this->walkIn([['jewelry_item_id' => $item->id, 'unit_price' => 180]], ['payment_method' => 'cash', 'cash_account_id' => $cash->id]));
    }

    public function test_credit_sale_to_customer_with_existing_ledger_account_matches(): void
    {
        $customer = Customer::create(['name' => 'عميل آجل', 'phone' => '0500000001']);
        app(PartyAccountProvisioningService::class)->customerAccountId($customer);
        $item = $this->item('P-CREDIT');
        $payload = ['customer_type' => 'registered', 'payment_method' => 'credit', 'party_id' => $customer->id, 'tax_mode' => 'exclusive', 'payment_mode' => 'single', 'lines' => [['jewelry_item_id' => $item->id, 'unit_price' => 150]]];
        $real = $this->assertPreviewEqualsRealPosting($payload);
        $this->assertSame($customer->fresh()->accounting_account_id, $real[0][0]);
    }

    public function test_credit_sale_to_customer_without_ledger_account_shows_placeholder_and_creates_no_account(): void
    {
        $customer = Customer::create(['name' => 'عميل جديد', 'phone' => '0500000002']);
        // العملاء الجدد صار لهم حساب 1203 عند الإنشاء؛ نحاكي عميلًا قديمًا (قبل التغيير) بلا حساب مدين.
        $customer->forceFill(['accounting_account_id' => null])->saveQuietly();
        $this->assertNull($customer->accounting_account_id);
        $item = $this->item('P-NEWCUST');
        $payload = ['customer_type' => 'registered', 'payment_method' => 'credit', 'party_id' => $customer->id, 'tax_mode' => 'exclusive', 'payment_mode' => 'single', 'lines' => [['jewelry_item_id' => $item->id, 'unit_price' => 150]]];

        $preview = $this->previewPure($payload);
        $this->assertNull($preview[0][0], 'حساب العميل غير المنشأ يظهر كحساب نائب.');
        $this->assertNull($customer->fresh()->accounting_account_id, 'المعاينة لا تنشئ حساب العميل.');

        $real = $this->postForReal($payload);
        $this->assertNotNull($customer->fresh()->accounting_account_id);
        $this->assertSame($customer->fresh()->accounting_account_id, $real[0][0]);
        $preview[0][0] = $real[0][0];
        $this->assertSame($real, $preview);
    }

    public function test_mixed_payment_with_card_fee_matches_real_posting(): void
    {
        Setting::current()->update(['card_fees_enabled' => true]);
        $feeAccount = AccountingAccount::create(['code' => '51089999', 'name_ar' => 'رسوم بطاقات', 'account_type' => 'expense', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true, 'level' => 4]);
        $card = CardType::create(['name' => 'فيزا', 'fee_percentage' => 2, 'fee_fixed' => 1.5, 'accounting_account_id' => $feeAccount->id, 'is_active' => true]);
        $cash = $this->cash('12079991', 'صندوق 1');
        $bank = $this->cash('12079992', 'بنك');
        $item = $this->item('P-MIX');

        // 150 + ضريبة 15% = 172.50 => نقدًا 72.50 + شبكة 100
        $payload = $this->walkIn([['jewelry_item_id' => $item->id, 'unit_price' => 150]], [
            'payment_mode' => 'split',
            'payment_splits' => [
                ['method' => 'cash', 'cash_account_id' => $cash->id, 'amount' => 72.5],
                ['method' => 'card', 'cash_account_id' => $bank->id, 'card_type_id' => $card->id, 'amount' => 100],
            ],
        ]);
        $real = $this->assertPreviewEqualsRealPosting($payload);
        $this->assertContains($feeAccount->id, array_column($real, 0), 'سطر رسوم البطاقة موجود.');
    }

    public function test_transfer_payment_matches_real_posting(): void
    {
        $bank = $this->cash('12079992', 'بنك');
        $item = $this->item('P-TR');
        $this->assertPreviewEqualsRealPosting($this->walkIn([['jewelry_item_id' => $item->id, 'unit_price' => 150]], ['payment_method' => 'transfer', 'cash_account_id' => $bank->id]));
    }

    public function test_gold_by_weight_lines_with_manufacturing_fee_match_real_posting_and_do_not_touch_the_pool(): void
    {
        $this->gold(100, 5000); // WAC = 50/جم
        $cash = $this->cash();
        $payload = $this->walkIn([[
            'line_type' => 'weight_pool', 'product_category_id' => $this->goldCategory->id, 'warehouse_id' => $this->goldWarehouse->id,
            'weight_g' => 10, 'gold_price_per_gram' => 300, 'manufacturing_fee' => 150,
        ]], ['payment_method' => 'cash', 'cash_account_id' => $cash->id]);

        $preview = $this->previewPure($payload);
        $balance = CategoryWeightBalance::where('product_category_id', $this->goldCategory->id)->firstOrFail();
        $this->assertEqualsWithDelta(100, (float) $balance->weight_grams, 0.0005, 'المعاينة لا تخصم من رصيد الوزن.');

        $real = $this->postForReal($payload);
        $this->assertSame($real, $preview);
        // تكلفة المبيعات = 10 جم × 50 = 500 (WAC وقت الترحيل)
        $this->assertContains(500.0, array_column($real, 1));
    }

    public function test_gold_by_weight_insufficient_balance_is_rejected_like_posting_without_writing(): void
    {
        $this->gold(5, 250);
        $cash = $this->cash();
        $payload = $this->walkIn([[
            'line_type' => 'weight_pool', 'product_category_id' => $this->goldCategory->id, 'warehouse_id' => $this->goldWarehouse->id,
            'weight_g' => 10, 'gold_price_per_gram' => 300, 'manufacturing_fee' => 0,
        ]], ['payment_method' => 'cash', 'cash_account_id' => $cash->id]);

        $before = $this->snapshot();
        $this->actingAs($this->admin)->postJson(route('sales-invoices.entry-preview'), $payload)->assertStatus(422);
        $this->assertSame($before, $this->snapshot());
    }

    public function test_reservation_with_deposit_matches_real_posting(): void
    {
        $item = $this->item('P-RSV');
        $cash = $this->cash();
        $customer = Customer::create(['name' => 'عميل حجز', 'phone' => '0500000003']);
        app(PartyAccountProvisioningService::class)->customerAccountId($customer);
        $reservation = CustomerReservation::create([
            'reservation_no' => 'RSV-PURE', 'customer_id' => $customer->id, 'jewelry_item_id' => $item->id, 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'status' => 'active', 'agreed_price' => 140, 'deposit_amount' => 40, 'deposit_applied' => 0,
            'deposit_refunded' => 0, 'refundable' => true, 'expires_at' => now()->addDays(3),
        ]);

        $payload = [
            'customer_type' => 'registered', 'party_id' => $customer->id, 'tax_mode' => 'exclusive', 'payment_mode' => 'single',
            'customer_reservation_id' => $reservation->id, 'deposit_applied' => 40,
            'payment_method' => 'cash', 'cash_account_id' => $cash->id,
            'lines' => [['jewelry_item_id' => $item->id, 'unit_price' => 140]],
        ];
        $this->assertPreviewEqualsRealPosting($payload);
    }

    public function test_multi_line_multi_warehouse_invoice_matches_real_posting(): void
    {
        $this->gold(100, 5000);
        $a = $this->item('P-M1');
        $b = $this->item('P-M2', 'used', 80);
        $cash = $this->cash();
        $payload = $this->walkIn([
            ['jewelry_item_id' => $a->id, 'unit_price' => 150],
            ['jewelry_item_id' => $b->id, 'unit_price' => 120],
            ['line_type' => 'weight_pool', 'product_category_id' => $this->goldCategory->id, 'warehouse_id' => $this->goldWarehouse->id, 'weight_g' => 7.5, 'gold_price_per_gram' => 280, 'manufacturing_fee' => 90],
        ], ['payment_method' => 'cash', 'cash_account_id' => $cash->id]);
        $this->assertPreviewEqualsRealPosting($payload);
    }

    // ───────── حالات الأخطاء والاستقلال ─────────

    public function test_preview_does_not_create_the_settings_row_when_it_is_missing(): void
    {
        $item = $this->item('P-NOSET');
        $cash = $this->cash();
        Setting::query()->delete();
        $before = $this->snapshot();
        $this->actingAs($this->admin)->postJson(route('sales-invoices.entry-preview'), $this->walkIn([['jewelry_item_id' => $item->id, 'unit_price' => 150]], ['payment_method' => 'cash', 'cash_account_id' => $cash->id]))->assertOk();
        $this->assertSame($before, $this->snapshot());
        $this->assertSame(0, Setting::count());
    }

    public function test_preview_validation_errors_are_422_without_writing(): void
    {
        $before = $this->snapshot();
        $this->actingAs($this->admin)->postJson(route('sales-invoices.entry-preview'), ['customer_type' => 'walk_in', 'tax_mode' => 'exclusive'])->assertStatus(422);
        $this->assertSame($before, $this->snapshot());
    }

    public function test_preview_uses_no_document_number_and_leaves_numbering_untouched(): void
    {
        $item = $this->item('P-NUM');
        $cash = $this->cash();
        $noInv = SalesInvoice::nextNumber();
        $noJe = AccountingJournalEntry::nextNumber();
        $res = $this->actingAs($this->admin)->postJson(route('sales-invoices.entry-preview'), $this->walkIn([['jewelry_item_id' => $item->id, 'unit_price' => 150]], ['payment_method' => 'cash', 'cash_account_id' => $cash->id]))->assertOk();
        $this->assertNull($res->json('invoice_no'));
        $this->assertStringNotContainsString($noInv, (string) $res->json('description'));
        $this->assertSame($noInv, SalesInvoice::nextNumber());
        $this->assertSame($noJe, AccountingJournalEntry::nextNumber());
        // لا يُستهلك حتى المعرّف التلقائي: أول فاتورة فعلية بعدها تأخذ المعرّف التالي مباشرة
        $this->assertSame(0, SalesInvoice::count());
        $this->postForReal($this->walkIn([['jewelry_item_id' => $item->id, 'unit_price' => 150]], ['payment_method' => 'cash', 'cash_account_id' => $cash->id]));
        $this->assertSame(1, (int) SalesInvoice::first()->id);
    }
}
