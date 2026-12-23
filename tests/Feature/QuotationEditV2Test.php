<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\EmployeePagePermission;
use App\Models\ItemMovement;
use App\Models\Quotation;
use App\Models\QuotationLine;
use App\Models\QuotationReturn;
use App\Models\QuotationReturnLine;
use App\Support\QuotationProfit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesConsignments;
use Tests\TestCase;

/** تعديل سند الأمانة (V2) وربح السند: مقارنة الأسطر، انتقالات الحجز، المنع المادي، تنبيه المستندات المرتبطة، سجل النشاط. */
class QuotationEditV2Test extends TestCase
{
    use MakesConsignments, RefreshDatabase;

    private $acct = null;

    private function as(array $actions = ['view', 'create', 'edit', 'post', 'cancel', 'print'], bool $profit = true)
    {
        if (! $this->acct) {
            [$this->acct, $emp] = $this->staff($actions);
            if ($profit) {
                EmployeePagePermission::create(['employee_id' => $emp->id, 'page_key' => 'quotation_profit', 'actions' => ['view']]);
            }
        }

        return $this->actingAs($this->acct)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function payload(Quotation $q, array $lines, array $extra = []): array
    {
        return $extra + [
            'party_id' => $q->customer_id, 'valid_until' => now()->addDays(10)->toDateString(), 'tax_mode' => $q->tax_mode,
            'lines' => $lines,
        ];
    }

    public function test_edit_page_renders_with_locked_state_and_save_button(): void
    {
        $q = $this->quotation('Q-E1', 'sent', null, 2);
        $this->as()->get(route('quotations.edit', $q))->assertOk()->assertSee('تعديل سند أمانة Q-E1')->assertSee('حفظ التعديلات')->assertSee('name="_method"', false);
        $this->as()->get(route('quotations.show', $q))->assertOk()->assertSee('id="bEdit"', false)->assertSee('id="bProfit"', false);
    }

    public function test_edit_adds_removes_and_reprices_lines_with_reservation_transitions(): void
    {
        $q = $this->quotation('Q-E2', 'sent', null, 2);
        [$l1, $l2] = [$q->lines[0], $q->lines[1]];
        $new = $this->stockItem('Q-E2-NEW');

        $res = $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [
            ['jewelry_item_id' => $l1->jewelry_item_id, 'unit_price' => 1500],   // سعر تغيّر
            ['jewelry_item_id' => $new->id, 'unit_price' => 700],                // إضافة
        ], ['notes' => 'معدّل']))->assertOk();
        $this->assertArrayHasKey('redirect', $res->json());

        $this->assertSame('reserved', $new->fresh()->status);                    // الإضافة تحجز
        $this->assertSame('in_stock', $l2->jewelryItem->fresh()->status);        // الحذف يحرّر
        $this->assertNull(QuotationLine::find($l2->id));
        $this->assertSame('1500.00', (string) $l1->fresh()->unit_price);
        $this->assertSame('1500.00', (string) $l1->fresh()->line_total);
        $q->refresh();
        $this->assertSame('2200.00', (string) $q->total);                        // 1500 + 700 (بدون ضريبة)
        $this->assertSame('معدّل', $q->notes);
        $this->assertSame('sent', $q->status);

        $this->assertSame(1, ItemMovement::where('ref_type', 'quotation')->where('ref_id', $q->id)->where('jewelry_item_id', $new->id)->where('movement_type', 'reserved')->count());
        $this->assertSame(1, ItemMovement::where('ref_type', 'quotation')->where('ref_id', $q->id)->where('jewelry_item_id', $l2->jewelry_item_id)->where('movement_type', 'released')->count());

        $log = ActivityLog::where('subject_type', Quotation::class)->where('subject_id', $q->id)->where('action', 'document_edit')->firstOrFail();
        $this->assertNotNull($log->employee_id);
        $this->assertSame(['Q-E2-NEW'], $log->properties['added']);
        $this->assertSame(['Q-E2-I2'], $log->properties['removed']);
        $this->assertSame(1500, (int) $log->properties['price_changed'][0]['to']);
        $this->assertSame(2000.0, (float) $log->properties['total_before']);
        $this->assertSame(2200.0, (float) $log->properties['total_after']);
    }

    public function test_edit_recomputes_vat_for_tax_mode_change(): void
    {
        $q = $this->quotation('Q-E3', 'sent', null, 1);
        $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [['jewelry_item_id' => $q->lines[0]->jewelry_item_id, 'unit_price' => 1000]], ['tax_mode' => 'exclusive']))->assertOk();
        $q->refresh();
        $this->assertSame('exclusive', $q->tax_mode);
        $this->assertSame('150.00', (string) $q->tax);
        $this->assertSame('1150.00', (string) $q->total);
    }

    public function test_no_change_is_a_noop_without_log(): void
    {
        $q = $this->quotation('Q-E4', 'sent', null, 1);
        $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [['jewelry_item_id' => $q->lines[0]->jewelry_item_id, 'unit_price' => 1000]], ['valid_until' => $q->valid_until->toDateString()]))->assertOk();
        $this->assertSame(0, ActivityLog::where('subject_type', Quotation::class)->where('action', 'document_edit')->count());
    }

    public function test_cannot_remove_or_reprice_sold_item_with_reason(): void
    {
        $q = $this->quotation('Q-E5', 'sent', null, 2);
        $sold = $q->lines[0]->jewelryItem;
        $sold->update(['status' => 'sold']);
        $keep = $q->lines[1];

        $res = $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [['jewelry_item_id' => $keep->jewelry_item_id, 'unit_price' => 1000]]))->assertStatus(422);
        $this->assertStringContainsString('لم تعد محجوزة', $res->json('errors.lines.0'));
        $this->assertNotNull(QuotationLine::find($q->lines[0]->id));

        $res = $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [
            ['jewelry_item_id' => $sold->id, 'unit_price' => 5], ['jewelry_item_id' => $keep->jewelry_item_id, 'unit_price' => 1000],
        ]))->assertStatus(422);
        $this->assertArrayHasKey('lines.0.unit_price', $res->json('errors'));
        $this->assertSame('1000.00', (string) $q->lines[0]->fresh()->unit_price);
    }

    public function test_line_with_return_draft_cannot_be_removed_but_can_be_repriced_and_warning_is_shown(): void
    {
        $q = $this->quotation('Q-E6', 'sent', null, 2);
        $linked = $q->lines[0];
        $r = QuotationReturn::forceCreate(['return_no' => 'QR-E6', 'customer_id' => $q->customer_id, 'quotation_id' => $q->id, 'return_date' => now()->toDateString(), 'status' => 'draft']);
        QuotationReturnLine::forceCreate(['quotation_return_id' => $r->id, 'quotation_line_id' => $linked->id, 'jewelry_item_id' => $linked->jewelry_item_id]);

        $this->as()->get(route('quotations.edit', $q))->assertOk()->assertSee('السند مرتبط بـ1 مستند')->assertSee('QR-E6');

        $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [['jewelry_item_id' => $q->lines[1]->jewelry_item_id, 'unit_price' => 1000]]))
            ->assertStatus(422)->assertJsonPath('errors.lines.0', fn ($m) => str_contains($m, 'QR-E6'));

        $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [
            ['jewelry_item_id' => $linked->jewelry_item_id, 'unit_price' => 900], ['jewelry_item_id' => $q->lines[1]->jewelry_item_id, 'unit_price' => 1000],
        ]))->assertOk();
        $this->assertSame('900.00', (string) $linked->fresh()->unit_price);
        $log = ActivityLog::where('subject_id', $q->id)->where('action', 'document_edit')->firstOrFail();
        $this->assertSame(1, $log->properties['linked_documents']);

        // تغيير العميل ممنوع مع وجود مرتجع مرتبط
        $other = $this->customer('عميل آخر');
        $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [
            ['jewelry_item_id' => $linked->jewelry_item_id, 'unit_price' => 900], ['jewelry_item_id' => $q->lines[1]->jewelry_item_id, 'unit_price' => 1000],
        ], ['party_id' => $other->id]))->assertStatus(422)->assertJsonValidationErrors('party_id');
    }

    public function test_converted_quotation_allows_header_edit_only_and_keeps_lines(): void
    {
        $q = $this->quotation('Q-E7', 'sent', null, 1);
        $this->as()->post(route('quotations.convert', $q), ['tax_mode' => 'none'])->assertRedirect();
        $item = $q->lines[0]->jewelryItem;
        $newItem = $this->stockItem('Q-E7-X');

        $this->as()->get(route('quotations.edit', $q))->assertOk()->assertSee('السند محوَّل لفاتورة')->assertSee('السند مرتبط بـ1 مستند');
        $this->as()->putJson(route('quotations.update', $q), ['valid_until' => now()->addDays(40)->toDateString(), 'notes' => 'تمديد', 'lines' => [['jewelry_item_id' => $newItem->id, 'unit_price' => 5]]])->assertOk();

        $q->refresh();
        $this->assertSame('converted', $q->status);
        $this->assertSame('تمديد', $q->notes);
        $this->assertSame(1, $q->lines()->count());
        $this->assertSame('in_stock', $newItem->fresh()->status);            // لم تُحجز
        $this->assertSame('reserved', $item->fresh()->status);
    }

    public function test_added_item_must_be_in_stock_and_duplicates_rejected(): void
    {
        $q = $this->quotation('Q-E8', 'sent', null, 1);
        $busy = $this->stockItem('Q-E8-B', ['status' => 'reserved']);
        $base = ['jewelry_item_id' => $q->lines[0]->jewelry_item_id, 'unit_price' => 1000];
        $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [$base, ['jewelry_item_id' => $busy->id, 'unit_price' => 10]]))
            ->assertStatus(422)->assertJsonValidationErrors('lines.1.jewelry_item_id');
        $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [$base, $base]))->assertStatus(422)->assertJsonValidationErrors('lines.1.jewelry_item_id');
        $this->as()->putJson(route('quotations.update', $q), $this->payload($q, []))->assertStatus(422)->assertJsonValidationErrors('lines');
    }

    public function test_returned_line_is_untouched_and_item_can_be_readded_as_new_line(): void
    {
        $q = $this->quotation('Q-E9', 'sent', null, 2);
        $ret = $q->lines[0];
        $ret->update(['released_at' => now()]);
        $ret->jewelryItem->update(['status' => 'in_stock']);

        $this->as()->putJson(route('quotations.update', $q), $this->payload($q, [
            ['jewelry_item_id' => $q->lines[1]->jewelry_item_id, 'unit_price' => 1000], ['jewelry_item_id' => $ret->jewelry_item_id, 'unit_price' => 800],
        ]))->assertOk();
        $this->assertNotNull($ret->fresh()->released_at);
        $this->assertSame(3, $q->lines()->count());
        $this->assertSame('reserved', $ret->jewelryItem->fresh()->status);
    }

    public function test_edit_requires_edit_permission(): void
    {
        $q = $this->quotation('Q-E10', 'sent', null, 1);
        $this->as(['view'])->get(route('quotations.edit', $q))->assertForbidden();
        $this->as(['view'])->putJson(route('quotations.update', $q), [])->assertForbidden();
    }

    public function test_old_ui_edit_redirects_back(): void
    {
        $q = $this->quotation('Q-E11', 'sent', null, 1);
        [$account] = $this->staff(['view', 'edit']);
        $this->actingAs($account)->get(route('quotations.edit', $q))->assertRedirect(route('quotations.show', $q));
    }

    public function test_profit_endpoint_matches_calculation_and_needs_permission(): void
    {
        $q = $this->quotation('Q-P1', 'sent', null, 2, ['tax_mode' => 'exclusive']);
        $q->lines[1]->jewelryItem->update(['condition' => 'used', 'cost' => 600]);
        $q->lines[1]->update(['unit_price' => 1000, 'line_total' => 1000]);

        $res = $this->as()->getJson(route('quotations.profit', $q))->assertOk();
        $t = $res->json('totals');
        $this->assertSame(2000.0, (float) $t['net']);
        $this->assertSame(1200.0, (float) $t['cost']);
        $this->assertSame(800.0, (float) $t['profit']);
        $this->assertSame(210.0, (float) $t['tax']);             // 150 جديدة + 60 مستعملة على الهامش
        $this->assertSame(40.0, (float) $t['margin']);
        $this->assertCount(2, $res->json('rows'));

        $q->lines[0]->update(['released_at' => now()]);
        $this->assertSame(1, $this->as()->getJson(route('quotations.profit', $q))->json('totals.count'));

        $this->acct = null;
        $this->as(['view', 'edit'], false)->getJson(route('quotations.profit', $q))->assertForbidden();
    }

    public function test_profit_compute_inclusive_and_negative(): void
    {
        $r = QuotationProfit::compute([['code' => 'A', 'name' => 'a', 'price' => 1000, 'cost' => 600, 'condition' => 'new']], 'inclusive');
        $this->assertSame(869.57, $r['totals']['net']);
        $this->assertSame(269.57, $r['totals']['profit']);
        $r = QuotationProfit::compute([['code' => 'A', 'name' => 'a', 'price' => 500, 'cost' => 600, 'condition' => 'new']], 'none');
        $this->assertSame(-100.0, $r['totals']['profit']);
        $this->assertSame(-20.0, $r['totals']['margin']);
    }

    public function test_show_hides_edit_and_profit_without_permissions(): void
    {
        $q = $this->quotation('Q-E12', 'sent', null, 1);
        $this->as(['view'], false)->get(route('quotations.show', $q))->assertOk()->assertDontSee('id="bEdit"', false)->assertDontSee('id="bProfit"', false);
    }
}
