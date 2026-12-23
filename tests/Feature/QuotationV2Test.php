<?php

namespace Tests\Feature;

use App\Models\Quotation;
use App\Models\SalesInvoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesConsignments;
use Tests\TestCase;

/** سندات الأمانة (V2): القائمة والعرض والإنشاء والتحويل والإلغاء. */
class QuotationV2Test extends TestCase
{
    use MakesConsignments, RefreshDatabase;

    private $acct = null;

    private function as(array $actions = ['view', 'create', 'post', 'cancel', 'print'])
    {
        $account = $this->acct ??= $this->staff($actions)[0];

        return $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_list_serves_v2_with_counts_and_filters(): void
    {
        $this->quotation('Q-A', 'sent');
        $this->quotation('Q-B', 'approved');
        $this->quotation('Q-C', 'canceled');
        $this->quotation('Q-D', 'sent', null, 1, ['valid_until' => now()->subDays(3)->toDateString()]);

        $res = $this->as()->get(route('quotations.index'))->assertOk()->assertSee('lst-grid', false);
        $this->assertEquals(['all' => 4, 'sent' => 3, 'converted' => 0, 'canceled' => 1], $res->viewData('statusCounts'));

        $res = $this->as()->get(route('quotations.index', ['status' => 'canceled']))->assertOk();
        $res->assertSee('Q-C')->assertDontSee('Q-A');
        $this->assertSame(4, $res->viewData('statusCounts')['all']);

        $res = $this->as()->get(route('quotations.index', ['valid' => 'overdue']))->assertOk();
        $res->assertSee('Q-D')->assertDontSee('Q-A');
        $res = $this->as()->get(route('quotations.index', ['valid' => 'valid']))->assertOk();
        $res->assertSee('Q-A')->assertDontSee('Q-D')->assertDontSee('Q-C');

        $this->as()->get(route('quotations.index', ['search' => 'Q-C']))->assertOk()->assertSee('Q-C')->assertDontSee('Q-A');
        $this->as()->get(route('quotations.index', ['from' => now()->addDay()->toDateString()]))->assertOk()->assertDontSee('Q-A');
        $this->assertSame(20, $this->as()->get(route('quotations.index', ['per' => 7]))->viewData('quotations')->perPage());
        $this->assertSame(50, $this->as()->get(route('quotations.index', ['per' => 50]))->viewData('quotations')->perPage());
    }

    public function test_overdue_quotation_stays_active_and_can_convert_and_be_returned(): void
    {
        $q = $this->quotation('Q-OD', 'sent', null, 1, ['valid_until' => now()->subDays(30)->toDateString()]);
        $this->as()->get(route('quotations.show', $q))->assertOk()->assertSee('تجاوز تاريخ الصلاحية');
        $line = $q->lines->first();
        $this->as()->postJson(route('quotation-returns.store'), ['party_id' => $q->customer_id, 'quotation_id' => $q->id, 'return_date' => now()->toDateString(), 'line_ids' => [$line->id]])->assertOk();
        $this->as()->post(route('quotations.convert', $q), ['tax_mode' => 'none'])->assertRedirect();
        $this->assertSame('converted', $q->fresh()->status);
    }

    public function test_old_ui_without_cookie(): void
    {
        [$account] = $this->staff();
        $this->actingAs($account)->get(route('quotations.index'))->assertOk()->assertDontSee('lst-grid', false);
    }

    public function test_show_page_extras_and_attachments(): void
    {
        Storage::fake(\App\Models\DocumentAttachment::DISK);
        $q = $this->quotation('Q-S', 'sent', null, 2);

        $res = $this->as()->get(route('quotations.show', $q))->assertOk()->assertSee('Q-S');
        $this->assertSame(2, $res->viewData('quotation')->lines->count());

        $this->as()->post(route('quotations.comment', $q), ['body' => '  ملاحظة  '])->assertRedirect();
        $this->assertSame('ملاحظة', $q->comments()->firstOrFail()->body);
        $this->as()->post(route('quotations.comment', $q), ['body' => ''])->assertSessionHasErrors('body');

        $this->as()->post(route('quotations.attach', $q), ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertRedirect();
        $att = $q->attachments()->firstOrFail();
        $this->as()->get(route('quotations.attachment', [$q, $att]))->assertOk();
        $this->as()->delete(route('quotations.unattach', [$q, $att]))->assertRedirect();
        $this->assertSame(0, $q->attachments()->count());

        [$none] = $this->staff([]);
        $this->actingAs($none)->post(route('quotations.comment', $q), ['body' => 'x'])->assertForbidden();
    }

    public function test_create_page_renders_and_store_json_success_reserves_items(): void
    {
        $customer = $this->customer();
        $item = $this->stockItem('NEW-1');
        $this->as()->get(route('quotations.create'))->assertOk()->assertSee('data-date', false);

        $res = $this->as()->postJson(route('quotations.store'), [
            'party_id' => $customer->id, 'valid_until' => now()->addDays(5)->toDateString(), 'tax_mode' => 'none',
            'lines' => [['jewelry_item_id' => $item->id, 'unit_price' => 1200]],
        ])->assertOk();
        $this->assertArrayHasKey('redirect', $res->json());
        $this->assertSame('reserved', $item->fresh()->status);
        $this->assertSame(1, Quotation::count());
    }

    public function test_store_returns_422_json_for_missing_party_and_lines(): void
    {
        $res = $this->as()->postJson(route('quotations.store'), ['tax_mode' => 'none'])->assertStatus(422);
        $this->assertArrayHasKey('party_id', $res->json('errors'));
        $this->assertArrayHasKey('lines', $res->json('errors'));
        $this->assertSame(0, Quotation::count());
    }

    public function test_convert_creates_draft_invoice_and_marks_converted(): void
    {
        $q = $this->quotation('Q-CV', 'sent');
        $this->as()->post(route('quotations.convert', $q), ['tax_mode' => 'none'])->assertRedirect();
        $this->assertSame('converted', $q->fresh()->status);
        $inv = SalesInvoice::where('source_type', 'quotation')->where('source_id', $q->id)->firstOrFail();
        $this->assertSame('draft', $inv->status);

        $this->as()->get(route('quotations.show', $q))->assertOk()->assertSee($inv->invoice_no);
        $canceled = $this->quotation('Q-CX', 'canceled');
        $this->as()->post(route('quotations.convert', $canceled), ['tax_mode' => 'none'])->assertSessionHas('error');
        $this->assertSame(1, SalesInvoice::count());
    }

    public function test_cancel_records_actor_and_releases_items(): void
    {
        $q = $this->quotation('Q-CN', 'sent');
        $this->as()->patch(route('quotations.cancel', $q))->assertRedirect();
        $q->refresh();
        $this->assertSame('canceled', $q->status);
        $this->assertNotNull($q->canceled_by_employee_id);
        $this->assertSame('in_stock', $q->lines()->first()->jewelryItem->status);
    }

    public function test_import_json_returns_422_when_nothing_matches(): void
    {
        $this->as()->postJson(route('quotations.import.upload'), [])->assertStatus(422);
    }
}
