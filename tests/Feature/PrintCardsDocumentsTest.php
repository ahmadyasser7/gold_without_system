<?php

namespace Tests\Feature;

use App\Models\CardDesign;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrintCardsDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private ProductCategory $category;

    private Warehouse $warehouse;

    private int $seq = 0;

    private function setUpBase(): void
    {
        $this->category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);
        $this->warehouse = Warehouse::create(['name' => 'المخزن الرئيسي', 'code' => '01', 'type' => 'inventory']);
    }

    /** فاتورة شراء مرحّلة بعدد قطع محدد؛ القطع المذكورة بـ$soldCount تُحسب مباعة. */
    private function invoiceWithItems(string $no, int $items, int $soldCount = 0): PurchaseInvoice
    {
        $invoice = PurchaseInvoice::create([
            'invoice_no' => $no,
            'party_type' => 'customer',
            'walk_in_name' => 'عميل '.$no,
            'invoice_date' => '2026-10-0'.(1 + $this->seq % 8),
            'payment_timing' => 'immediate',
            'tax_mode' => 'no_tax',
            'subtotal' => 100 * $items,
            'tax_amount' => 0,
            'total' => 100 * $items,
            'status' => 'posted',
        ]);

        for ($i = 0; $i < $items; $i++) {
            $this->seq++;
            $line = PurchaseInvoiceLine::create([
                'purchase_invoice_id' => $invoice->id,
                'category_id' => $this->category->id,
                'line_type' => 'serialized',
                'name' => 'قطعة '.$this->seq,
                'warehouse_id' => $this->warehouse->id,
                'weight_g' => 1,
                'cost' => 100,
                'condition' => 'new',
            ]);

            JewelryItem::create([
                'item_code' => 'T'.str_pad((string) $this->seq, 6, '0', STR_PAD_LEFT),
                'category_id' => $this->category->id,
                'warehouse_id' => $this->warehouse->id,
                'purchase_invoice_line_id' => $line->id,
                'name' => 'قطعة '.$this->seq,
                'cost' => 100,
                'sell_price' => 0,
                'status' => $i < $soldCount ? 'sold' : 'in_stock',
            ]);
        }

        return $invoice;
    }

    public function test_documents_endpoint_lists_invoices_with_piece_counts(): void
    {
        $this->setUpBase();
        $a = $this->invoiceWithItems('A-1', 3);
        $b = $this->invoiceWithItems('B-2', 4, soldCount: 1);
        $this->invoiceWithItems('C-3', 0); // فاتورة بلا قطع لا تظهر

        $rows = collect($this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->getJson(route('print-cards.documents'))
            ->assertOk()
            ->json());

        $this->assertSame(2, $rows->count());
        $this->assertSame(['A-1', 'B-2'], $rows->pluck('number')->sort()->values()->all());
        $rowB = $rows->firstWhere('number', 'B-2');
        $this->assertSame(4, $rowB['total']);
        $this->assertSame(3, $rowB['in_stock']);
        $this->assertSame('invoice', $rowB['type']);
        $this->assertSame(3, $rows->firstWhere('number', 'A-1')['in_stock']);
        $this->assertSame($a->id, $rows->firstWhere('number', 'A-1')['id']);
    }

    public function test_print_cards_page_renders_the_document_picker_and_post_preview_button(): void
    {
        $this->setUpBase();
        CardDesign::create([
            'name' => 'اختبار', 'width_mm' => 75, 'height_mm' => 14,
            'layout_json' => ['version' => 1, 'elements' => []], 'is_active' => true,
        ]);

        $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->get(route('print-cards.index'))
            ->assertOk()
            ->assertSee('اختيار القطع من الفواتير')
            ->assertSee('id="docAddBtn"', false)
            ->assertSee(route('print-cards.preview.post'), false)
            ->assertSee(route('print-cards.documents'), false);
    }

    public function test_documents_endpoint_search_filters_by_number_or_party(): void
    {
        $this->setUpBase();
        $this->invoiceWithItems('A-1', 1);
        $this->invoiceWithItems('B-2', 1);

        $actor = Employee::factory()->create();

        $byNumber = $this->withoutMiddleware()->actingAs($actor)->getJson(route('print-cards.documents', ['q' => 'B-2']))->json();
        $this->assertSame(['B-2'], array_column($byNumber, 'number'));

        $byParty = $this->withoutMiddleware()->actingAs($actor)->getJson(route('print-cards.documents', ['q' => 'عميل A-1']))->json();
        $this->assertSame(['A-1'], array_column($byParty, 'number'));
    }

    public function test_document_items_returns_pieces_of_all_selected_invoices_in_stock_only_by_default(): void
    {
        $this->setUpBase();
        $a = $this->invoiceWithItems('A-1', 3);
        $b = $this->invoiceWithItems('B-2', 4, soldCount: 1);
        $other = $this->invoiceWithItems('Z-9', 2); // غير محددة

        $response = $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->postJson(route('print-cards.documents.items'), ['invoice_ids' => [$a->id, $b->id]])
            ->assertOk()
            ->json();

        $this->assertSame(6, $response['count']);            // 3 + (4 - 1 مباعة)
        $this->assertFalse($response['truncated']);
        $codes = collect($response['items'])->pluck('item_code');
        $this->assertSame($codes->unique()->count(), $codes->count());
        $this->assertCount(0, JewelryItem::whereIn('id', collect($response['items'])->pluck('id'))
            ->whereHas('purchaseInvoiceLine', fn ($l) => $l->where('purchase_invoice_id', $other->id))->get());
    }

    public function test_document_items_can_include_unavailable_pieces(): void
    {
        $this->setUpBase();
        $b = $this->invoiceWithItems('B-2', 4, soldCount: 1);

        $count = $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->postJson(route('print-cards.documents.items'), ['invoice_ids' => [$b->id], 'only_in_stock' => false])
            ->assertOk()
            ->json('count');

        $this->assertSame(4, $count);
    }

    public function test_document_items_requires_at_least_one_document(): void
    {
        $this->setUpBase();

        $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->postJson(route('print-cards.documents.items'), [])
            ->assertStatus(422);
    }

    public function test_document_items_rejects_an_invoice_id_that_does_not_exist(): void
    {
        $this->setUpBase();

        $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->postJson(route('print-cards.documents.items'), ['invoice_ids' => [999999]])
            ->assertStatus(422);
    }

    public function test_preview_accepts_post_so_hundreds_of_pieces_do_not_hit_the_url_limit(): void
    {
        $this->setUpBase();
        $invoice = $this->invoiceWithItems('A-1', 3);
        $design = CardDesign::create([
            'name' => 'اختبار', 'width_mm' => 75, 'height_mm' => 14,
            'layout_json' => ['version' => 1, 'elements' => []], 'is_active' => true,
        ]);
        $ids = JewelryItem::pluck('id')->all();

        $response = $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->post(route('print-cards.preview.post'), ['design_id' => $design->id, 'item_ids' => $ids]);

        $response->assertOk()->assertSee('طباعة 3 بطاقة', false);
        $this->assertSame($invoice->id, PurchaseInvoice::first()->id);
    }
}
