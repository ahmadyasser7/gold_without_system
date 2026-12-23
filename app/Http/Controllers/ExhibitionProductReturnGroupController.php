<?php

namespace App\Http\Controllers;

use App\Models\Exhibition;
use App\Models\ExhibitionProductReturnGroup;
use App\Models\ExhibitionSupplier;
use App\Services\ExhibitionTransferService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ExhibitionProductReturnGroupController extends Controller
{
    public function index(Exhibition $exhibition)
    {
        $groups = ExhibitionProductReturnGroup::where('exhibition_id', $exhibition->id)
            ->with('exhibitionSupplier')->withCount('lines')->latest()->paginate(20);

        return view('exhibitions.bulk-returns.index', compact('exhibition', 'groups'));
    }

    public function create(Exhibition $exhibition)
    {
        $suppliers = $exhibition->suppliers()->orderBy('name')->get();

        return view('exhibitions.bulk-returns.create', compact('exhibition', 'suppliers'));
    }

    public function availableProducts(Request $request, Exhibition $exhibition)
    {
        $validated = $request->validate(['exhibition_supplier_id' => ['required', 'integer']]);

        $products = $exhibition->products()
            ->where('exhibition_supplier_id', $validated['exhibition_supplier_id'])
            ->where('status', 'available')
            ->get(['id', 'item_code', 'name', 'karat', 'weight_g', 'remaining_quantity', 'cost_price']);

        return response()->json($products);
    }

    public function store(Request $request, Exhibition $exhibition, ExhibitionTransferService $service)
    {
        $validated = $request->validate([
            'exhibition_supplier_id' => ['required', 'integer', TenantRule::exists('exhibition_suppliers')],
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'exhibition_product_ids' => ['required', 'array', 'min:1'],
            'exhibition_product_ids.*' => ['required', 'integer', TenantRule::exists('exhibition_products')],
        ]);

        $supplier = ExhibitionSupplier::findOrFail($validated['exhibition_supplier_id']);

        try {
            $group = $service->bulkReturnBySupplier($exhibition, $supplier, $validated);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('exhibitions.bulk-returns.show', [$exhibition, $group])->with('status', 'تم إنشاء مرتجع جملة — '.$group->return_no);
    }

    public function show(Exhibition $exhibition, ExhibitionProductReturnGroup $bulkReturn)
    {
        $bulkReturn->load('exhibitionSupplier', 'createdBy', 'lines.exhibitionProduct.category');

        return view('exhibitions.bulk-returns.show', compact('exhibition', 'bulkReturn'));
    }
}
