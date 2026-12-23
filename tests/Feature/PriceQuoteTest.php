<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Models\CategoryWeightMovement;
use App\Models\Employee;
use App\Models\PriceQuote;
use App\Models\PriceQuoteReturn;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\Setting;
use App\Models\Workspace;
use App\Services\PriceQuoteService;
use App\Services\SalesDocumentPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** «عروض الأسعار» ومرتجعاتها والتحويل لفاتورة بيع في مساحة «وزن بدون مخزون». */
class PriceQuoteTest extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    private int $mainWorkspaceId;

    private ProductCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mainWorkspaceId = CurrentWorkspace::id();
        $this->admin = Account::create([
            'name' => 'مدير', 'email' => 'pq-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
        $this->admin->workspaces()->attach($this->mainWorkspaceId, ['is_owner' => true]);

        $this->actingAs($this->admin)
            ->post(route('workspaces.store'), ['name' => 'فرع العروض', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])
            ->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع العروض')->firstOrFail());

        $this->category = ProductCategory::create([
            'name' => 'عيار 21', 'code_prefix' => 'PQ', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21,
        ]);
    }

    public function test_quote_stores_gold_value_and_fee_and_books_receivable_entry(): void
    {
        $quote = $this->makeQuote();
        $line = $quote->lines()->first();

        $this->assertEqualsWithDelta(1000, (float) $line->manufacturing_fee, 0.001);
        $this->assertEqualsWithDelta(400, (float) $line->gold_price_per_gram, 0.001);
        $this->assertSame('inclusive', $line->tax_mode);
        $this->assertEqualsWithDelta(5000, (float) $quote->total, 0.001);
        $this->assertSame('open', $this->progress($quote)['status']);
        // قيد العرض: ذمم عروض الأسعار مدين بإجمالي العرض، والإيراد المؤقت + الضريبة دائنان.
        $this->assertSame(1, AccountingJournalEntry::count());
        $this->assertEqualsWithDelta(5000, $this->quoteBalance('12039001'), 0.001);
        $this->assertEqualsWithDelta(-(float) $quote->subtotal, $this->quoteBalance('41019001'), 0.001);
        $this->assertEqualsWithDelta(-(float) $quote->tax, $this->quoteBalance('22090001'), 0.001);
        $this->assertSame(0, SalesInvoice::count());

        $this->get(route('price-quotes.index'))->assertOk()->assertSee($quote->quote_no);
        $this->get(route('price-quotes.index', ['status' => 'open']))->assertOk()->assertSee($quote->quote_no);
        $this->get(route('price-quotes.index', ['status' => 'closed']))->assertOk()->assertDontSee($quote->quote_no);
        $this->get(route('price-quotes.create'))->assertOk();
        $this->get(route('price-quotes.show', $quote))->assertOk()->assertSee('تحويل لفاتورة بيع');
        $this->get(route('price-quotes.print', $quote))->assertOk()->assertSee('عرض سعر')->assertSee('10.00');
        $this->get(route('sales-invoices.create'))->assertOk()->assertSee("querySelector('[data-sale-weight-pool-picker]')", false);
    }

    public function test_description_field_suggests_previous_descriptions_of_this_workspace_only(): void
    {
        $quote = $this->makeQuote();
        $quote->lines()->first()->update(['description' => 'خاتم ذهب عيار 21']);

        foreach (['price-quotes.create', 'sales-invoices.create'] as $route) {
            $html = $this->get(route($route))->assertOk()->getContent();
            $this->assertTrue(str_contains($html, 'id="wp-desc-suggestions"'), $route);
            $this->assertTrue(str_contains($html, '<option value="خاتم ذهب عيار 21">'), $route);
        }

        // مساحة أخرى بنفس الحساب لا ترى بيانات هذا الفرع.
        $this->post(route('workspaces.store'), ['name' => 'فرع آخر', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع آخر')->firstOrFail());
        $html = $this->get(route('price-quotes.create'))->assertOk()->getContent();
        $this->assertFalse(str_contains($html, 'خاتم ذهب عيار 21'));
    }

    public function test_bulk_delete_erases_quote_entries_without_leaving_a_reversal(): void
    {
        $quote = $this->makeQuote();
        $line = $quote->lines()->first();
        $this->post(route('price-quote-returns.store'), ['price_quote_id' => $quote->id, 'weights' => [$line->id => 3]])->assertSessionHasNoErrors();
        $this->assertGreaterThanOrEqual(2, AccountingJournalEntry::count());

        $this->post(route('price-quotes.bulk-destroy'), ['ids' => [$quote->id]])->assertSessionHasNoErrors();

        $this->assertNull(PriceQuote::find($quote->id));
        $this->assertSame(0, AccountingJournalEntry::count());
        $this->assertSame(0, \App\Models\AccountingJournalEntryLine::count());
        $this->assertEqualsWithDelta(0, $this->quoteBalance('12039001'), 0.001);
    }

    public function test_no_stock_payment_methods_are_ordered_cash_card_transfer_and_default_to_their_boxes(): void
    {
        $cash = $this->cashAccount();
        $card = \App\Models\CashAccount::create(['name' => 'صندوق الشبكات', 'is_active' => true]);
        Setting::current()->update(['default_cash_account_id' => $cash->id, 'default_card_account_id' => $card->id]);

        $html = $this->get(route('sales-invoices.create'))->assertOk()->getContent();
        $options = substr($html, strpos($html, 'id="payment-method-select"'));
        $this->assertTrue(strpos($options, 'نقدًا') < strpos($options, 'شبكة') && strpos($options, 'شبكة') < strpos($options, 'تحويل بنكي'));
        $this->assertTrue(str_contains($html, '"cash":'.$cash->id) && str_contains($html, '"card":'.$card->id));
    }

    public function test_partial_return_then_partial_conversion_is_priced_pro_rata_and_never_exceeds_remaining(): void
    {
        $quote = $this->makeQuote();
        $line = $quote->lines()->first();

        $this->post(route('price-quote-returns.store'), ['price_quote_id' => $quote->id, 'weights' => [$line->id => 3]])
            ->assertSessionHasNoErrors();
        $return = PriceQuoteReturn::firstOrFail();
        $this->get(route('price-quote-returns.index'))->assertOk()->assertSee($return->return_no);
        $this->get(route('price-quote-returns.create', ['price_quote_id' => $quote->id]))->assertOk();
        $this->get(route('price-quote-returns.show', $return))->assertOk();
        $this->get(route('price-quote-returns.print', $return))->assertOk()->assertSee('مرتجع عرض سعر');

        $this->post(route('price-quotes.convert', $quote), ['weights' => [$line->id => 8]])->assertSessionHasErrors('weights');
        $this->assertSame(0, SalesInvoice::count());

        $invoice = $this->convert($quote, 4);
        $invoiceLine = $invoice->lines->first();
        $this->assertSame('draft', $invoice->status);
        $this->assertSame('price_quote', $invoice->source_type);
        $this->assertSame($line->id, (int) $invoiceLine->price_quote_line_id);
        $this->assertEqualsWithDelta(2000, (float) $invoice->total, 0.001);
        $this->assertEqualsWithDelta(400, (float) $invoiceLine->manufacturing_fee, 0.001);

        $progress = $this->progress($quote);
        $this->assertSame('partial', $progress['status']);
        $this->assertEqualsWithDelta(4, $progress['totals']['sold'], 0.0001);
        $this->assertEqualsWithDelta(3, $progress['totals']['returned'], 0.0001);
        $this->assertEqualsWithDelta(3, $progress['totals']['remaining'], 0.0001);

        // قرار المالك: مسودة الفاتورة (4 جم) لا تحجب الإرجاع؛ السقف = المعروض − المباع المرحّل − المرتجع (7 جم).
        $this->post(route('price-quote-returns.store'), ['price_quote_id' => $quote->id, 'weights' => [$line->id => 7.001]])
            ->assertSessionHasErrors('weights');
        $this->post(route('price-quote-returns.store'), ['price_quote_id' => $quote->id, 'weights' => [$line->id => 3]])
            ->assertSessionHasNoErrors();
        $this->assertSame('closed', $this->progress($quote)['status']);
        $this->get(route('price-quotes.index', ['status' => 'closed']))->assertOk()->assertSee($quote->quote_no);

        $this->patch(route('price-quote-returns.cancel', $return))->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(3, $this->progress($quote)['totals']['remaining'], 0.0001);
        // رصيد ذمم العرض = قيمة ما بقي لدى العميل بعد المرتجع (4g مسودة لا تؤثر قبل الترحيل).
        $this->assertEqualsWithDelta(array_sum(app(\App\Services\PriceQuoteAccountingService::class)->outstanding($quote->fresh())), $this->quoteBalance('12039001'), 0.001);
    }

    public function test_posting_a_converted_invoice_and_deleting_the_quote_settle_the_receivable(): void
    {
        $quote = $this->makeQuote();
        $line = $quote->lines()->first();
        $this->assertEqualsWithDelta(5000, $this->quoteBalance('12039001'), 0.001);

        $invoice = $this->convert($quote, 4);
        $invoice->update(['payment_method' => 'cash', 'cash_account_id' => $this->cashAccount()->id]);
        app(SalesDocumentPostingService::class)->postSalesInvoice($invoice);
        // بيع 4 من 10: بقي 6/10 من قيمة العرض لدى العميل.
        $this->assertEqualsWithDelta(3000, $this->quoteBalance('12039001'), 0.001);

        $this->post(route('price-quote-returns.store'), ['price_quote_id' => $quote->id, 'weights' => [$line->id => 6]])->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(0, $this->quoteBalance('12039001'), 0.001);
        $this->assertEqualsWithDelta(0, $this->quoteBalance('41019001'), 0.001);
        $this->assertEqualsWithDelta(0, $this->quoteBalance('22090001'), 0.001);
    }

    private function quoteBalance(string $code): float
    {
        $accountId = \App\Models\AccountingAccount::where('code', $code)->value('id');

        return round((float) \Illuminate\Support\Facades\DB::table('accounting_journal_entry_lines as l')
            ->join('accounting_journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('l.accounting_account_id', $accountId)->where('e.status', 'posted')
            ->whereIn('e.source_type', ['price_quote', 'price_quote_adjust'])
            ->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) as bal')->value('bal'), 2);
    }

    public function test_draft_edit_and_cancel_move_the_quantity_and_sales_return_does_not_reopen(): void
    {
        $quote = $this->makeQuote();
        $line = $quote->lines()->first();
        $invoice = $this->convert($quote, 4);
        $this->convert($quote, 2);
        $this->assertEqualsWithDelta(4, $this->progress($quote)['totals']['remaining'], 0.0001);

        $this->get(route('sales-invoices.edit', $invoice))->assertOk()->assertSee('price_quote_line_id');

        // تعديل الوزن: لا يتجاوز الباقي (4 + وزن الفاتورة نفسها).
        $this->put(route('sales-invoices.update', $invoice), $this->invoicePayload($line->id, 8.5))->assertSessionHasErrors('weights');
        $this->put(route('sales-invoices.update', $invoice), $this->invoicePayload($line->id, 8))->assertSessionHasNoErrors();
        $this->assertSame('closed', $this->progress($quote)['status']);

        $this->patch(route('sales-invoices.cancel', $invoice))->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(8, $this->progress($quote)['totals']['remaining'], 0.0001);

        // ترحيل ثم مرتجع بيع: الذهب عاد للمحل، فيبقى «مباعًا» في العرض.
        $posted = SalesInvoice::where('status', 'draft')->firstOrFail();
        $cash = $this->cashAccount();
        $posted->update(['payment_method' => 'cash', 'cash_account_id' => $cash->id]);
        app(SalesDocumentPostingService::class)->postSalesInvoice($posted);
        $this->post(route('sales-returns.store'), [
            'source_invoice_id' => $posted->id, 'return_date' => now()->toDateString(), 'settlement_type' => 'cash_refund',
            'cash_account_id' => $cash->id,
            'weight_lines' => [['sales_invoice_line_id' => $posted->lines()->first()->id, 'weight_g_returned' => 2]],
        ])->assertSessionHasNoErrors();
        app(SalesDocumentPostingService::class)->postSalesReturn(SalesReturn::latest('id')->firstOrFail());

        $progress = $this->progress($quote);
        $this->assertEqualsWithDelta(2, $progress['totals']['sold'], 0.0001);
        $this->assertEqualsWithDelta(2, $progress['totals']['sales_returned'], 0.0001);
        $this->assertEqualsWithDelta(8, $progress['totals']['remaining'], 0.0001);
        $this->assertSame(0, CategoryWeightMovement::count());
        $this->get(route('price-quotes.show', $quote))->assertOk();
    }

    public function test_shrinking_a_converted_line_rescales_its_price_and_posting_needs_a_payment(): void
    {
        $quote = $this->makeQuote();
        $line = $quote->lines()->first();
        $invoice = $this->convert($quote, 4);

        $payload = $this->invoicePayload($line->id, 1);
        $payload['lines'][0]['sale_price'] = (float) $invoice->lines()->first()->unit_price;
        $this->put(route('sales-invoices.update', $invoice), $payload)->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(500, (float) $invoice->lines()->first()->unit_price, 0.01);

        $invoice->update(['payment_method' => null, 'cash_account_id' => null]);
        $this->patch(route('sales-invoices.post', $invoice))->assertSessionHas('error');
        $this->assertSame('draft', $invoice->refresh()->status);
    }

    public function test_quote_link_cannot_be_forged_or_moved_to_another_category(): void
    {
        $quote = $this->makeQuote();
        $line = $quote->lines()->first();

        // فاتورة يدوية ترسل معرّف سطر عرض: يُتجاهل.
        $this->post(route('sales-invoices.store'), $this->invoicePayload($line->id, 1))->assertSessionHasNoErrors();
        $this->assertNull(SalesInvoice::latest('id')->first()->lines->first()->price_quote_line_id);
        $this->assertSame('open', $this->progress($quote)['status']);

        $invoice = $this->convert($quote, 4);
        $other = ProductCategory::create([
            'name' => 'عيار 18', 'code_prefix' => 'P8', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 18,
        ]);
        $payload = $this->invoicePayload($line->id, 4);
        $payload['lines'][0]['product_category_id'] = $other->id;
        $this->put(route('sales-invoices.update', $invoice), $payload)->assertSessionHasErrors('lines');
    }

    public function test_payment_method_is_required_shown_on_print_and_carried_to_the_invoice(): void
    {
        $payload = [
            'customer_type' => 'walk_in', 'walk_in_name' => 'زبون', 'walk_in_phone' => '0500000000',
            'lines' => [['product_category_id' => $this->category->id, 'weight_g' => 10, 'sale_price' => 5000, 'gold_price_per_gram' => 400]],
        ];
        $this->post(route('price-quotes.store'), $payload)->assertSessionHasErrors('payment_method');
        $this->post(route('price-quotes.store'), $payload + ['payment_method' => 'bitcoin'])->assertSessionHasErrors('payment_method');
        $this->assertSame(0, PriceQuote::count());

        $card = \App\Models\CashAccount::create(['name' => 'صندوق الشبكات', 'type' => 'bank', 'is_active' => true]);
        Setting::current()->update(['default_card_account_id' => $card->id]);

        $this->post(route('price-quotes.store'), $payload + ['payment_method' => 'card'])->assertSessionHasNoErrors();
        $quote = PriceQuote::firstOrFail();
        $this->assertSame('card', $quote->payment_method);

        $this->get(route('price-quotes.show', $quote))->assertOk()->assertSee('شبكة');
        $this->get(route('price-quotes.print', $quote))->assertOk()->assertSee('شبكة');

        $this->post(route('price-quotes.convert', $quote), ['weights' => [$quote->lines()->first()->id => 4]])->assertSessionHasNoErrors();
        $invoice = SalesInvoice::firstOrFail();
        $this->assertSame('card', $invoice->payment_method);
        $this->assertSame($card->id, (int) $invoice->cash_account_id);
    }

    public function test_walk_in_identity_is_still_required_when_converting_above_the_cash_threshold(): void
    {
        $quote = $this->makeQuote();
        Setting::current()->update(['cash_transaction_threshold' => 1000]);

        $this->post(route('price-quotes.convert', $quote), ['weights' => [$quote->lines()->first()->id => 4]])
            ->assertSessionHasErrors('walk_in_identity_number');
        $this->assertSame(0, SalesInvoice::count());
        $this->assertEqualsWithDelta(10, $this->progress($quote)['totals']['remaining'], 0.0001);
    }

    public function test_pages_exist_only_in_the_no_stock_workspace(): void
    {
        $this->get(route('dashboard'))->assertOk()->assertSee(route('price-quotes.index'));

        CurrentWorkspace::set(Workspace::findOrFail($this->mainWorkspaceId));
        $this->withSession(['current_workspace_id' => $this->mainWorkspaceId]);

        foreach (['price-quotes.index', 'price-quotes.create', 'price-quote-returns.index', 'price-quote-returns.create'] as $route) {
            $this->get(route($route))->assertNotFound();
        }
        $this->get(route('dashboard'))->assertOk()->assertDontSee(route('price-quotes.index'));
    }

    public function test_customer_document_is_saved_printed_and_copied_to_the_invoice(): void
    {
        $quote = $this->makeQuote();
        $quote->update(['walk_in_identity_type' => 'gcc_id', 'walk_in_identity_number' => 'G1234567']);

        $this->get(route('price-quotes.create'))->assertOk()->assertSee('name="walk_in_identity_type"', false)->assertSee('هوية خليجية');
        $this->get(route('price-quotes.print', $quote))->assertOk()->assertSee('هوية خليجية — G1234567');
        $this->get(route('sales-invoices.create'))->assertOk()->assertSee('walk-in-document-field');

        $line = $quote->lines()->first();
        $this->post(route('price-quotes.convert', $quote), ['weights' => [$line->id => 4]])->assertSessionHasNoErrors();

        $invoice = SalesInvoice::firstOrFail();
        $this->assertSame('gcc_id', $invoice->walk_in_identity_type);
        $this->assertSame('G1234567', $invoice->walk_in_identity_number);
        $this->get(route('sales-invoices.show', $invoice))->assertOk()->assertSee('هوية خليجية — G1234567');
        // فاتورة البيع في «وزن بدون مخزون» تُطبع بقالب فاتورة البيع العادي مع ترويسة الشركة ووثيقة المشتري.
        $html = $this->get(route('sales-invoices.print', $invoice))->assertOk()->getContent();
        foreach (['company-header', 'فاتورة بيع مبسطة', 'هوية خليجية — G1234567'] as $needle) {
            $this->assertTrue(str_contains($html, $needle), 'invoice print misses: '.$needle);
        }
        $this->assertFalse(str_contains($html, 'مساحة الشعار والعنوان المطبوعين مسبقًا'));
        $this->assertTrue(str_contains($html, 'size: A5 landscape;'), 'no-stock invoice must print on A5 landscape like the other branches');
    }

    public function test_quote_delete_is_blocked_by_a_live_invoice_and_removes_its_returns(): void
    {
        $quote = $this->makeQuote();
        $line = $quote->lines()->first();
        $this->post(route('price-quotes.convert', $quote), ['weights' => [$line->id => 4]])->assertSessionHasNoErrors();

        $this->delete(route('price-quotes.destroy', $quote))->assertSessionHasErrors('quote');
        $this->assertSame(1, PriceQuote::count());

        SalesInvoice::firstOrFail()->update(['status' => 'canceled']);
        $this->post(route('price-quote-returns.store'), ['price_quote_id' => $quote->id, 'weights' => [$line->id => 1]])->assertSessionHasNoErrors();
        $this->assertSame(1, PriceQuoteReturn::count());
        $this->get(route('price-quotes.show', $quote))->assertOk()->assertSee('data-confirm="حذف عرض السعر', false);

        $this->delete(route('price-quotes.destroy', $quote))->assertRedirect(route('price-quotes.index'));
        $this->assertSame(0, PriceQuote::count());
        $this->assertSame(0, PriceQuoteReturn::count());
        $this->get(route('sales-invoices.show', SalesInvoice::firstOrFail()))->assertOk();
    }

    private function makeQuote(): PriceQuote
    {
        $this->post(route('price-quotes.store'), [
            'customer_type' => 'walk_in', 'payment_method' => 'cash', 'walk_in_name' => 'زبون', 'walk_in_phone' => '0500000000',
            'lines' => [['product_category_id' => $this->category->id, 'weight_g' => 10, 'sale_price' => 5000, 'gold_price_per_gram' => 400]],
        ])->assertSessionHasNoErrors();

        return PriceQuote::latest('id')->firstOrFail();
    }

    private function convert(PriceQuote $quote, float $weight): SalesInvoice
    {
        $this->post(route('price-quotes.convert', $quote), ['weights' => [$quote->lines()->first()->id => $weight]])
            ->assertSessionHasNoErrors()->assertRedirect();

        return SalesInvoice::with('lines')->latest('id')->firstOrFail();
    }

    private function invoicePayload(int $quoteLineId, float $weight): array
    {
        return [
            'customer_type' => 'walk_in', 'walk_in_name' => 'زبون', 'tax_mode' => 'inclusive',
            'lines' => [[
                'line_type' => 'weight_pool', 'price_quote_line_id' => $quoteLineId, 'product_category_id' => $this->category->id,
                'weight_g' => $weight, 'sale_price' => $weight * 500, 'gold_price_per_gram' => 400,
            ]],
        ];
    }

    private function progress(PriceQuote $quote): array
    {
        return app(PriceQuoteService::class)->progress($quote);
    }

    private function cashAccount(): CashAccount
    {
        return CashAccount::create([
            'name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true,
            'ledger_account_id' => \App\Models\AccountingAccount::where('code', 'like', '1207%')->where('is_group', false)->value('id'),
        ]);
    }
}
