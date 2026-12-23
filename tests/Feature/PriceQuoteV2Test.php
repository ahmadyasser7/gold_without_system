<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\DocumentComment;
use App\Models\Employee;
use App\Models\PriceQuote;
use App\Models\PriceQuoteReturn;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** عروض الأسعار ومرتجعاتها V2: القائمة، العرض، الإنشاء (422/نجاح)، معاينة القيد البحتة، الإلغاء، وحجب المساحات العادية. */
class PriceQuoteV2Test extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    private ProductCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Account::create(['name' => 'مدير', 'email' => 'pqv2-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($this->admin)->post(route('workspaces.store'), ['name' => 'فرع عروض', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع عروض')->firstOrFail());
        $this->category = ProductCategory::create(['name' => 'عيار 21', 'code_prefix' => 'PQ', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
    }

    private function v2()
    {
        return $this->actingAs($this->admin)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function quotePayload(float $w = 10): array
    {
        return [
            'customer_type' => 'walk_in', 'payment_method' => 'cash', 'walk_in_name' => 'زبون', 'walk_in_phone' => '0500000000',
            'quote_date' => now()->format('Y-m-d'),
            'lines' => [['product_category_id' => $this->category->id, 'weight_g' => $w, 'sale_price' => 5000, 'gold_price_per_gram' => 400]],
        ];
    }

    private function makeQuote(): PriceQuote
    {
        $this->v2()->postJson(route('price-quotes.store'), $this->quotePayload())->assertOk()->assertJsonStructure(['redirect']);

        return PriceQuote::latest('id')->firstOrFail();
    }

    // ───────── العروض: القائمة ─────────

    public function test_list_renders_v2_with_tabs_and_filters(): void
    {
        $q = $this->makeQuote();
        $html = $this->v2()->get(route('price-quotes.index'))->assertOk()->assertSee($q->quote_no)->getContent();
        $this->assertStringContainsString('lst-', $html);
        $this->v2()->get(route('price-quotes.index', ['status' => 'open']))->assertOk()->assertSee($q->quote_no);
        $this->v2()->get(route('price-quotes.index', ['status' => 'closed']))->assertOk()->assertDontSee('data-no="'.$q->quote_no.'"', false);
        $this->v2()->get(route('price-quotes.index', ['kind' => 'registered']))->assertOk()->assertDontSee('data-no="'.$q->quote_no.'"', false);
        $this->v2()->get(route('price-quotes.index', ['kind' => 'walk_in', 'from' => '2000-01-01', 'to' => '2999-01-01', 'per' => 50]))->assertOk()->assertSee($q->quote_no);
        $this->v2()->get(route('price-quotes.index', ['from' => '2999-01-01']))->assertOk()->assertDontSee('data-no="'.$q->quote_no.'"', false);
    }

    public function test_bulk_delete_removes_unlinked_quotes_and_blocks_linked(): void
    {
        $a = $this->makeQuote();
        $b = $this->makeQuote();
        $line = $b->lines()->first();
        $this->v2()->post(route('price-quotes.convert', $b), ['weights' => [$line->id => 2]])->assertSessionHasNoErrors();
        $this->assertSame(1, SalesInvoice::count());

        $this->v2()->delete(route('price-quotes.destroy', $b))->assertSessionHasErrors();
        $this->assertNotNull(PriceQuote::find($b->id));

        $this->v2()->delete(route('price-quotes.destroy', $a));
        $this->assertNull(PriceQuote::find($a->id));
    }

    // ───────── العروض: العرض ─────────

    public function test_show_extras_entry_comments_attachments_and_convert(): void
    {
        Storage::fake('local');
        $q = $this->makeQuote();
        $line = $q->lines()->first();

        $html = $this->v2()->get(route('price-quotes.show', $q))->assertOk()->assertSee($q->quote_no)->getContent();
        $this->assertStringContainsString('fConvert', $html);

        $this->v2()->post(route('price-quotes.comment', $q), ['body' => 'ملاحظة اختبار'])->assertRedirect();
        $this->assertSame(1, DocumentComment::count());
        $this->v2()->get(route('price-quotes.show', $q))->assertSee('ملاحظة اختبار');

        $this->v2()->post(route('price-quotes.attach', $q), ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertRedirect();
        $att = $q->attachments()->firstOrFail();
        $this->v2()->get(route('price-quotes.attachment', [$q, $att]))->assertOk();
        $this->v2()->delete(route('price-quotes.unattach', [$q, $att]))->assertRedirect();
        $this->assertSame(0, $q->attachments()->count());

        // تحويل بالأوزان داخل الجدول: لا يتجاوز المتبقي
        $this->v2()->post(route('price-quotes.convert', $q), ['weights' => [$line->id => 11]])->assertSessionHasErrors();
        $this->v2()->post(route('price-quotes.convert', $q), ['weights' => [$line->id => 4]])->assertSessionHasNoErrors()->assertRedirect();
        $this->v2()->get(route('price-quotes.show', $q))->assertOk()->assertSee(SalesInvoice::first()->invoice_no);
    }

    // ───────── العروض: الإنشاء ─────────

    public function test_create_page_and_422_and_success(): void
    {
        $this->v2()->get(route('price-quotes.create'))->assertOk()->assertDontSee('entryBox', false);
        $bad = $this->quotePayload();
        $bad['lines'][0]['weight_g'] = 0;
        $this->v2()->postJson(route('price-quotes.store'), $bad)->assertStatus(422)->assertJsonStructure(['errors']);
        $this->assertSame(0, PriceQuote::count());
        $this->v2()->postJson(route('price-quotes.store'), $this->quotePayload())->assertOk()->assertJsonStructure(['redirect']);
        $this->assertSame(1, PriceQuote::count());
    }

    public function test_entry_preview_is_pure_and_matches_posting(): void
    {
        $entries = AccountingJournalEntry::count();
        $accounts = AccountingAccount::count();
        $res = $this->v2()->postJson(route('price-quotes.entry-preview'), $this->quotePayload())->assertOk()->assertJsonStructure(['lines', 'subtotal', 'tax', 'total']);
        $this->assertSame(0, PriceQuote::count());
        $this->assertSame($entries, AccountingJournalEntry::count());
        $this->assertSame($accounts, AccountingAccount::count());
        $prev = $res->json();

        $q = $this->makeQuote();
        $this->assertEqualsWithDelta((float) $q->total, (float) $prev['total'], 0.001);
        $this->assertEqualsWithDelta((float) $q->tax, (float) $prev['tax'], 0.001);
    }

    // ───────── المرتجعات ─────────

    public function test_return_pages_create_cancel_and_preview(): void
    {
        $q = $this->makeQuote();
        $line = $q->lines()->first();

        $this->v2()->get(route('price-quote-returns.create'))->assertOk();
        $this->v2()->get(route('price-quote-returns.create', ['price_quote_id' => $q->id]))->assertOk()->assertSee($q->quote_no);

        // معاينة بحتة
        $entries = AccountingJournalEntry::count();
        $pv = $this->v2()->postJson(route('price-quote-returns.entry-preview'), ['price_quote_id' => $q->id, 'weights' => [$line->id => 3]])->assertOk()->assertJsonStructure(['lines']);
        $this->assertSame(0, PriceQuoteReturn::count());
        $this->assertSame($entries, AccountingJournalEntry::count());

        // 422 على تجاوز المتبقي
        $this->v2()->postJson(route('price-quote-returns.store'), ['price_quote_id' => $q->id, 'weights' => [$line->id => 11]])->assertStatus(422)->assertJsonStructure(['errors']);
        $this->assertSame(0, PriceQuoteReturn::count());

        $this->v2()->postJson(route('price-quote-returns.store'), ['price_quote_id' => $q->id, 'weights' => [$line->id => 3]])->assertOk()->assertJsonStructure(['redirect']);
        $ret = PriceQuoteReturn::firstOrFail();
        $this->assertEqualsWithDelta((float) collect($pv->json('lines'))->sum('credit'), (float) PriceQuoteReturnV2Amounts::total($ret), 0.01);

        $this->v2()->get(route('price-quote-returns.index'))->assertOk()->assertSee($ret->return_no);
        $this->v2()->get(route('price-quote-returns.index', ['status' => 'canceled']))->assertOk()->assertDontSee('data-no="'.$ret->return_no.'"', false);
        $this->v2()->get(route('price-quote-returns.show', $ret))->assertOk()->assertSee($ret->return_no)->assertSee($q->quote_no);

        $this->v2()->post(route('price-quote-returns.comment', $ret), ['body' => 'سبب'])->assertRedirect();
        $this->assertSame(1, $ret->comments()->count());

        $this->v2()->patch(route('price-quote-returns.cancel', $ret))->assertSessionHasNoErrors();
        $ret->refresh();
        $this->assertNotNull($ret->canceled_at);
        $this->assertNotNull($ret->canceled_by_employee_id);
        $this->v2()->get(route('price-quote-returns.index', ['status' => 'canceled']))->assertOk()->assertSee($ret->return_no);
    }


    // ───────── التعديل (قرار المالك) ─────────

    /** كل قيود العرض متوازنة، وصافي ذمم العروض = قيمة ما بقي المسجَّلة بالعرض. */
    private function assertEntriesBalanced(PriceQuote $q): void
    {
        $q->refresh();
        $entries = AccountingJournalEntry::with('lines')->where(fn ($w) => $w->where(fn ($s) => $s->where('source_type', 'price_quote')->where('source_id', $q->id))
            ->orWhere(fn ($s) => $s->where('source_type', 'price_quote_adjust')->whereIn('description', ['تسوية عرض سعر '.$q->quote_no, 'عرض سعر '.$q->quote_no])))->get();
        $this->assertNotEmpty($entries);
        foreach ($entries as $e) {
            $this->assertEqualsWithDelta((float) $e->lines->sum('debit'), (float) $e->lines->sum('credit'), 0.005, 'قيد غير متوازن');
        }
        $receivable = AccountingAccount::where('code', \App\Services\PriceQuoteAccountingService::RECEIVABLE_CODE)->value('id');
        $net = (float) $entries->flatMap->lines->where('accounting_account_id', $receivable)->sum(fn ($l) => (float) $l->debit - (float) $l->credit);
        $this->assertEqualsWithDelta((float) $q->booked_subtotal + (float) $q->booked_tax, $net, 0.01);
    }

    private function editPayload(PriceQuote $q, array $lines): array
    {
        return ['customer_type' => 'walk_in', 'payment_method' => 'card', 'walk_in_name' => 'زبون', 'walk_in_phone' => '0500000000', 'quote_date' => now()->format('Y-m-d'), 'notes' => 'معدّل', 'lines' => $lines];
    }

    public function test_quote_edit_add_remove_change_keeps_entries_balanced_and_logs(): void
    {
        $q = $this->makeQuote();
        $line = $q->lines()->first();
        $this->v2()->get(route('price-quotes.edit', $q))->assertOk()->assertSee('تعديل عرض', false);

        // تغيير وزن/سعر + إضافة سطر
        $this->v2()->putJson(route('price-quotes.update', $q), $this->editPayload($q, [
            ['id' => $line->id, 'product_category_id' => $this->category->id, 'weight_g' => 12, 'sale_price' => 6000, 'gold_price_per_gram' => 400],
            ['product_category_id' => $this->category->id, 'weight_g' => 5, 'sale_price' => 2500, 'gold_price_per_gram' => 400],
        ]))->assertOk()->assertJsonStructure(['redirect']);
        $q->refresh();
        $this->assertSame(2, $q->lines()->count());
        $this->assertEqualsWithDelta(8500.0, (float) $q->total, 0.01);
        $this->assertSame('معدّل', $q->notes);
        $this->assertSame('card', $q->payment_method);
        $this->assertEqualsWithDelta(8500.0, (float) $q->booked_subtotal + (float) $q->booked_tax, 0.01);
        $this->assertEntriesBalanced($q);

        // حذف السطر الأول (غير مستهلك) وتقليل الثاني
        $second = $q->lines()->orderByDesc('id')->first();
        $this->v2()->putJson(route('price-quotes.update', $q), $this->editPayload($q, [
            ['id' => $second->id, 'product_category_id' => $this->category->id, 'weight_g' => 4, 'sale_price' => 2000, 'gold_price_per_gram' => 400],
        ]))->assertOk();
        $q->refresh();
        $this->assertSame(1, $q->lines()->count());
        $this->assertEqualsWithDelta(2000.0, (float) $q->total, 0.01);
        $this->assertEntriesBalanced($q);

        $log = \App\Models\ActivityLog::where('subject_type', PriceQuote::class)->where('subject_id', $q->id)->where('description', 'like', 'تعديل عرض السعر%')->get();
        $this->assertCount(2, $log);
        $this->assertNotNull($log->first()->employee_id);
        $this->v2()->get(route('price-quotes.show', $q))->assertOk();
    }

    public function test_quote_edit_blocks_below_consumed_category_change_and_removal(): void
    {
        $q = $this->makeQuote();
        $line = $q->lines()->first();
        $this->v2()->post(route('price-quotes.convert', $q), ['weights' => [$line->id => 4]])->assertSessionHasNoErrors();
        $other = ProductCategory::create(['name' => 'عيار 18', 'code_prefix' => 'PX', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 18]);
        $mk = fn (array $o) => $this->editPayload($q, [array_merge(['id' => $line->id, 'product_category_id' => $this->category->id, 'weight_g' => 10, 'sale_price' => 5000, 'gold_price_per_gram' => 400], $o)]);

        // أقل من المباع (4 جم بمسودة)
        $this->v2()->putJson(route('price-quotes.update', $q), $mk(['weight_g' => 3]))->assertStatus(422)->assertJsonValidationErrors(['lines.0.weight_g']);
        // تغيير التصنيف
        $this->v2()->putJson(route('price-quotes.update', $q), $mk(['product_category_id' => $other->id]))->assertStatus(422)->assertJsonValidationErrors(['lines.0.product_category_id']);
        // حذف السطر المستهلك
        $this->v2()->putJson(route('price-quotes.update', $q), $this->editPayload($q, [['product_category_id' => $this->category->id, 'weight_g' => 4, 'sale_price' => 2000, 'gold_price_per_gram' => 400]]))->assertStatus(422)->assertJsonValidationErrors(['lines']);
        $this->assertSame(1, $q->lines()->count());
        $this->assertEqualsWithDelta(5000.0, (float) $q->fresh()->total, 0.01);

        // الوزن = المستهلك بالضبط مسموح (يصير العرض مستهلكًا بالكامل ما عدا الباقي صفر)
        $this->v2()->putJson(route('price-quotes.update', $q), $mk(['weight_g' => 4, 'sale_price' => 2000]))->assertOk();
        $q->refresh();
        $this->assertEqualsWithDelta(2000.0, (float) $q->total, 0.01);
        $this->assertEntriesBalanced($q);
    }

    public function test_quote_edit_after_return_adjusts_outstanding_value(): void
    {
        $q = $this->makeQuote();
        $line = $q->lines()->first();
        $this->v2()->postJson(route('price-quote-returns.store'), ['price_quote_id' => $q->id, 'weights' => [$line->id => 4]])->assertOk();
        $this->assertEntriesBalanced($q);

        // رفع السعر الإجمالي: المتبقي لدى العميل (6 جم) يُقيَّم بالسعر الجديد بالتناسب
        $this->v2()->putJson(route('price-quotes.update', $q), $this->editPayload($q, [['id' => $line->id, 'product_category_id' => $this->category->id, 'weight_g' => 10, 'sale_price' => 6000, 'gold_price_per_gram' => 400]]))->assertOk();
        $q->refresh();
        $this->assertEqualsWithDelta(3600.0, (float) $q->booked_subtotal + (float) $q->booked_tax, 0.02);
        $this->assertEntriesBalanced($q);
        // أقل من المرتجع (4) ممنوع
        $this->v2()->putJson(route('price-quotes.update', $q), $this->editPayload($q, [['id' => $line->id, 'product_category_id' => $this->category->id, 'weight_g' => 3, 'sale_price' => 1500, 'gold_price_per_gram' => 400]]))->assertStatus(422);
    }

    public function test_edit_routes_blocked_in_regular_workspace(): void
    {
        $q = $this->makeQuote();
        $this->v2()->postJson(route('price-quote-returns.store'), ['price_quote_id' => $q->id, 'weights' => [$q->lines()->first()->id => 1]])->assertOk();
        $ret = PriceQuoteReturn::firstOrFail();
        $this->actingAs($this->admin)->post(route('workspaces.store'), ['name' => 'فرع عادي', 'sub_kind' => 'pieces', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع عادي')->firstOrFail());
        $this->assertNotSame(200, $this->v2()->get(route('price-quotes.edit', $q))->getStatusCode());
        $this->assertNotSame(200, $this->v2()->get(route('price-quote-returns.edit', $ret))->getStatusCode());
        $this->assertNotSame(200, $this->v2()->putJson(route('price-quotes.update', $q), $this->quotePayload())->getStatusCode());
    }

    public function test_return_edit_add_remove_change_and_guards(): void
    {
        $this->v2()->postJson(route('price-quotes.store'), [
            'customer_type' => 'walk_in', 'payment_method' => 'cash', 'walk_in_name' => 'زبون', 'quote_date' => now()->format('Y-m-d'),
            'lines' => [
                ['product_category_id' => $this->category->id, 'weight_g' => 10, 'sale_price' => 5000, 'gold_price_per_gram' => 400],
                ['product_category_id' => $this->category->id, 'weight_g' => 6, 'sale_price' => 3000, 'gold_price_per_gram' => 400],
            ],
        ])->assertOk();
        $q = PriceQuote::latest('id')->firstOrFail();
        [$a, $b] = $q->lines()->get()->all();
        $this->v2()->postJson(route('price-quote-returns.store'), ['price_quote_id' => $q->id, 'weights' => [$a->id => 3]])->assertOk();
        $ret = PriceQuoteReturn::firstOrFail();
        $this->v2()->get(route('price-quote-returns.edit', $ret))->assertOk()->assertSee('تعديل مرتجع', false);

        // إضافة وزن لسطر آخر وتغيير الأول (حتى 10 كاملة = لا يُحسب مرتجع نفسه مرتين)
        $this->v2()->putJson(route('price-quote-returns.update', $ret), ['price_quote_id' => $q->id, 'weights' => [$a->id => 10, $b->id => 2], 'notes' => 'تعديل'])->assertOk();
        $ret->refresh();
        $this->assertSame(2, $ret->lines()->count());
        $this->assertEqualsWithDelta(12.0, (float) $ret->lines()->sum('weight_g'), 0.0001);
        $this->assertEntriesBalanced($q);
        $this->assertEqualsWithDelta(4 / 6 * 3000, (float) $q->fresh()->booked_subtotal + (float) $q->fresh()->booked_tax, 0.02);

        // حذف سطر
        $this->v2()->putJson(route('price-quote-returns.update', $ret), ['price_quote_id' => $q->id, 'weights' => [$a->id => 5]])->assertOk();
        $this->assertSame(1, $ret->lines()->count());
        $this->assertEntriesBalanced($q);
        // تجاوز المتبقي، ووزن صفري كله
        $this->v2()->putJson(route('price-quote-returns.update', $ret), ['price_quote_id' => $q->id, 'weights' => [$a->id => 10.5]])->assertStatus(422);
        $this->v2()->putJson(route('price-quote-returns.update', $ret), ['price_quote_id' => $q->id, 'weights' => [$a->id => 0]])->assertStatus(422);
        $this->assertEqualsWithDelta(5.0, (float) $ret->lines()->sum('weight_g'), 0.0001);
        // سجل النشاط
        $this->assertSame(2, \App\Models\ActivityLog::where('subject_type', PriceQuoteReturn::class)->where('subject_id', $ret->id)->where('description', 'like', 'تعديل مرتجع عرض السعر%')->count());

        // الملغى لا يُعدَّل
        $this->v2()->patch(route('price-quote-returns.cancel', $ret))->assertSessionHasNoErrors();
        $this->v2()->putJson(route('price-quote-returns.update', $ret), ['price_quote_id' => $q->id, 'weights' => [$a->id => 1]])->assertStatus(422);
        $this->v2()->get(route('price-quote-returns.edit', $ret))->assertStatus(422);
    }

    public function test_draft_invoice_does_not_block_return_but_posted_does(): void
    {
        $q = $this->makeQuote();
        $line = $q->lines()->first();
        $this->v2()->post(route('price-quotes.convert', $q), ['weights' => [$line->id => 10]])->assertSessionHasNoErrors();
        $invoice = SalesInvoice::firstOrFail();
        $this->assertSame('draft', $invoice->status);

        // العرض مستهلك بالكامل بمسودة (الحالة مغلق) لكن الإرجاع مسموح ويظهر بصفحة الإنشاء
        $this->v2()->get(route('price-quote-returns.create'))->assertOk()->assertSee($q->quote_no);
        $this->v2()->postJson(route('price-quote-returns.store'), ['price_quote_id' => $q->id, 'weights' => [$line->id => 6]])->assertOk();
        $this->assertSame(1, PriceQuoteReturn::count());
        $this->v2()->postJson(route('price-quote-returns.entry-preview'), ['price_quote_id' => $q->id, 'weights' => [$line->id => 4]])->assertOk();
        // ولا يتجاوز المعروض نفسه (10 − مرتجع 6)
        $this->v2()->postJson(route('price-quote-returns.store'), ['price_quote_id' => $q->id, 'weights' => [$line->id => 4.5]])->assertStatus(422);
        $this->assertEntriesBalanced($q);

        // التحويل (بيع) ما زال يحجب بالمسودة: لا باقي للتحويل
        $this->v2()->post(route('price-quotes.convert', $q), ['weights' => [$line->id => 1]])->assertSessionHasErrors();

        // فاتورة مرحّلة (فقط نحاكي الحالة): تحجب الإرجاع بما استهلكت
        $q2 = $this->makeQuote();
        $l2 = $q2->lines()->first();
        $this->v2()->post(route('price-quotes.convert', $q2), ['weights' => [$l2->id => 7]])->assertSessionHasNoErrors();
        SalesInvoice::where('id', '!=', $invoice->id)->latest('id')->firstOrFail()->forceFill(['status' => 'posted'])->save();
        $this->v2()->postJson(route('price-quote-returns.store'), ['price_quote_id' => $q2->id, 'weights' => [$l2->id => 4]])->assertStatus(422);
        $this->v2()->postJson(route('price-quote-returns.store'), ['price_quote_id' => $q2->id, 'weights' => [$l2->id => 3]])->assertOk();
    }

    public function test_no_reason_field_anywhere(): void
    {
        $q = $this->makeQuote();
        $line = $q->lines()->first();
        $this->v2()->postJson(route('price-quote-returns.store'), ['price_quote_id' => $q->id, 'weights' => [$line->id => 1]])->assertOk();
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('price_quote_returns', 'reason'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('price_quote_return_lines', 'reason'));
        $html = $this->v2()->get(route('price-quote-returns.create'))->getContent();
        $this->assertStringNotContainsString('سبب الإرجاع', $html);
        $this->assertStringNotContainsString('name="reason"', $html);
    }
    // ───────── الحجب ─────────

    public function test_pages_blocked_in_regular_workspace(): void
    {
        $this->actingAs($this->admin)->post(route('workspaces.store'), ['name' => 'فرع عادي', 'sub_kind' => 'pieces', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع عادي')->firstOrFail());
        foreach (['price-quotes.index', 'price-quotes.create', 'price-quote-returns.index', 'price-quote-returns.create'] as $r) {
            $this->assertNotSame(200, $this->v2()->get(route($r))->getStatusCode(), $r);
        }
    }
}

/** مساعد: قيمة المرتجع من المتحكم نفسه. */
class PriceQuoteReturnV2Amounts
{
    public static function total(PriceQuoteReturn $r): float
    {
        return (float) \App\Http\Controllers\PriceQuoteReturnController::amountsOf($r)['total'];
    }
}
