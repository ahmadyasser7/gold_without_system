<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Services\PartyExcelImportService;
use App\Services\PartyLedgerService;
use App\Services\PartyPermanentDeletionService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class SupplierController extends Controller
{
    public function index(Request $request, PartyLedgerService $ledger)
    {
        if (ui_v2()) {
            return view('customers.index', app(\App\Services\PartyDirectoryService::class)->listing('supplier', $request) + ['partyType' => 'supplier']);
        }

        $search = trim((string) $request->query('search', ''));
        $requestedSupplierIds = $request->query('suppliers', []);
        $selectedCustomerIds = collect(is_array($requestedSupplierIds) ? $requestedSupplierIds : [])
            ->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $balanceFilter = in_array($request->query('balance'), ['debit', 'credit', 'zero'], true)
            ? $request->query('balance')
            : 'all';
        $sort = in_array($request->query('sort'), ['newest', 'name', 'number'], true)
            ? $request->query('sort')
            : 'number';
        $viewMode = in_array($request->query('view'), ['table', 'cards'], true)
            ? $request->query('view')
            : 'table';
        $perPage = in_array((int) $request->query('per_page'), [20, 50, 100, 150], true)
            ? (int) $request->query('per_page')
            : 20;
        $archiveMode = $request->query('status') === 'archived';

        $query = $archiveMode ? Supplier::onlyTrashed() : Supplier::query();

        if ($selectedCustomerIds->isNotEmpty()) {
            $query->whereKey($selectedCustomerIds);
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('id', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('commercial_register', 'like', "%{$search}%")
                    ->orWhere('tax_number', 'like', "%{$search}%");
            });
        }

        match ($sort) {
            'newest' => $query->latest(),
            'name' => $query->orderBy('name'),
            default => $query->orderBy('number'),
        };

        $filteredSuppliers = $query->get()
            ->map(function (Supplier $supplier) use ($ledger) {
                $supplier->balance = $ledger->supplierBalance($supplier->id);

                return $supplier;
            });

        if ($balanceFilter !== 'all') {
            $filteredSuppliers = $filteredSuppliers->filter(fn (Supplier $supplier) => match ($balanceFilter) {
                'debit' => $supplier->balance > 0,
                'credit' => $supplier->balance < 0,
                'zero' => $supplier->balance === 0.0,
            })->values();
        }

        $summary = [
            'count' => $filteredSuppliers->count(),
            'debit' => $filteredSuppliers->where('balance', '>', 0)->sum('balance'),
            'credit' => abs($filteredSuppliers->where('balance', '<', 0)->sum('balance')),
        ];
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $customers = new LengthAwarePaginator(
            $filteredSuppliers->forPage($currentPage, $perPage)->values(),
            $filteredSuppliers->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
        $selectedCustomers = ($archiveMode ? Supplier::onlyTrashed() : Supplier::query())->whereKey($selectedCustomerIds)
            ->orderBy('name')
            ->get(['id', 'number', 'name']);
        $partyType = 'supplier';

        return view('customers.index', compact(
            'customers',
            'search',
            'selectedCustomerIds',
            'selectedCustomers',
            'balanceFilter',
            'sort',
            'viewMode',
            'perPage',
            'summary',
            'partyType',
            'archiveMode',
        ));
    }

    /** صفحة الإنشاء المستقلة: V2 فقط. */
    public function create()
    {
        abort_unless(ui_v2(), 404);

        return view('suppliers.create', ['supplier' => new Supplier]);
    }

    /** ملف المورد: V2 فقط (القديمة بلا صفحة تفاصيل). */
    /** ملخص للقراءة السريعة تحت حقل اختيار المورد في المستندات (نفس صيغة CustomerController::summary). */
    public function summary(Supplier $supplier, PartyLedgerService $ledger)
    {
        $parts = array_filter([
            $supplier->building_no ? 'مبنى '.$supplier->building_no : null,
            $supplier->street,
            $supplier->district ? 'حي '.$supplier->district : null,
            $supplier->city,
            $supplier->postal_code ? 'الرمز البريدي '.$supplier->postal_code : null,
            $supplier->additional_no ? 'الرقم الإضافي '.$supplier->additional_no : null,
            $supplier->short_address ? 'العنوان المختصر '.$supplier->short_address : null,
        ]);

        return response()->json([
            'name' => $supplier->name,
            'phone' => $supplier->phone,
            'address' => $parts ? implode('، ', $parts) : ($supplier->address ?: null),
            'tax_number' => $supplier->tax_number,
            'commercial_register' => $supplier->commercial_register,
            'balance' => current_employee_can_route('suppliers.show') ? $ledger->supplierBalance($supplier->id) : null,
        ]);
    }

    public function show(Request $request, Supplier $supplier)
    {
        if (! ui_v2()) {
            return redirect()->route('suppliers.index', ['search' => $supplier->name]);
        }

        return view('suppliers.show', app(\App\Services\PartyProfileService::class)->supplier($supplier, $request));
    }

    public function addComment(Request $request, Supplier $supplier)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $supplier->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);

        return redirect(route('suppliers.show', [$supplier, 'tab' => 'nt']))->with('status', 'أُضيفت الملاحظة.');
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));

        if ($term === '') {
            return response()->json([]);
        }

        $suppliers = ($request->query('status') === 'archived' ? Supplier::onlyTrashed() : Supplier::query())
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('number', 'like', "%{$term}%");

                if (ctype_digit($term)) {
                    $query->orWhere('id', (int) $term);
                }
            })
            ->orderByRaw('CASE WHEN id = ? OR number = ? THEN 0 ELSE 1 END', [
                ctype_digit($term) ? (int) $term : 0,
                ctype_digit($term) ? (int) $term : 0,
            ])
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'number', 'name']);

        return response()->json($suppliers);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        $opening = (float) ($validated['opening_balance'] ?? 0);
        unset($validated['opening_balance'], $validated['opening_date']);
        $supplier = Supplier::create($validated);
        if ($request->boolean('_v2_form') && abs($opening) > 0) {
            app(PartyExcelImportService::class)->createOpeningEntryFromImport([['party_id' => $supplier->id, 'amount' => $opening]], 'supplier');
        }
        if ($request->boolean('_v2_form') && $request->expectsJson()) {
            session()->flash('status', 'تمت إضافة المورد بنجاح.');

            return response()->json(['redirect' => $request->input('after') === 'new' ? route('suppliers.create') : route('suppliers.show', $supplier)]);
        }

        // نفس عقد CustomerController::store — الإضافة السريعة بنافذة اختيار الطرف تنتظر JSON
        // بالحقول الثلاثة اللي يحتاجها حقل البحث لاختيار المورد المُنشأ فورًا.
        if ($request->expectsJson()) {
            return response()->json(['id' => $supplier->id, 'name' => $supplier->name, 'number' => $supplier->number], 201);
        }

        return redirect()->route('suppliers.index')->with('status', 'تمت إضافة المورد بنجاح.');
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function importTemplate(PartyExcelImportService $importer)
    {
        $writer = new Xlsx($importer->buildTemplate('supplier'));

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'suppliers-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importUpload(Request $request, PartyExcelImportService $importer)
    {
        $validator = Validator::make($request->all(), [
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first());
        }

        try {
            $result = $importer->import($request->file('excel_file'), 'supplier');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'تعذر استيراد ملف الموردين. تأكد من صيغة الملف وتشغيل تحديثات قاعدة البيانات ثم حاول مرة أخرى.');
        }

        if ($result['errors'] !== []) {
            $preview = implode(' | ', array_slice($result['errors'], 0, 4));
            $remaining = count($result['errors']) > 4 ? ' ...' : '';

            return back()->with('error', 'تعذر استيراد الموردين: '.$preview.$remaining);
        }

        $status = 'تم استيراد '.$result['created'].' مورد بنجاح.';
        if (($result['opening_balances_created'] ?? 0) > 0) {
            $status .= ' تم إنشاء مستند رصيد افتتاحي (مسودة) بـ'.$result['opening_balances_created'].' مورد — راجعه وتحتاج ترحيله يدويًا من صفحة الرصيد الافتتاحي.';
        }

        return redirect()
            ->route('suppliers.index')
            ->with('status', $status);
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $this->validated($request);
        unset($validated['opening_balance'], $validated['opening_date']);
        $supplier->update($validated);
        if ($request->boolean('_v2_form') && $request->expectsJson()) {
            session()->flash('status', 'تم تحديث بيانات المورد.');

            return response()->json(['redirect' => route('suppliers.show', $supplier)]);
        }

        return redirect()->route('suppliers.index')->with('status', 'تم تحديث بيانات المورد.');
    }

    public function destroy(Supplier $supplier)
    {
        $supplier->delete();

        return redirect()->route('suppliers.index')->with('status', 'تمت أرشفة المورد.');
    }

    public function restore(int $supplier)
    {
        Supplier::onlyTrashed()->findOrFail($supplier)->restore();

        return redirect()->route('suppliers.index', ['status' => 'archived'])->with('status', 'تمت استعادة المورد.');
    }

    public function forceDestroy(int $supplier, PartyPermanentDeletionService $deletion)
    {
        $deletion->delete(Supplier::onlyTrashed()->findOrFail($supplier));

        return redirect()->route('suppliers.index', ['status' => 'archived'])->with('status', 'تم حذف المورد وحسابه من شجرة الحسابات نهائيًا.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'commercial_register' => ['nullable', 'string', 'max:50'],
            'tax_number' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'preferred_payment_method' => ['nullable', 'in:transfer,cash,cheque'],
            'iban' => ['nullable', 'string', 'max:40'],
            'building_no' => ['nullable', 'string', 'max:20'], 'street' => ['nullable', 'string', 'max:120'], 'district' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:100'], 'postal_code' => ['nullable', 'string', 'max:20'], 'additional_no' => ['nullable', 'string', 'max:20'],
            'short_address' => ['nullable', 'string', 'max:20'], 'country' => ['nullable', 'string', 'max:100'],
            'opening_balance' => ['nullable', 'numeric'], 'opening_date' => ['nullable', 'string', 'max:20'],
        ]);
    }
}
