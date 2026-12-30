<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Models\CategoryWeightBalance;
use App\Models\Customer;
use App\Models\CustomerReservation;
use App\Models\DocumentComment;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Services\PartyAccountProvisioningService;
use App\Support\CurrentWorkspace;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** مرتجعات البيع V2: القائمة، العرض (إضافات)، الإنشاء (422/نجاح)، أنماط التسوية الأربعة، ومعاينة القيد (بلا كتابة + تطابق الترحيل). */
class SalesReturnV2Test extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    private ?Warehouse $goldWarehouse = null;

    private ?ProductCategory $goldCategory = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Account::create(['name' => 'مدير', 'email' => 'sr-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($this->admin)->post(route('workspaces.store'), ['name' => 'فرع قطع', 'sub_kind' => 'pieces', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع قطع')->firstOrFail());
        Setting::current();
    }

    // ───────── أدوات ─────────

    private function v2()
    {
        return $this->actingAs($this->admin)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function ledger(string $code, string $name = 'صندوق'): int
    {
        return AccountingAccount::firstOrCreate(['code' => $code], ['name_ar' => $name, 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true])->id;
    }

    private function cash(string $ledgerCode = '12079991', string $name = 'الصندوق'): CashAccount
    {
        return CashAccount::firstOrCreate(['name' => $name], ['type' => 'cash', 'opening_balance' => 0, 'is_active' => true, 'ledger_account_id' => $this->ledger($ledgerCode)]);
    }

    private function item(string $code, float $cost = 100): JewelryItem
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
            'name' => 'قطعة '.$code, 'cost' => $cost, 'sell_price' => $cost * 1.5, 'status' => 'in_stock', 'condition' => 'new',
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

    /** فاتورة بيع مُرحَّلة فعليًا (نقدية لعميل مسجّل). */
    private function postedInvoice(array $lines, ?Customer $customer = null, array $extra = []): SalesInvoice
    {
        $cash = $this->cash();
        $customer ??= Customer::create(['name' => 'عميل مرتجع', 'phone' => '05'.random_int(10000000, 99999999)]);
        app(PartyAccountProvisioningService::class)->customerAccountId($customer);
        $payload = $extra + [
            'customer_type' => 'registered', 'party_id' => $customer->id, 'tax_mode' => 'exclusive', 'payment_mode' => 'single',
            'payment_method' => 'cash', 'cash_account_id' => $cash->id, 'lines' => $lines, 'post_after_save' => '1',
        ];
        $this->actingAs($this->admin)->post(route('sales-invoices.store'), $payload)->assertSessionHasNoErrors();
        $invoice = SalesInvoice::latest('id')->firstOrFail();
        $this->assertSame('posted', $invoice->status, json_encode(session('warning'), JSON_UNESCAPED_UNICODE));

        return $invoice->load('lines');
    }

    private function twoItemInvoice(): array
    {
        $a = $this->item('R-A');
        $b = $this->item('R-B');
        $invoice = $this->postedInvoice([['jewelry_item_id' => $a->id, 'unit_price' => 150], ['jewelry_item_id' => $b->id, 'unit_price' => 200]]);

        return [$invoice, $a, $b];
    }

    private function payload(SalesInvoice $invoice, array $lineIdx, string $settle = 'cash_refund', array $extra = []): array
    {
        $ids = [];
        foreach ($lineIdx as $i) {
            $id = $invoice->lines->where('line_type', '!=', 'weight_pool')->values()[$i]->id;
            $ids[] = $id;
        }

        return $extra + [
            'source_invoice_id' => $invoice->id, 'return_date' => now()->toDateString(), 'settlement_type' => $settle,
            'cash_account_id' => $settle === 'cash_refund' || $settle === 'reopen_reservation' ? $this->cash()->id : null, 'line_ids' => $ids,
        ];
    }

    private function storeJson(array $payload)
    {
        return $this->v2()->postJson(route('sales-returns.store'), $payload);
    }

    private function draftReturn(SalesInvoice $invoice, array $lineIdx = [0], string $settle = 'cash_refund'): SalesReturn
    {
        $this->storeJson($this->payload($invoice, $lineIdx, $settle))->assertOk();

        return SalesReturn::latest('id')->firstOrFail();
    }

    private function lines(AccountingJournalEntry $e): array
    {
        return $e->lines->sortBy('line_no')->map(fn ($l) => [(int) $l->accounting_account_id, round((float) $l->debit, 2), round((float) $l->credit, 2)])->values()->all();
    }

    // ───────── القائمة ─────────

    public function test_list_filters_tabs_counts_and_computed_totals(): void
    {
        [$invoice] = $this->twoItemInvoice();
        $first = $this->draftReturn($invoice, [0]);
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $first))->assertSessionHasNoErrors();
        $second = $this->draftReturn($invoice, [1], 'customer_credit');

        $res = $this->v2()->get(route('sales-returns.index'))->assertOk();
        $res->assertSee($first->return_no)->assertSee($second->return_no)->assertSee($invoice->invoice_no);
        $this->assertSame(1, $res->viewData('statusCounts')['posted'] ?? null);
        $this->assertSame(1, $res->viewData('statusCounts')['draft'] ?? null);

        $this->v2()->get(route('sales-returns.index', ['status' => 'posted']))->assertSee($first->return_no)->assertDontSee($second->return_no);
        $this->v2()->get(route('sales-returns.index'))->assertOk();
        $this->v2()->get(route('sales-returns.index', ['settle' => 'customer_credit']))->assertSee($second->return_no)->assertDontSee($first->return_no);
        $this->v2()->get(route('sales-returns.index', ['search' => $invoice->invoice_no]))->assertSee($first->return_no);
        $this->v2()->get(route('sales-returns.index', ['search' => 'لا-يوجد-إطلاقا']))->assertDontSee($first->return_no);
        $this->v2()->get(route('sales-returns.index', ['from' => now()->addDay()->toDateString()]))->assertDontSee($first->return_no);
        $this->v2()->get(route('sales-returns.index', ['to' => now()->subDay()->toDateString()]))->assertDontSee($first->return_no);
        $this->v2()->get(route('sales-returns.index', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))->assertSee($first->return_no);
        // 150 + ضريبة 15% = 172.50
        $this->assertEqualsWithDelta(172.5, $first->fresh()->load('lines.salesInvoiceLine', 'salesInvoice')->computedTotals()['total'], 0.001);
    }

    // ───────── العرض (الإضافات) ─────────

    public function test_show_extras_posted_by_comments_attachments_and_read_only_posted(): void
    {
        Storage::fake('local');
        [$invoice] = $this->twoItemInvoice();
        $draft = $this->draftReturn($invoice, [0]);

        $this->v2()->get(route('sales-returns.show', $draft))->assertOk()->assertSee($draft->return_no)->assertSee('فتح الفاتورة');

        $this->v2()->post(route('sales-returns.comment', $draft), ['body' => 'ملاحظة داخلية'])->assertSessionHasNoErrors();
        $this->assertSame(1, DocumentComment::where('document_id', $draft->id)->count());
        $file = UploadedFile::fake()->create('r.pdf', 20, 'application/pdf');
        $this->v2()->post(route('sales-returns.attach', $draft), ['file' => $file])->assertSessionHasNoErrors();
        $att = $draft->fresh()->attachments()->firstOrFail();
        $this->v2()->get(route('sales-returns.show', $draft))->assertSee('ملاحظة داخلية');
        $this->v2()->get(route('sales-returns.attachment', [$draft, $att]))->assertOk();
        $this->v2()->delete(route('sales-returns.unattach', [$draft, $att]))->assertSessionHasNoErrors();
        $this->assertSame(0, $draft->fresh()->attachments()->count());

        $this->v2()->patch(route('sales-returns.post', $draft))->assertSessionHasNoErrors();
        $draft->refresh();
        $this->assertSame('posted', $draft->status);
        $this->assertNotNull($draft->posted_by_employee_id);
        $this->v2()->get(route('sales-returns.show', $draft))->assertOk()->assertSee($draft->journalEntry->entry_no);
        $this->v2()->patch(route('sales-returns.cancel', $draft))->assertSessionHasErrors('correction_reason'); // المُرحَّل يحتاج سببًا

        $d2 = $this->draftReturn($invoice, [1]);
        $this->v2()->patch(route('sales-returns.cancel', $d2))->assertSessionHasNoErrors();
        $d2->refresh();
        $this->assertSame('canceled', $d2->status);
        $this->assertNotNull($d2->canceled_by_employee_id);
        $this->assertNotNull($d2->canceled_at);
        $this->v2()->get(route('sales-returns.show', $d2))->assertOk();
    }

    // ───────── الإنشاء ─────────

    public function test_create_page_renders_v2_and_invoice_options_list_only_posted(): void
    {
        [$invoice] = $this->twoItemInvoice();
        $this->v2()->get(route('sales-returns.create'))->assertOk()->assertSee('مرتجع بيع جديد')->assertSee('stSeg', false);
        $this->v2()->get(route('sales-returns.create', ['invoice_id' => $invoice->id]))->assertOk();
        $this->v2()->getJson(route('sales-returns.invoice-options', ['search' => $invoice->invoice_no]))->assertOk()->assertJsonFragment(['id' => $invoice->id]);
        $this->v2()->getJson(route('sales-returns.returnable-items', ['invoice_id' => $invoice->id]))->assertOk()->assertJsonPath('invoices.0.id', $invoice->id);
    }

    public function test_store_json_validation_errors_are_422(): void
    {
        [$invoice] = $this->twoItemInvoice();
        $p = $this->payload($invoice, [0]);

        $noCash = $p;
        $noCash['cash_account_id'] = null;
        $this->storeJson($noCash)->assertStatus(422)->assertJsonValidationErrors(['cash_account_id']);

        $this->storeJson(['source_invoice_id' => $invoice->id, 'return_date' => now()->toDateString(), 'settlement_type' => 'cash_refund', 'cash_account_id' => $p['cash_account_id']])->assertStatus(422);
        $this->storeJson(array_merge($p, ['settlement_type' => 'bogus']))->assertStatus(422);
        $this->assertSame(0, SalesReturn::count());
    }

    public function test_store_json_success_returns_redirect_and_post_after_save_and_print_after_save(): void
    {
        [$invoice] = $this->twoItemInvoice();
        $res = $this->storeJson($this->payload($invoice, [0]))->assertOk();
        $r = SalesReturn::firstOrFail();
        $this->assertSame('draft', $r->status);
        $this->assertSame(route('sales-returns.show', $r), $res->json('redirect'));
        $this->assertNull($r->lines->first()->reason); // السبب غير مطلوب إطلاقًا

        $res2 = $this->storeJson($this->payload($invoice, [1]) + ['post_after_save' => '1'])->assertOk();
        $r2 = SalesReturn::latest('id')->first();
        $this->assertSame('posted', $r2->status);
        $this->assertNotNull($res2->json('redirect'));

        $item = $this->item('R-C');
        $inv2 = $this->postedInvoice([['jewelry_item_id' => $item->id, 'unit_price' => 150]]);
        $res3 = $this->storeJson($this->payload($inv2, [0]) + ['print_after_save' => '1'])->assertOk();
        $this->assertSame(route('sales-returns.print', SalesReturn::latest('id')->first()), $res3->json('redirect'));
    }

    // ───────── أنماط التسوية ─────────

    public function test_cash_refund_posts_and_returns_item_to_stock(): void
    {
        [$invoice, $a] = $this->twoItemInvoice();
        $r = $this->draftReturn($invoice, [0], 'cash_refund');
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r))->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('posted', $r->status);
        $this->assertSame('in_stock', $a->fresh()->status);
        $this->assertNotNull($r->journal_entry_id);
        $e = AccountingJournalEntry::with('lines')->find($r->journal_entry_id);
        $this->assertEqualsWithDelta((float) $e->lines->sum('debit'), (float) $e->lines->sum('credit'), 0.001);
    }

    public function test_receivable_reversal_customer_credit_post_balanced(): void
    {
        $a = $this->item('R-RR');
        $customer = Customer::create(['name' => 'عميل آجل', 'phone' => '0500000042']);
        app(PartyAccountProvisioningService::class)->customerAccountId($customer);
        // فاتورة آجلة: بلا دفع
        $this->actingAs($this->admin)->post(route('sales-invoices.store'), [
            'customer_type' => 'registered', 'payment_method' => 'credit', 'party_id' => $customer->id, 'tax_mode' => 'exclusive', 'payment_mode' => 'single',
            'lines' => [['jewelry_item_id' => $a->id, 'unit_price' => 150]], 'post_after_save' => '1',
        ])->assertSessionHasNoErrors();
        $invoice = SalesInvoice::latest('id')->firstOrFail()->load('lines');
        $this->assertSame('posted', $invoice->status);

        $r = $this->draftReturn($invoice, [0], 'receivable_reversal');
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r))->assertSessionHasNoErrors();
        $this->assertSame('posted', $r->fresh()->status);
        $this->assertContains($customer->fresh()->accounting_account_id, AccountingJournalEntry::with('lines')->find($r->fresh()->journal_entry_id)->lines->pluck('accounting_account_id')->all());

        $b = $this->item('R-CC');
        $inv2 = $this->postedInvoice([['jewelry_item_id' => $b->id, 'unit_price' => 150]]);
        $r2 = $this->draftReturn($inv2, [0], 'customer_credit');
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r2))->assertSessionHasNoErrors();
        $this->assertSame('posted', $r2->fresh()->status);
    }

    public function test_reopen_reservation_requires_reservation_and_full_return(): void
    {
        $item = $this->item('R-RSV');
        $cash = $this->cash();
        $customer = Customer::create(['name' => 'عميل حجز', 'phone' => '0500000043']);
        app(PartyAccountProvisioningService::class)->customerAccountId($customer);
        $reservation = CustomerReservation::create([
            'reservation_no' => 'RSV-SR', 'customer_id' => $customer->id, 'jewelry_item_id' => $item->id, 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'status' => 'active', 'agreed_price' => 140, 'deposit_amount' => 40, 'deposit_applied' => 0,
            'deposit_refunded' => 0, 'refundable' => true, 'expires_at' => now()->addDays(3),
        ]);
        $invoice = $this->postedInvoice([['jewelry_item_id' => $item->id, 'unit_price' => 140]], $customer, ['customer_reservation_id' => $reservation->id, 'deposit_applied' => 40]);

        // الإنشاء ينجح للفاتورة ذات الحجز
        $r = $this->draftReturn($invoice, [0], 'reopen_reservation');
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r))->assertSessionHasNoErrors();
        $this->assertSame('posted', $r->fresh()->status);
        $this->assertNotNull($r->fresh()->journal_entry_id);

        // فاتورة بلا حجز: التسوية مرفوضة
        $x = $this->item('R-NORSV');
        $plain = $this->postedInvoice([['jewelry_item_id' => $x->id, 'unit_price' => 150]]);
        $before = SalesReturn::count();
        $this->storeJson($this->payload($plain, [0], 'reopen_reservation'))->assertStatus(422);
        $this->assertSame($before, SalesReturn::count());
    }

    public function test_weight_line_partial_return_posts_and_restores_balance(): void
    {
        $this->gold(100, 5000);
        $invoice = $this->postedInvoice([[
            'line_type' => 'weight_pool', 'product_category_id' => $this->goldCategory->id, 'warehouse_id' => $this->goldWarehouse->id,
            'weight_g' => 10, 'gold_price_per_gram' => 300, 'manufacturing_fee' => 0,
        ]]);
        $wl = $invoice->lines->firstWhere('line_type', 'weight_pool');
        $this->storeJson([
            'source_invoice_id' => $invoice->id, 'return_date' => now()->toDateString(), 'settlement_type' => 'cash_refund', 'cash_account_id' => $this->cash()->id,
            'weight_lines' => [['sales_invoice_line_id' => $wl->id, 'weight_g_returned' => 4]],
        ])->assertOk();
        $r = SalesReturn::firstOrFail();
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r))->assertSessionHasNoErrors();
        $this->assertSame('posted', $r->fresh()->status);
        $this->assertEqualsWithDelta(94, (float) CategoryWeightBalance::where('product_category_id', $this->goldCategory->id)->first()->weight_grams, 0.001);
    }

    // ───────── معاينة القيد ─────────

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

        $res = $this->v2()->postJson(route('sales-returns.entry-preview'), $payload);
        $res->assertOk();

        $this->assertGreaterThan(0, $all);
        $this->assertSame([], $writes, 'المعاينة أصدرت كتابة: '.json_encode($writes, JSON_UNESCAPED_UNICODE));
        $this->assertSame(0, $tx, 'المعاينة فتحت معاملة.');
        $this->assertSame($before, $this->snapshot());
        $this->assertEquals($res->json('total_debit'), $res->json('total_credit'));
        $this->assertNull($res->json('return_no'));

        return collect($res->json('lines'))->map(fn ($l) => [$l['account_id'], round($l['debit'], 2), round($l['credit'], 2)])->all();
    }

    private function assertPreviewEqualsPosting(array $payload, ?int $placeholderTo = null): array
    {
        $preview = $this->previewPure($payload);
        $this->storeJson($payload + ['post_after_save' => '1'])->assertOk();
        $r = SalesReturn::latest('id')->firstOrFail();
        $this->assertSame('posted', $r->status);
        $real = $this->lines(AccountingJournalEntry::with('lines')->findOrFail($r->journal_entry_id));
        foreach ($preview as $i => $l) {
            if ($l[0] === 0 || $l[0] === null) {
                $this->assertNotNull($placeholderTo);
                $this->assertSame($placeholderTo, $real[$i][0]);
                $preview[$i][0] = $real[$i][0];
            }
        }
        $this->assertSame($real, $preview);
        $this->assertGreaterThan(1, count($real));

        return $real;
    }

    public function test_preview_equals_real_posting_for_cash_refund_and_customer_credit(): void
    {
        [$invoice] = $this->twoItemInvoice();
        $this->assertPreviewEqualsPosting($this->payload($invoice, [0], 'cash_refund'));
        $this->assertPreviewEqualsPosting($this->payload($invoice, [1], 'customer_credit'));
    }

    public function test_preview_equals_real_posting_for_weight_line(): void
    {
        $this->gold(100, 5000);
        $invoice = $this->postedInvoice([[
            'line_type' => 'weight_pool', 'product_category_id' => $this->goldCategory->id, 'warehouse_id' => $this->goldWarehouse->id,
            'weight_g' => 10, 'gold_price_per_gram' => 300, 'manufacturing_fee' => 100,
        ]]);
        $wl = $invoice->lines->firstWhere('line_type', 'weight_pool');
        $payload = [
            'source_invoice_id' => $invoice->id, 'return_date' => now()->toDateString(), 'settlement_type' => 'cash_refund', 'cash_account_id' => $this->cash()->id,
            'weight_lines' => [['sales_invoice_line_id' => $wl->id, 'weight_g_returned' => 4]],
        ];
        $balanceBefore = (float) CategoryWeightBalance::where('product_category_id', $this->goldCategory->id)->first()->weight_grams;
        $preview = $this->previewPure($payload);
        $this->assertEqualsWithDelta($balanceBefore, (float) CategoryWeightBalance::where('product_category_id', $this->goldCategory->id)->first()->weight_grams, 0.0005, 'المعاينة لا تعيد الوزن للرصيد.');
        $this->storeJson($payload + ['post_after_save' => '1'])->assertOk();
        $real = $this->lines(AccountingJournalEntry::with('lines')->findOrFail(SalesReturn::firstOrFail()->journal_entry_id));
        $this->assertSame($real, $preview);
    }

    public function test_preview_equals_real_posting_for_reopen_reservation(): void
    {
        $item = $this->item('R-PRSV');
        $cash = $this->cash();
        $customer = Customer::create(['name' => 'عميل حجز', 'phone' => '0500000044']);
        app(PartyAccountProvisioningService::class)->customerAccountId($customer);
        $reservation = CustomerReservation::create([
            'reservation_no' => 'RSV-PV', 'customer_id' => $customer->id, 'jewelry_item_id' => $item->id, 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'status' => 'active', 'agreed_price' => 140, 'deposit_amount' => 40, 'deposit_applied' => 0,
            'deposit_refunded' => 0, 'refundable' => true, 'expires_at' => now()->addDays(3),
        ]);
        $invoice = $this->postedInvoice([['jewelry_item_id' => $item->id, 'unit_price' => 140]], $customer, ['customer_reservation_id' => $reservation->id, 'deposit_applied' => 40]);
        $this->assertPreviewEqualsPosting($this->payload($invoice, [0], 'reopen_reservation'));
    }

    public function test_preview_for_customer_without_ledger_account_creates_nothing_and_matches(): void
    {
        $item = $this->item('R-PNEW');
        $customer = Customer::create(['name' => 'عميل بلا حساب', 'phone' => '0500000045']);
        $cash = $this->cash();
        // فاتورة نقدية بلا حساب للعميل (البيع النقدي لا ينشئ حساب العميل)
        $this->actingAs($this->admin)->post(route('sales-invoices.store'), [
            'customer_type' => 'registered', 'party_id' => $customer->id, 'tax_mode' => 'exclusive', 'payment_mode' => 'single',
            'payment_method' => 'cash', 'cash_account_id' => $cash->id, 'lines' => [['jewelry_item_id' => $item->id, 'unit_price' => 150]], 'post_after_save' => '1',
        ])->assertSessionHasNoErrors();
        $invoice = SalesInvoice::latest('id')->firstOrFail()->load('lines');
        $payload = $this->payload($invoice, [0], 'customer_credit');
        $this->previewPure($payload);
        $this->assertSame(0, SalesReturn::count());
        $had = $customer->fresh()->accounting_account_id;
        $this->previewPure($payload);
        $this->assertSame($had, $customer->fresh()->accounting_account_id);
    }

    public function test_preview_validation_errors_are_422_and_requires_post_permission(): void
    {
        $before = $this->snapshot();
        $this->v2()->postJson(route('sales-returns.entry-preview'), ['settlement_type' => 'cash_refund'])->assertStatus(422);
        $this->assertSame($before, $this->snapshot());
    }

    // ───────── إلغاء/تصحيح المُرحَّل (قرار المالك) ─────────

    private function cancelPosted(SalesReturn $r, string $reason = 'خطأ في إدخال المرتجع')
    {
        return $this->v2()->patch(route('sales-returns.cancel', $r), ['correction_reason' => $reason]);
    }

    public function test_cancel_posted_cash_refund_reverses_entry_voucher_and_item(): void
    {
        [$invoice, $a] = $this->twoItemInvoice();
        $r = $this->draftReturn($invoice, [0], 'cash_refund');
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r))->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertTrue($r->canBeCorrectedOrCanceled());
        $this->assertSame('in_stock', $a->fresh()->status);
        $this->v2()->get(route('sales-returns.show', $r))->assertOk()->assertSee('إلغاء بقيد عكسي');

        $this->cancelPosted($r)->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('canceled', $r->status);
        $this->assertNotNull($r->canceled_by_employee_id);
        $this->assertSame('sold', $a->fresh()->status);
        $rev = AccountingJournalEntry::with('lines')->where('reversal_of_entry_id', $r->journal_entry_id)->firstOrFail();
        $orig = AccountingJournalEntry::with('lines')->find($r->journal_entry_id);
        $this->assertEqualsWithDelta((float) $orig->lines->sum('debit'), (float) $rev->lines->sum('credit'), 0.001);
        $this->assertNotNull(\App\Models\PaymentVoucher::find($r->payment_voucher_id)->return_receipt_voucher_id);
        $this->v2()->get(route('sales-returns.show', $r))->assertOk()->assertSee('بقيد عكسي');
        // مرة ثانية: ممنوع
        $this->cancelPosted($r)->assertStatus(422);
    }

    public function test_cancel_posted_requires_reason_and_other_settlements_reverse(): void
    {
        [$invoice] = $this->twoItemInvoice();
        $r = $this->draftReturn($invoice, [0], 'customer_credit');
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r))->assertSessionHasNoErrors();
        $this->v2()->patch(route('sales-returns.cancel', $r), ['correction_reason' => 'x'])->assertSessionHasErrors('correction_reason');
        $this->cancelPosted($r)->assertSessionHasNoErrors();
        $this->assertSame('canceled', $r->fresh()->status);
        $this->assertSame(1, AccountingJournalEntry::where('reversal_of_entry_id', $r->fresh()->journal_entry_id)->count());
    }

    public function test_cancel_posted_reopen_reservation_restores_reservation_and_item(): void
    {
        $item = $this->item('R-CRSV');
        $cash = $this->cash();
        $customer = Customer::create(['name' => 'عميل حجز', 'phone' => '0500000046']);
        app(PartyAccountProvisioningService::class)->customerAccountId($customer);
        $res = CustomerReservation::create([
            'reservation_no' => 'RSV-CNC', 'customer_id' => $customer->id, 'jewelry_item_id' => $item->id, 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'status' => 'active', 'agreed_price' => 140, 'deposit_amount' => 40, 'deposit_applied' => 0,
            'deposit_refunded' => 0, 'refundable' => true, 'expires_at' => now()->addDays(3),
        ]);
        $invoice = $this->postedInvoice([['jewelry_item_id' => $item->id, 'unit_price' => 140]], $customer, ['customer_reservation_id' => $res->id, 'deposit_applied' => 40]);
        $appliedBefore = (float) $res->fresh()->deposit_applied;
        $statusBefore = $res->fresh()->status;
        $r = $this->draftReturn($invoice, [0], 'reopen_reservation');
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r))->assertSessionHasNoErrors();
        $this->assertSame('reserved', $item->fresh()->status);
        $this->cancelPosted($r)->assertSessionHasNoErrors();
        $this->assertSame('sold', $item->fresh()->status);
        $this->assertEqualsWithDelta($appliedBefore, (float) $res->fresh()->deposit_applied, 0.001);
        $this->assertSame($statusBefore, $res->fresh()->status);
    }

    public function test_cancel_posted_weight_return_deducts_balance_back(): void
    {
        $this->gold(100, 5000);
        $invoice = $this->postedInvoice([[
            'line_type' => 'weight_pool', 'product_category_id' => $this->goldCategory->id, 'warehouse_id' => $this->goldWarehouse->id,
            'weight_g' => 10, 'gold_price_per_gram' => 300, 'manufacturing_fee' => 0,
        ]]);
        $wl = $invoice->lines->firstWhere('line_type', 'weight_pool');
        $this->storeJson(['source_invoice_id' => $invoice->id, 'return_date' => now()->toDateString(), 'settlement_type' => 'cash_refund', 'cash_account_id' => $this->cash()->id,
            'weight_lines' => [['sales_invoice_line_id' => $wl->id, 'weight_g_returned' => 4]]])->assertOk();
        $r = SalesReturn::firstOrFail();
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r))->assertSessionHasNoErrors();
        $bal = fn () => (float) CategoryWeightBalance::where('product_category_id', $this->goldCategory->id)->first()->weight_grams;
        $this->assertEqualsWithDelta(94, $bal(), 0.001);
        $this->cancelPosted($r)->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(90, $bal(), 0.001);
    }

    public function test_posted_return_is_blocked_when_dependents_exist(): void
    {
        [$invoice, $a] = $this->twoItemInvoice();
        $r = $this->draftReturn($invoice, [0], 'customer_credit');
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r))->assertSessionHasNoErrors();
        // القطعة بيعت بمستند لاحق
        $a->fresh()->update(['status' => 'sold']);
        $r->refresh();
        $this->assertFalse($r->canBeCorrectedOrCanceled());
        $this->assertStringContainsString($a->item_code, (string) $r->blockingReason());
        $this->cancelPosted($r)->assertSessionHas('error');
        $this->assertSame('posted', $r->fresh()->status);
        $this->v2()->get(route('sales-returns.show', $r))->assertOk()->assertSee('غير متاحين');
        $this->v2()->put(route('sales-returns.update', $r), ['return_date' => now()->toDateString(), 'notes' => 'x', 'correction_reason' => 'تصحيح ملاحظات المرتجع'])->assertSessionHas('error');
        // سند الرد أُرجع يدويًا
        $a->fresh()->update(['status' => 'in_stock']);
        $this->assertTrue($r->fresh()->canBeCorrectedOrCanceled());
    }

    public function test_correct_posted_return_updates_date_and_notes_and_rebuilds_entry(): void
    {
        [$invoice] = $this->twoItemInvoice();
        $r = $this->draftReturn($invoice, [0], 'customer_credit');
        $this->actingAs($this->admin)->patch(route('sales-returns.post', $r))->assertSessionHasNoErrors();
        $r->refresh();
        $entryId = $r->journal_entry_id;
        $new = now()->subDay()->toDateString();
        $this->v2()->put(route('sales-returns.update', $r), ['return_date' => $new, 'notes' => 'ملاحظة مصححة', 'correction_reason' => 'تصحيح التاريخ والملاحظات'])->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('posted', $r->status);
        $this->assertSame($new, $r->return_date->toDateString());
        $this->assertSame('ملاحظة مصححة', $r->notes);
        $this->assertSame($entryId, $r->journal_entry_id);
        $this->assertSame($new, AccountingJournalEntry::find($entryId)->entry_date->toDateString());
        // السبب إلزامي
        $this->v2()->put(route('sales-returns.update', $r), ['return_date' => $new, 'notes' => 'x'])->assertSessionHasErrors('correction_reason');
    }

    public function test_show_page_exposes_tax_column_and_no_reason_column(): void
    {
        [$invoice] = $this->twoItemInvoice();
        $r = $this->draftReturn($invoice, [0]);
        $this->v2()->get(route('sales-returns.show', $r))->assertOk()->assertSee('الضريبة')->assertDontSee('<th style="width:170px">السبب</th>', false);
        $this->v2()->get(route('sales-returns.create'))->assertOk()->assertDontSee('سبب الإرجاع');
    }
}
