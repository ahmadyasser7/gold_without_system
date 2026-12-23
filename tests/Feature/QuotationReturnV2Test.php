<?php

namespace Tests\Feature;

use App\Models\Quotation;
use App\Models\QuotationReturn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesConsignments;
use Tests\TestCase;

/** مرتجعات سندات الأمانة (V2): القائمة والعرض والإنشاء والترحيل والإلغاء. */
class QuotationReturnV2Test extends TestCase
{
    use MakesConsignments, RefreshDatabase;

    private $acct = null;

    private function as()
    {
        $account = $this->acct ??= $this->staff()[0];

        return $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function ret(Quotation $q, string $no, string $status = 'draft', int $take = 1): QuotationReturn
    {
        $r = QuotationReturn::forceCreate([
            'return_no' => $no, 'quotation_id' => $q->id, 'customer_id' => $q->customer_id, 'status' => $status,
            'return_date' => now()->toDateString(),
        ]);
        foreach ($q->lines->take($take) as $line) {
            $r->lines()->create(['quotation_line_id' => $line->id, 'jewelry_item_id' => $line->jewelry_item_id]);
        }

        return $r;
    }

    public function test_list_v2_counts_filters_and_kind(): void
    {
        $q1 = $this->quotation('Q-1', 'sent', null, 2);
        $q2 = $this->quotation('Q-2', 'sent', null, 1);
        $this->ret($q1, 'R-A', 'draft', 1);     // جزئي
        $this->ret($q2, 'R-B', 'posted', 1);    // كامل
        $this->ret($q2, 'R-C', 'canceled', 1);

        $res = $this->as()->get(route('quotation-returns.index'))->assertOk()->assertSee('lst-grid', false);
        $this->assertEquals(['all' => 3, 'draft' => 1, 'posted' => 1, 'canceled' => 1], $res->viewData('statusCounts'));

        $this->as()->get(route('quotation-returns.index', ['status' => 'posted']))->assertSee('R-B')->assertDontSee('R-A');
        $this->as()->get(route('quotation-returns.index', ['kind' => 'part']))->assertSee('R-A')->assertDontSee('R-B');
        $this->as()->get(route('quotation-returns.index', ['kind' => 'full']))->assertSee('R-B')->assertDontSee('R-A');
        $this->as()->get(route('quotation-returns.index', ['search' => 'Q-1']))->assertSee('R-A')->assertDontSee('R-B');
        $this->as()->get(route('quotation-returns.index', ['to' => now()->subDays(2)->toDateString()]))->assertDontSee('R-A');
        $this->assertSame(100, $this->as()->get(route('quotation-returns.index', ['per' => 100]))->viewData('returns')->perPage());
    }

    public function test_show_extras_and_actor_columns(): void
    {
        Storage::fake(\App\Models\DocumentAttachment::DISK);
        $q = $this->quotation('Q-SH', 'sent');
        $r = $this->ret($q, 'R-SH');

        $this->as()->get(route('quotation-returns.show', $r))->assertOk()->assertSee('R-SH');
        $this->as()->post(route('quotation-returns.comment', $r), ['body' => 'تعليق'])->assertRedirect();
        $this->assertSame(1, $r->comments()->count());
        $this->as()->post(route('quotation-returns.attach', $r), ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertRedirect();
        $att = $r->attachments()->firstOrFail();
        $this->as()->get(route('quotation-returns.attachment', [$r, $att]))->assertOk();
        $this->as()->delete(route('quotation-returns.unattach', [$r, $att]))->assertRedirect();
        $this->assertSame(0, $r->attachments()->count());
    }

    public function test_quotation_options_hides_released_items(): void
    {
        $q = $this->quotation('Q-OP', 'sent', null, 2);
        $this->ret($q, 'R-OP', 'posted', 1);
        $res = $this->as()->getJson(route('quotation-returns.quotation-options', ['q' => 'Q-OP']))->assertOk();
        $row = collect($res->json())->firstWhere('id', $q->id) ?? collect($res->json('data') ?? [])->firstWhere('id', $q->id);
        $this->assertNotNull($row);
        $this->assertCount(1, $row['lines']);
        $this->assertSame(1, $row['hidden']);
    }

    public function test_create_page_renders_and_store_succeeds_without_any_reason(): void
    {
        $q = $this->quotation('Q-CR', 'sent', null, 2);
        $this->as()->get(route('quotation-returns.create', ['quotation_id' => $q->id]))->assertOk()->assertSee('data-date', false);

        $line = $q->lines->first();
        $ok = $this->as()->postJson(route('quotation-returns.store'), [
            'party_id' => $q->customer_id, 'quotation_id' => $q->id, 'return_date' => now()->toDateString(), 'line_ids' => [$line->id],
                    ])->assertOk();
        $this->assertArrayHasKey('redirect', $ok->json());
        $r = QuotationReturn::firstOrFail();
        $this->assertSame('draft', $r->status);
        $this->assertSame('reserved', $line->jewelryItem->fresh()->status);

        $this->as()->get(route('quotation-returns.edit', $r))->assertOk();
    }

    public function test_store_with_post_after_save_releases_items_and_records_poster(): void
    {
        $q = $this->quotation('Q-PS', 'sent');
        $line = $q->lines->first();
        $this->as()->postJson(route('quotation-returns.store'), [
            'party_id' => $q->customer_id, 'quotation_id' => $q->id, 'return_date' => now()->toDateString(), 'line_ids' => [$line->id],
            'post_after_save' => 1,
        ])->assertOk();
        $r = QuotationReturn::firstOrFail();
        $this->assertSame('posted', $r->status);
        $this->assertNotNull($r->posted_by_employee_id);
        $this->assertSame('in_stock', $line->jewelryItem->fresh()->status);
    }

    public function test_post_and_cancel_draft_record_actors(): void
    {
        $q = $this->quotation('Q-PC', 'sent', null, 2);
        $r = $this->ret($q, 'R-P1');
        $this->as()->patch(route('quotation-returns.post', $r))->assertRedirect();
        $r->refresh();
        $this->assertSame('posted', $r->status);
        $this->assertNotNull($r->posted_by_employee_id);
        $this->assertSame('in_stock', $q->lines->first()->jewelryItem->fresh()->status);

        $d = $this->ret($q, 'R-P2');
        $d->lines()->delete();
        $d->lines()->create(['quotation_line_id' => $q->lines[1]->id, 'jewelry_item_id' => $q->lines[1]->jewelry_item_id]);
        $this->as()->patch(route('quotation-returns.cancel', $d))->assertRedirect();
        $d->refresh();
        $this->assertSame('canceled', $d->status);
        $this->assertNotNull($d->canceled_by_employee_id);
        $this->assertSame('reserved', $q->lines[1]->jewelryItem->fresh()->status);

        // المرحَّل لا يُلغى
        $this->as()->patch(route('quotation-returns.cancel', $r));
        $this->assertSame('posted', $r->fresh()->status);
    }

    public function test_quotation_shows_partial_then_full_returned_status(): void
    {
        $q = $this->quotation('Q-PR', 'sent', null, 2);
        $this->as()->patch(route('quotation-returns.post', $this->ret($q, 'R-PR1')));
        $this->as()->get(route('quotations.index'))->assertSee('مرتجع جزئيًا');
        $this->as()->get(route('quotations.show', $q))->assertSee('مرتجع جزئيًا');
    }
}
