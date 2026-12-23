<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\OpeningEntry;
use App\Models\Supplier;
use App\Services\OpeningBalanceExcelImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class OpeningBalanceController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $type = in_array($request->query('type'), ['customers', 'suppliers', 'employees'], true)
            ? $request->query('type')
            : 'all';
        $status = in_array($request->query('status'), ['draft', 'posted', 'canceled'], true)
            ? $request->query('status')
            : 'all';
        $sort = in_array($request->query('sort'), ['newest', 'oldest'], true)
            ? $request->query('sort')
            : 'newest';
        $viewMode = in_array($request->query('view'), ['table', 'cards'], true)
            ? $request->query('view')
            : 'table';
        $perPage = in_array((int) $request->query('per_page'), [20, 50, 100, 150], true)
            ? (int) $request->query('per_page')
            : 20;

        $query = OpeningEntry::query()
            ->withCount('lines')
            ->withSum('lines', 'debit')
            ->withSum('lines', 'credit');

        if ($search !== '') {
            $query->where('entry_no', 'like', "%{$search}%");
        }

        if ($type !== 'all') {
            $query->where('entry_type', $type);
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        match ($sort) {
            'oldest' => $query->oldest()->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        $summaryQuery = clone $query;
        $summaryQuery->reorder();
        $summary = [
            'count' => (clone $summaryQuery)->count(),
            'draft' => (clone $summaryQuery)->where('status', 'draft')->count(),
            'posted' => (clone $summaryQuery)->where('status', 'posted')->count(),
            'canceled' => (clone $summaryQuery)->where('status', 'canceled')->count(),
        ];
        $entries = $query->paginate($perPage)->withQueryString();
        $customerOptions = Customer::orderBy('name')->get(['id', 'number', 'name']);
        $supplierOptions = Supplier::orderBy('name')->get(['id', 'number', 'name']);
        $employeeOptions = Employee::orderBy('name')->get(['id', 'name']);

        return view('opening-balances.index', compact(
            'entries',
            'search',
            'type',
            'status',
            'sort',
            'viewMode',
            'perPage',
            'summary',
            'customerOptions',
            'supplierOptions',
            'employeeOptions',
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'entry_type' => ['required', 'in:customers,suppliers,employees'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.party_id' => ['required', 'integer'],
            'lines.*.direction' => ['required', 'in:debit,credit'],
            'lines.*.amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        DB::transaction(function () use ($validated) {
            $entry = OpeningEntry::create([
                'entry_no' => OpeningEntry::nextNumber($validated['entry_type']),
                'entry_type' => $validated['entry_type'],
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($validated['lines'] as $line) {
                $entry->lines()->create([
                    'party_type' => match ($validated['entry_type']) {
                        'customers' => 'customer',
                        'suppliers' => 'supplier',
                        'employees' => 'employee',
                    },
                    'customer_id' => $validated['entry_type'] === 'customers' ? $line['party_id'] : null,
                    'supplier_id' => $validated['entry_type'] === 'suppliers' ? $line['party_id'] : null,
                    'employee_id' => $validated['entry_type'] === 'employees' ? $line['party_id'] : null,
                    'debit' => $line['direction'] === 'debit' ? $line['amount'] : 0,
                    'credit' => $line['direction'] === 'credit' ? $line['amount'] : 0,
                ]);
            }
        });

        return redirect()->route('opening-balances.index')->with('status', 'تم حفظ الرصيد الافتتاحي كمسودة.');
    }

    public function post(OpeningEntry $openingBalance)
    {
        if ($openingBalance->status !== 'draft') {
            return back()->with('error', 'هذا المستند مُرحّل بالفعل أو ملغى.');
        }

        $openingBalance->update([
            'status' => 'posted',
            'posted_at' => now(),
        ]);

        return back()->with('status', 'تم ترحيل الرصيد الافتتاحي.');
    }

    public function cancel(OpeningEntry $openingBalance)
    {
        if ($openingBalance->status === 'canceled') {
            return back()->with('error', 'هذا المستند ملغى بالفعل.');
        }

        $openingBalance->update(['status' => 'canceled']);

        return back()->with('status', 'تم إلغاء المستند.');
    }

    public function importTemplate(string $type, OpeningBalanceExcelImportService $service)
    {
        abort_unless(in_array($type, ['customers', 'suppliers', 'employees'], true), 404);

        $writer = new Xlsx($service->buildTemplate($type));
        $fileName = match ($type) {
            'customers' => 'قالب-استيراد-أرصدة-عملاء.xlsx',
            'suppliers' => 'قالب-استيراد-أرصدة-موردين.xlsx',
            'employees' => 'قالب-استيراد-أرصدة-موظفين.xlsx',
        };

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importUpload(Request $request, OpeningBalanceExcelImportService $service)
    {
        $validated = $request->validate([
            'entry_type' => ['required', 'in:customers,suppliers,employees'],
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls'],
        ]);

        $result = $service->parse($request->file('excel_file'), $validated['entry_type']);

        if (empty($result['rows'])) {
            return back()->with('error', 'الملف لا يحتوي على أي صفوف صالحة للاستيراد.');
        }

        session(['opening_balance_import' => ['type' => $validated['entry_type'], 'rows' => $result['rows']]]);

        $errorCount = collect($result['rows'])->filter(fn ($r) => ! empty($r['errors']))->count();
        $statusMsg = 'تم رفع الملف: '.count($result['rows']).' سطر. راجعها قبل التأكيد.';
        if ($errorCount > 0) {
            $statusMsg .= ' ('.$errorCount.' سطر يحتاج تصحيح)';
        }

        return redirect()->route('opening-balances.import-preview')->with('status', $statusMsg);
    }

    public function importPreview()
    {
        $data = session('opening_balance_import');

        if (empty($data['rows'])) {
            return redirect()->route('opening-balances.index')->with('error', 'ما فيه ملف مرفوع حاليًا — ارفع ملف الإكسل أول.');
        }

        return view('opening-balances.import-preview', [
            'type' => $data['type'],
            'rows' => $data['rows'],
        ]);
    }

    public function importStore(Request $request)
    {
        $data = session('opening_balance_import');

        if (empty($data['rows'])) {
            return redirect()->route('opening-balances.index')->with('error', 'ما فيه ملف مرفوع حاليًا — ارفع ملف الإكسل أول.');
        }

        $type = $data['type'];
        $selected = (array) $request->input('rows', []);

        $validRows = collect($data['rows'])
            ->filter(fn ($row, $i) => in_array((string) $i, $selected, true) && empty($row['errors']))
            ->values();

        session()->forget('opening_balance_import');

        if ($validRows->isEmpty()) {
            return redirect()->route('opening-balances.index')->with('error', 'ما فيه صفوف محددة صالحة للاستيراد.');
        }

        $entry = DB::transaction(function () use ($type, $validRows) {
            $entry = OpeningEntry::create([
                'entry_no' => OpeningEntry::nextNumber($type),
                'entry_type' => $type,
                'status' => 'draft',
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($validRows as $row) {
                $entry->lines()->create([
                    'party_type' => match ($type) {
                        'customers' => 'customer',
                        'suppliers' => 'supplier',
                        'employees' => 'employee',
                    },
                    'customer_id' => $type === 'customers' ? $row['party_id'] : null,
                    'supplier_id' => $type === 'suppliers' ? $row['party_id'] : null,
                    'employee_id' => $type === 'employees' ? $row['party_id'] : null,
                    'debit' => $row['direction'] === 'debit' ? $row['amount'] : 0,
                    'credit' => $row['direction'] === 'credit' ? $row['amount'] : 0,
                    'note' => $row['note'],
                ]);
            }

            return $entry;
        });

        return redirect()->route('opening-balances.index')
            ->with('status', 'تم إنشاء مستند رصيد افتتاحي '.$entry->entry_no.' كمسودة بـ'.$validRows->count().' سطر.');
    }
}
