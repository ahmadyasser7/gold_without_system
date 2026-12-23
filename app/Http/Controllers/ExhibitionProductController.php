<?php

namespace App\Http\Controllers;

use App\Models\Exhibition;
use App\Models\ExhibitionProduct;
use App\Models\ExhibitionSupplier;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Services\ActivityLogger;
use App\Services\ExhibitionExternalImportService;
use App\Services\ExhibitionTransferService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ExhibitionProductController extends Controller
{
    public function index(Request $request, Exhibition $exhibition)
    {
        $sourceType = in_array($request->query('source_type'), ['inventory', 'external'], true) ? $request->query('source_type') : 'all';
        $status = in_array($request->query('status'), array_keys(ExhibitionProduct::STATUS_LABELS), true) ? $request->query('status') : 'all';
        $search = trim((string) $request->query('search', ''));

        $query = $exhibition->products()->with(['category', 'exhibitionSupplier', 'transferVoucher', 'voucherItems.voucher']);
        if ($sourceType !== 'all') {
            $query->where('source_type', $sourceType);
        }
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('item_code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
        }

        $products = $query->latest()->paginate(24)->withQueryString();

        $summary = [
            'total' => $exhibition->products()->count(),
            'available' => $exhibition->products()->where('status', 'available')->count(),
            'sold_out' => $exhibition->products()->where('status', 'sold_out')->count(),
        ];

        return view('exhibitions.products.index', compact('exhibition', 'products', 'sourceType', 'status', 'search', 'summary'));
    }

    public function importTemplate(Exhibition $exhibition, ExhibitionExternalImportService $importService)
    {
        $spreadsheet = $importService->buildTemplate($exhibition);
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'exh_import_').'.xlsx';
        $writer->save($tempFile);

        return response()->download($tempFile, 'قطع_خارجية_'.$exhibition->code.'.xlsx')->deleteFileAfterSend(true);
    }

    public function editStones(Exhibition $exhibition, ExhibitionProduct $product)
    {
        abort_unless($product->exhibition_id === $exhibition->id, 404);

        return view('exhibitions.products.edit-stones', compact('exhibition', 'product'));
    }

    public function updateStones(Request $request, Exhibition $exhibition, ExhibitionProduct $product)
    {
        abort_unless($product->exhibition_id === $exhibition->id, 404);

        $validated = $request->validate([
            'diamond_weight' => ['nullable', 'numeric', 'min:0'],
            'colored_stone_weight' => ['nullable', 'numeric', 'min:0'],
            'large_stone_weight' => ['nullable', 'numeric', 'min:0'],
        ]);

        $product->update($validated);

        return redirect()->route('exhibitions.products.index', $exhibition)->with('status', 'تم تحديث أوزان الأحجار.');
    }

    public function pullBack(Exhibition $exhibition, ExhibitionProduct $product, ExhibitionTransferService $service)
    {
        abort_unless($product->exhibition_id === $exhibition->id, 404);

        try {
            $service->pullBack($product);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('status', 'تم سحب القطعة من المعرض.');
    }
}
