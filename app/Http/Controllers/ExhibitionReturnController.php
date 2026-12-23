<?php

namespace App\Http\Controllers;

use App\Models\ExhibitionReturn;
use App\Models\ExhibitionSale;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\ExhibitionTransferService;
use App\Support\PrintableLine;
use App\Support\PrintDocumentTypes;
use App\Support\PrintSummary;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ExhibitionReturnController extends Controller
{
    public function create(ExhibitionSale $sale)
    {
        abort_if($sale->status !== 'posted', 422, 'لا يمكن إنشاء مرتجع لفاتورة غير مُرحّلة.');

        $sale->load('lines.exhibitionProduct.category', 'exhibition');

        return view('exhibitions.returns.create', compact('sale'));
    }

    public function store(Request $request, ExhibitionSale $sale, ExhibitionTransferService $service)
    {
        $validated = $request->validate([
            'refund_method' => ['required', 'in:cash,card,transfer,mixed,store_credit,other'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.exhibition_sale_item_id' => ['required', 'integer', 'distinct', TenantRule::exists('exhibition_sale_items')],
            'lines.*.qty' => ['required', 'integer', 'min:1'],
            'lines.*.return_to' => ['required', 'in:exhibition_stock,main_inventory,damaged,excluded'],
        ]);

        // قيد المرتجع يُرحَّل مع الإقفال مرة واحدة فقط، فمرتجع جديد بعده يفصل الدفتر عن المخزون
        abort_if($sale->exhibition?->status === 'closed', 422, 'المعرض مُقفل — لا يمكن إنشاء مرتجع بيع عليه.');

        try {
            $return = $service->postReturn($sale, $validated);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('exhibition-returns.show', $return)->with('status', 'تم إنشاء مرتجع المعرض — '.$return->return_no);
    }

    public function show(ExhibitionReturn $exhibitionReturn)
    {
        $exhibitionReturn->load(['exhibitionSale.exhibition', 'exhibitionSale.customer', 'createdBy', 'lines.exhibitionProduct.category', 'lines.exhibitionSaleItem']);

        return view('exhibitions.returns.show', compact('exhibitionReturn'));
    }

    public function print(ExhibitionReturn $exhibitionReturn)
    {
        $exhibitionReturn->load([
            'exhibitionSale.exhibition', 'exhibitionSale.customer', 'exhibitionSale.exhibitionCustomer',
            'lines.exhibitionProduct.category', 'lines.exhibitionProduct.images', 'lines.exhibitionProduct.variantValues.definition',
            'lines.exhibitionSaleItem',
        ]);

        $sale = $exhibitionReturn->exhibitionSale;
        $exhibition = $sale->exhibition;

        $lines = $exhibitionReturn->lines->map(fn ($line) => new PrintableLine(
            jewelryItem: $line->exhibitionProduct,
            unitPrice: (float) $line->exhibitionSaleItem->unit_price,
            lineTotal: round((float) $line->exhibitionSaleItem->unit_price * $line->qty, 2),
            qty: (int) $line->qty,
        ));
        $total = round((float) $lines->sum('lineTotal'), 2);

        $template = PrintTemplate::resolveForType('exhibition_sale_return', [], $exhibition->return_template_id);
        $config = PrintTemplateController::mergeConfigFor('exhibition_sale_return', $template->config ?? []);
        $setting = Setting::current();
        $party = $sale->customer ?: $sale->exhibitionCustomer;

        $summary = new PrintSummary(
            docNo: $exhibitionReturn->return_no,
            docDate: $exhibitionReturn->created_at,
            status: 'posted',
            partyName: $sale->partyName(),
            subtotal: $total,
            tax: 0,
            total: $total,
            notes: $exhibitionReturn->notes,
            taxMode: null,
            partyPhone: $party?->phone ?: $sale->walk_in_phone,
        );

        $title = PrintDocumentTypes::label('exhibition_sale_return');
        $qrDataUri = $config['show_qr_code'] ? PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total) : null;

        return view('print.exhibition-sale-return', compact('summary', 'lines', 'config', 'setting', 'qrDataUri', 'title'));
    }
}
