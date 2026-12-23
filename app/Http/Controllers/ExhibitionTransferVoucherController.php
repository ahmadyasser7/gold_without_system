<?php

namespace App\Http\Controllers;

use App\Models\Exhibition;
use App\Models\ExhibitionTransferVoucher;
use App\Models\PrintTemplate;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Support\PrintDocumentTypes;
use App\Services\ExhibitionExternalImportService;
use App\Services\ExhibitionInventoryImportService;
use App\Services\ExhibitionTransferService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExhibitionTransferVoucherController extends Controller
{
    public function index(Request $request, Exhibition $exhibition)
    {
        $family = in_array($request->query('family'), ['transfer', 'stocktake', 'return'], true) ? $request->query('family') : null;

        $counts = $exhibition->transferVouchers()->selectRaw('voucher_type, count(*) as total')->groupBy('voucher_type')->pluck('total', 'voucher_type');

        $vouchers = $exhibition->transferVouchers()
            ->when($family, fn ($q) => $q->where('voucher_type', $family))
            ->withCount('lines')->with('createdBy')
            ->latest('voucher_date')->latest('id')
            ->paginate(20)->withQueryString();

        return view('exhibitions.transfer-vouchers.index', compact('exhibition', 'vouchers', 'family', 'counts'));
    }

    public function createTransfer(Request $request, Exhibition $exhibition)
    {
        abort_if($exhibition->status === 'closed', 422, 'المعرض مُقفل.');

        $source = $request->query('source');
        if (! in_array($source, ['inventory', 'external'], true)) {
            return redirect()->route('exhibitions.vouchers.index', [$exhibition, 'choose' => 1]);
        }

        $categories = ProductCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $suppliers = $exhibition->suppliers()->orderBy('name')->get();
        $nextNumber = ExhibitionTransferVoucher::nextNumber($exhibition);

        return view('exhibitions.transfer-vouchers.create-transfer', compact('exhibition', 'categories', 'suppliers', 'nextNumber', 'source'));
    }

    public function storeTransfer(Request $request, Exhibition $exhibition, ExhibitionTransferService $service)
    {
        $workspaceId = current_workspace()?->id;

        $validated = $request->validate([
            'source_kind' => ['required', 'in:inventory,external'],
            'origin' => ['nullable', 'in:saudi,exhibition'],
            'voucher_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['exclude_unless:source_kind,inventory', 'required', 'array', 'min:1'],
            'lines.*.jewelry_item_id' => ['required', 'integer', Rule::exists('jewelry_items', 'id')->where('workspace_id', $workspaceId)],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'declared_mode' => ['exclude_unless:source_kind,inventory', 'required', 'in:keep,match_price,percent_of_price'],
            'declared_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'declared_values' => ['nullable', 'array'],
            'declared_values.*' => ['nullable', 'numeric', 'min:0'],
            'external_lines' => ['exclude_unless:source_kind,external', 'required', 'array', 'min:1'],
            'external_lines.*.exhibition_supplier_id' => ['required', 'integer', Rule::exists('exhibition_suppliers', 'id')->where('workspace_id', $workspaceId)->where('exhibition_id', $exhibition->id)],
            'external_lines.*.category_id' => ['required', 'integer', Rule::exists('product_categories', 'id')->where('workspace_id', $workspaceId)],
            'external_lines.*.name' => ['required', 'string', 'max:150'],
            'external_lines.*.extra_number' => ['nullable', 'string', 'max:100'],
            'external_lines.*.model_number' => ['nullable', 'string', 'max:100'],
            'external_lines.*.karat' => ['nullable', 'string', 'max:30'],
            'external_lines.*.weight_g' => ['nullable', 'numeric', 'min:0'],
            'external_lines.*.diamond_weight' => ['nullable', 'numeric', 'min:0'],
            'external_lines.*.colored_stone_weight' => ['nullable', 'numeric', 'min:0'],
            'external_lines.*.large_stone_weight' => ['nullable', 'numeric', 'min:0'],
            'external_lines.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'external_lines.*.exhibition_price' => ['required', 'numeric', 'min:0'],
            'external_lines.*.declared_value' => ['nullable', 'numeric', 'min:0'],
            'external_lines.*.quantity' => ['nullable', 'integer'],
            'external_lines.*.images' => ['nullable', 'array', 'max:5'],
            'external_lines.*.images.*' => ['image', 'max:5120'],
        ]);

        $source = $validated['source_kind'];
        $lines = [];

        if ($source === 'inventory') {
            $mode = $validated['declared_mode'];
            $percent = (float) ($validated['declared_percent'] ?? 100);

            foreach ($validated['lines'] as $line) {
                $price = (float) $line['unit_price'];
                $explicitDeclared = $validated['declared_values'][$line['jewelry_item_id']] ?? null;
                $lines[] = [
                    'type' => 'inventory',
                    'jewelry_item_id' => $line['jewelry_item_id'],
                    'exhibition_price' => $price,
                    'declared_value' => $explicitDeclared !== null && $explicitDeclared !== '' ? (float) $explicitDeclared : match ($mode) {
                        'match_price' => $price,
                        'percent_of_price' => round($price * $percent / 100, 2),
                        default => null,
                    },
                ];
            }
        } else {
            foreach ($validated['external_lines'] as $line) {
                $lines[] = ['type' => 'external'] + $line;
            }
        }

        try {
            $voucher = $service->createTransferVoucher($exhibition, [
                'voucher_date' => $validated['voucher_date'],
                'notes' => $validated['notes'] ?? null,
                'source_kind' => $source,
                'origin' => $validated['origin'] ?? null,
            ], $lines);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('exhibitions.vouchers.show', [$exhibition, $voucher])->with('status', 'تم حفظ '.$voucher->typeLabel().' '.$voucher->voucher_no);
    }

    public function inventoryImportTemplate(ExhibitionInventoryImportService $importService)
    {
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($importService->buildTemplate());
        $tempFile = tempnam(sys_get_temp_dir(), 'inv_import_').'.xlsx';
        $writer->save($tempFile);

        return response()->download($tempFile, 'قطع_المخزون_للمعرض.xlsx')->deleteFileAfterSend(true);
    }

    public function inventoryImportParse(Request $request, Exhibition $exhibition, ExhibitionInventoryImportService $importService)
    {
        abort_if($exhibition->status === 'closed', 422, 'المعرض مُقفل.');
        $request->validate(['excel_file' => ['required', 'file', 'mimes:xlsx,xls']]);

        return response()->json($importService->parse($request->file('excel_file')));
    }

    public function externalImportParse(Request $request, Exhibition $exhibition, ExhibitionExternalImportService $importService)
    {
        abort_if($exhibition->status === 'closed', 422, 'المعرض مُقفل.');
        $request->validate(['excel_file' => ['required', 'file', 'mimes:xlsx,xls']]);

        $parsed = $importService->parse($request->file('excel_file'), $exhibition);
        $valid = collect($parsed['rows'])->filter(fn ($row) => empty($row['errors']));

        return response()->json([
            'total_rows' => count($parsed['rows']),
            'rows' => $valid->map(fn ($row) => [
                'exhibition_supplier_id' => $row['exhibition_supplier_id'],
                'category_id' => $row['category_id'],
                'name' => $row['name'],
                'extra_number' => $row['extra_number'],
                'model_number' => $row['model_number'],
                'karat' => $row['karat'],
                'weight_g' => $row['weight_g'],
                'cost_price' => $row['cost_price'],
                'exhibition_price' => $row['exhibition_price'],
            ])->values(),
            'errors' => collect($parsed['rows'])->filter(fn ($row) => ! empty($row['errors']))
                ->map(fn ($row) => ['row' => $row['row_number'], 'message' => implode('، ', $row['errors'])])->values(),
        ]);
    }

    public function createStocktake(Request $request, Exhibition $exhibition, ExhibitionTransferService $service)
    {
        $source = $request->query('source');
        if (! in_array($source, ['inventory', 'external'], true)) {
            return redirect()->route('exhibitions.vouchers.index', [$exhibition, 'choose' => 1]);
        }

        $products = $service->presentProducts($exhibition, $source, null, true)->with(['category', 'exhibitionSupplier'])->orderBy('item_code')->get();
        $counted = $exhibition->products()->where('source_type', $source)->whereHas('voucherItems.voucher', fn ($q) => $q->where('voucher_type', 'stocktake'))->count();
        $nextNumber = ExhibitionTransferVoucher::nextNumber($exhibition, 'stocktake');

        return view('exhibitions.transfer-vouchers.create-return', [
            'exhibition' => $exhibition,
            'mode' => 'stocktake',
            'source' => $source,
            'products' => $products,
            'suppliers' => collect(),
            'supplierId' => null,
            'nextNumber' => $nextNumber,
            'countedBefore' => $counted,
        ]);
    }

    public function storeStocktake(Request $request, Exhibition $exhibition, ExhibitionTransferService $service)
    {
        $validated = $request->validate([
            'source_kind' => ['required', 'in:inventory,external'],
            'voucher_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', Rule::exists('exhibition_products', 'id')->where('workspace_id', current_workspace()?->id)->where('exhibition_id', $exhibition->id)],
        ]);

        try {
            $voucher = $service->createStocktakeVoucher($exhibition, [
                'voucher_date' => $validated['voucher_date'],
                'notes' => $validated['notes'] ?? null,
            ], $validated['product_ids'], $validated['source_kind']);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('exhibitions.vouchers.show', [$exhibition, $voucher])->with('status', 'تم حفظ '.$voucher->typeLabel().' '.$voucher->voucher_no);
    }

    public function createReturn(Request $request, Exhibition $exhibition, ExhibitionTransferService $service)
    {
        $source = in_array($request->query('source'), ['inventory', 'external'], true) ? $request->query('source') : null;
        if (! $source) {
            return redirect()->route('exhibitions.vouchers.index', [$exhibition, 'choose_return' => 1]);
        }

        $suppliers = collect();
        $supplierId = null;
        $products = collect();

        if ($source === 'external') {
            // المورد يُختار أولًا، ثم تظهر قطعه الموجودة بالمعرض من كل سنداته.
            $suppliers = $exhibition->suppliers()->orderBy('name')->get()->map(function ($supplier) use ($service, $exhibition) {
                $supplier->present_count = $service->presentProducts($exhibition, 'external', $supplier->id)->count();

                return $supplier;
            });
            $supplierId = $suppliers->firstWhere('id', (int) $request->query('supplier'))?->id;
            if ($supplierId) {
                $products = $service->presentProducts($exhibition, 'external', $supplierId)->with(['category', 'exhibitionSupplier', 'transferVoucher'])->orderBy('item_code')->get();
            }
        } else {
            $products = $service->presentProducts($exhibition, 'inventory')->with('category')->orderBy('item_code')->get();
        }

        return view('exhibitions.transfer-vouchers.create-return', [
            'exhibition' => $exhibition,
            'mode' => 'return',
            'source' => $source,
            'products' => $products,
            'suppliers' => $suppliers,
            'supplierId' => $supplierId,
            'nextNumber' => ExhibitionTransferVoucher::nextNumber($exhibition, 'return'),
            'countedBefore' => 0,
        ]);
    }

    public function storeReturn(Request $request, Exhibition $exhibition, ExhibitionTransferService $service)
    {
        $validated = $request->validate([
            'source_kind' => ['required', 'in:inventory,external'],
            'exhibition_supplier_id' => ['nullable', 'integer', Rule::exists('exhibition_suppliers', 'id')->where('workspace_id', current_workspace()?->id)->where('exhibition_id', $exhibition->id)],
            'voucher_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', Rule::exists('exhibition_products', 'id')->where('workspace_id', current_workspace()?->id)->where('exhibition_id', $exhibition->id)],
        ]);

        try {
            $voucher = $service->createReturnVoucher($exhibition, [
                'voucher_date' => $validated['voucher_date'],
                'notes' => $validated['notes'] ?? null,
            ], $validated['product_ids'], $validated['source_kind'], isset($validated['exhibition_supplier_id']) ? (int) $validated['exhibition_supplier_id'] : null);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('exhibitions.vouchers.show', [$exhibition, $voucher])->with('status', 'تم حفظ '.$voucher->typeLabel().' '.$voucher->voucher_no);
    }

    public function print(Request $request, Exhibition $exhibition, ExhibitionTransferVoucher $voucher)
    {
        abort_if($voucher->exhibition_id !== $exhibition->id, 404);

        $illustrated = $request->query('style') === 'illustrated';
        $type = $illustrated ? 'exhibition_transfer_voucher_illustrated' : 'exhibition_transfer_voucher';

        $voucher->load([
            'createdBy',
            'lines.exhibitionProduct.category',
            'lines.exhibitionProduct.images',
            'lines.exhibitionProduct.exhibitionSupplier',
            'lines.exhibitionProduct.variantValues.definition',
        ]);

        $config = PrintTemplateController::mergeConfigFor($type, []);
        $setting = Setting::current();

        $defaultTitle = PrintDocumentTypes::defaultPrintTitle($type);
        $customTitle = trim((string) ($config['document_title'] ?? ''));
        $title = ! $voucher->isTransfer() && ($customTitle === '' || $customTitle === $defaultTitle)
            ? $voucher->typeLabel()
            : ($customTitle ?: $defaultTitle);

        $lines = $voucher->lines;

        return view($illustrated ? 'print.exhibition-transfer-voucher-illustrated' : 'print.exhibition-transfer-voucher', compact('voucher', 'exhibition', 'lines', 'config', 'setting', 'title'));
    }

    /**
     * طباعة مجمَّعة لكل سندات نوع (family) معيّن بمعرض واحد دفعة وحدة — المرحلة 4.
     * بيانات حية دائمًا لكل سند (لا علاقة إطلاقًا بنسخ الاعتماد المجمَّدة بـExhibitionPrintSnapshotController).
     * family: transfer|stocktake|return فقط — أي قيمة أخرى أو غياب الباراميتر يعيد التوجيه لقائمة السندات.
     */
    public function printAll(Request $request, Exhibition $exhibition)
    {
        $family = $request->query('family');
        if (! in_array($family, ['transfer', 'stocktake', 'return'], true)) {
            return redirect()->route('exhibitions.vouchers.index', $exhibition);
        }

        $illustrated = $request->query('style') === 'illustrated';
        $type = $illustrated ? 'exhibition_transfer_voucher_illustrated' : 'exhibition_transfer_voucher';

        // تحميل مسبق لكل السندات دفعة وحدة (لا استعلامات N+1 لكل سند بالحلقة) — نفس
        // العلاقات المحمّلة بدالة print() لسند مفرد.
        $vouchers = $exhibition->transferVouchers()
            ->where('voucher_type', $family)
            ->with([
                'createdBy',
                'lines.exhibitionProduct.category',
                'lines.exhibitionProduct.images',
                'lines.exhibitionProduct.exhibitionSupplier',
                'lines.exhibitionProduct.variantValues.definition',
            ])
            ->latest('voucher_date')->latest('id')
            ->get();

        if ($vouchers->isEmpty()) {
            return redirect()->route('exhibitions.vouchers.index', ['exhibition' => $exhibition, 'family' => $family])
                ->with('status', 'لا يوجد سندات من هذا النوع لطباعتها.');
        }

        $config = PrintTemplateController::mergeConfigFor($type, []);
        $setting = Setting::current();
        $defaultTitle = PrintDocumentTypes::defaultPrintTitle($type);

        // نفس منطق حساب $title بدالة print() حرفيًا، لكل سند بالمجموعة.
        $items = $vouchers->map(function (ExhibitionTransferVoucher $voucher) use ($defaultTitle, $config) {
            $customTitle = trim((string) ($config['document_title'] ?? ''));
            $title = ! $voucher->isTransfer() && ($customTitle === '' || $customTitle === $defaultTitle)
                ? $voucher->typeLabel()
                : ($customTitle ?: $defaultTitle);

            return ['voucher' => $voucher, 'lines' => $voucher->lines, 'title' => $title];
        });

        return view('print.exhibition-transfer-vouchers-print-all', compact('exhibition', 'items', 'config', 'setting', 'illustrated', 'family'));
    }

    public function show(Exhibition $exhibition, ExhibitionTransferVoucher $voucher)
    {
        abort_if($voucher->exhibition_id !== $exhibition->id, 404);

        $voucher->load(['createdBy', 'lines.exhibitionProduct.category', 'lines.exhibitionProduct.exhibitionSupplier', 'lines.exhibitionProduct.images']);

        return view('exhibitions.transfer-vouchers.show', compact('exhibition', 'voucher'));
    }
}
