<?php

namespace App\Http\Controllers;

use App\Models\Exhibition;
use App\Models\ExhibitionProduct;
use App\Models\ExhibitionSale;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\EmployeeScopeService;
use App\Services\ExhibitionTransferService;
use App\Support\PrintableLine;
use App\Support\PrintDocumentTypes;
use App\Support\PrintSummary;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExhibitionSaleController extends Controller
{
    public function index(Request $request, Exhibition $exhibition)
    {
        $status = in_array($request->query('status'), ['posted', 'canceled'], true) ? $request->query('status') : 'all';
        $search = trim((string) $request->query('search', ''));

        $query = $exhibition->sales()->with('customer')->withCount('lines');
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('sale_no', 'like', "%{$search}%")
                ->orWhere('walk_in_name', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'like', "%{$search}%")));
        }

        $sales = $query->latest()->paginate(20)->withQueryString();

        $summary = [
            'total' => $exhibition->sales()->count(),
            'posted_count' => $exhibition->sales()->where('status', 'posted')->count(),
            'posted_total' => (float) $exhibition->sales()->where('status', 'posted')->sum('total'),
        ];

        return view('exhibitions.sales.index', compact('exhibition', 'sales', 'status', 'search', 'summary'));
    }

    public function create(Exhibition $exhibition)
    {
        abort_if($exhibition->status !== 'active', 422, 'المعرض غير نشط حاليًا — لا يمكن البيع.');

        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();
        // صندوق المعرض الخاص به تحديدًا (لو مفعّل) يُضاف يدويًا — مستثنى من القائمة العامة
        // أعلاه عمدًا (راجع EmployeeScopeService::cashAccounts) حتى لا يظهر بشاشات بيع أخرى.
        if ($exhibition->cashAccount && $exhibition->cashAccount->is_active) {
            $cashAccounts->push($exhibition->cashAccount);
        }
        $exhibitionCustomers = $exhibition->customers()->orderBy('name')->get();

        return view('exhibitions.sales.create', compact('exhibition', 'cashAccounts', 'exhibitionCustomers'));
    }

    public function sellableItems(Request $request, Exhibition $exhibition)
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $products = ExhibitionProduct::where('exhibition_id', $exhibition->id)
            ->where('status', 'available')
            ->with('images')
            ->where(fn ($q) => $q->where('item_code', 'like', "%{$term}%")
                ->orWhere('name', 'like', "%{$term}%")
                ->orWhere('extra_number', 'like', "%{$term}%")
                ->orWhere('model_number', 'like', "%{$term}%"))
            ->limit(10)
            ->get()
            ->map(function ($p) {
                $image = $p->images->first();

                return [
                    'id' => $p->id,
                    'item_code' => $p->item_code,
                    'name' => $p->name,
                    'karat' => $p->karat,
                    'weight_g' => (float) $p->weight_g,
                    'sell_price' => (float) $p->exhibition_price,
                    'remaining_quantity' => $p->remaining_quantity,
                    'image' => $image ? Storage::url($image->path) : null,
                ];
            });

        return response()->json($products);
    }

    public function store(Request $request, Exhibition $exhibition, ExhibitionTransferService $service)
    {
        $validated = $request->validate([
            'customer_type' => ['required', 'in:registered,walk_in,exhibition'],
            'party_id' => ['nullable', 'integer', 'required_if:customer_type,registered', TenantRule::exists('customers')],
            'exhibition_customer_id' => [
                'nullable', 'integer', 'required_if:customer_type,exhibition',
                // عميل المعرض يجب أن يتبع هذا المعرض نفسه لا أي معرض آخر
                TenantRule::exists('exhibition_customers')->where('exhibition_id', $exhibition->id),
            ],
            'walk_in_name' => ['nullable', 'string', 'max:150', 'required_if:customer_type,walk_in'],
            'walk_in_phone' => ['nullable', 'string', 'max:30'],
            'cash_account_id' => ['nullable', TenantRule::exists('cash_accounts'), 'required_if:customer_type,walk_in'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.exhibition_product_id' => ['required', 'integer', 'distinct', TenantRule::exists('exhibition_products')],
            'lines.*.qty' => ['required', 'integer', 'min:1'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $sale = $service->sell($exhibition, [
                'customer_id' => $validated['customer_type'] === 'registered' ? $validated['party_id'] : null,
                'exhibition_customer_id' => $validated['customer_type'] === 'exhibition' ? $validated['exhibition_customer_id'] : null,
                'walk_in_name' => $validated['customer_type'] === 'walk_in' ? $validated['walk_in_name'] : null,
                'walk_in_phone' => $validated['customer_type'] === 'walk_in' ? ($validated['walk_in_phone'] ?? null) : null,
                'cash_account_id' => $validated['customer_type'] === 'walk_in' ? ($validated['cash_account_id'] ?? null) : null,
                'notes' => $validated['notes'] ?? null,
                'lines' => $validated['lines'],
            ]);
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('exhibition-sales.show', $sale)->with('status', 'تم تسجيل فاتورة البيع — '.$sale->sale_no);
    }

    public function show(ExhibitionSale $exhibitionSale)
    {
        $exhibitionSale->load(['exhibition', 'customer', 'createdBy', 'lines.exhibitionProduct.category', 'returns.lines']);

        return view('exhibitions.sales.show', compact('exhibitionSale'));
    }

    public function print(ExhibitionSale $exhibitionSale)
    {
        $exhibitionSale->load([
            'exhibition', 'customer', 'exhibitionCustomer',
            'lines.exhibitionProduct.category', 'lines.exhibitionProduct.images', 'lines.exhibitionProduct.variantValues.definition',
        ]);

        $template = PrintTemplate::resolveForType('exhibition_sale_invoice', [], $exhibitionSale->exhibition->sale_template_id);
        $config = PrintTemplateController::mergeConfigFor('exhibition_sale_invoice', $template->config ?? []);
        $setting = Setting::current();
        $party = $exhibitionSale->customer ?: $exhibitionSale->exhibitionCustomer;

        $summary = new PrintSummary(
            docNo: $exhibitionSale->sale_no,
            docDate: $exhibitionSale->created_at,
            status: $exhibitionSale->status,
            partyName: $exhibitionSale->partyName(),
            subtotal: (float) $exhibitionSale->total,
            tax: 0,
            total: (float) $exhibitionSale->total,
            notes: $exhibitionSale->notes,
            taxMode: null,
            partyPhone: $party?->phone ?: $exhibitionSale->walk_in_phone,
        );

        $lines = $exhibitionSale->lines->map(fn ($line) => new PrintableLine(
            jewelryItem: $line->exhibitionProduct,
            unitPrice: (float) $line->unit_price,
            lineTotal: (float) $line->line_total,
            qty: (int) $line->qty,
        ));

        $title = PrintDocumentTypes::label('exhibition_sale_invoice');
        $qrDataUri = $config['show_qr_code'] ? PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total) : null;

        return view('print.exhibition-sale', compact('summary', 'lines', 'config', 'setting', 'qrDataUri', 'title'));
    }

    public function cancel(ExhibitionSale $exhibitionSale, ExhibitionTransferService $service)
    {
        try {
            $service->cancelSale($exhibitionSale);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('exhibition-sales.show', $exhibitionSale)->with('status', 'تم إلغاء الفاتورة.');
    }
}
