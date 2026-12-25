<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AssetDepreciation;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\AccountingPostingService;
use App\Services\AssetDepreciationService;
use App\Services\JournalEntryExcelImportService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class JournalEntryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = in_array($request->query('status'), ['draft', 'posted', 'canceled'], true)
            ? $request->query('status')
            : 'all';
        $norm = fn ($v) => $v ? str_replace('/', '-', trim((string) $v)) : null;
        $source = trim((string) $request->query('source', ''));
        $per = in_array((int) $request->query('per'), [20, 25, 50, 100], true) ? (int) $request->query('per') : 20;
        $filters = ['from' => $norm($request->query('from')), 'to' => $norm($request->query('to')), 'source' => $source, 'per' => $per];

        $applyFilters = function ($q) use ($search, $filters) {
            $q->when($search !== '', fn ($q) => $q->where(function ($sq) use ($search) {
                $sq->where('entry_no', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
                ->when($filters['from'], fn ($q) => $q->whereDate('entry_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('entry_date', '<=', $filters['to']))
                ->when($filters['source'] === 'manual', fn ($q) => $q->where(fn ($x) => $x->whereNull('source_type')->orWhere('source_type', '')->orWhere('source_type', 'manual')))
                ->when($filters['source'] !== '' && $filters['source'] !== 'manual', fn ($q) => $q->where('source_type', $filters['source']));

            return $q;
        };

        $entries = $applyFilters(AccountingJournalEntry::query())
            ->with('reversedBy:id,reversal_of_entry_id')
            ->withSum('lines as total_debit', 'debit')
            ->withSum('lines as total_credit', 'credit')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate($per)
            ->withQueryString();

        $statusCounts = [
            'all' => $applyFilters(AccountingJournalEntry::query())->count(),
            'draft' => $applyFilters(AccountingJournalEntry::query())->where('status', 'draft')->count(),
            'posted' => $applyFilters(AccountingJournalEntry::query())->where('status', 'posted')->count(),
            'canceled' => $applyFilters(AccountingJournalEntry::query())->where('status', 'canceled')->count(),
        ];

        $summary = [
            'total' => AccountingJournalEntry::count(),
            'draft' => AccountingJournalEntry::where('status', 'draft')->count(),
            'posted' => AccountingJournalEntry::where('status', 'posted')->count(),
            'canceled' => AccountingJournalEntry::where('status', 'canceled')->count(),
        ];

        $sourceOptions = AccountingJournalEntry::query()->whereNotNull('source_type')->where('source_type', '!=', '')->distinct()->pluck('source_type')
            ->mapWithKeys(fn ($t) => [$t => (new AccountingJournalEntry(['source_type' => $t]))->sourceLabel()])->all();

        return view('accounting.journal-entries.index', compact('entries', 'search', 'status', 'summary', 'statusCounts', 'filters', 'sourceOptions'));
    }

    public function create()
    {
        $accounts = AccountingAccount::where('is_group', false)->where('is_active', true)
            ->where('allow_manual_entries', true)->orderBy('code')->get();

        $importedLines = session('journal_entry_import');
        session()->forget('journal_entry_import');

        return view('accounting.journal-entries.create', compact('accounts', 'importedLines'));
    }

    public function store(Request $request, AccountingPostingService $posting)
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
            'autosave_entry_id' => ['nullable', 'integer', TenantRule::exists('accounting_journal_entries')],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.accounting_account_id' => ['required', TenantRule::exists('accounting_accounts')],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $lines = array_map(fn ($l) => [
            'accounting_account_id' => $l['accounting_account_id'],
            'description' => filled($l['description'] ?? null) ? trim((string) $l['description']) : null,
            'debit' => (float) ($l['debit'] ?? 0),
            'credit' => (float) ($l['credit'] ?? 0),
        ], $validated['lines']);

        if (! empty($validated['autosave_entry_id'])) {
            $entry = AccountingJournalEntry::findOrFail($validated['autosave_entry_id']);
            $this->assertManualAutosaveDraft($entry);
            $entry = $posting->updateEntry($entry, [
                'entry_date' => $validated['entry_date'],
                'description' => $validated['description'] ?? 'قيد يدوي',
            ], $lines);
        } else {
            $entry = $posting->createDraft(
                $validated['description'] ?? 'قيد يدوي',
                $lines,
                $validated['entry_date'],
            );
        }

        if ($request->boolean('then_post')) {
            $posting->post($entry);

            return redirect()->route('accounting.journal-entries.show', $entry)
                ->with('status', 'تم حفظ القيد وترحيله برقم '.$entry->entry_no);
        }

        return redirect()->route('accounting.journal-entries.show', $entry)
            ->with('status', 'تم حفظ القيد كمسودة برقم '.$entry->entry_no);
    }

    public function autosave(Request $request, AccountingPostingService $posting)
    {
        $validated = $request->validate([
            'autosave_entry_id' => ['nullable', 'integer', TenantRule::exists('accounting_journal_entries')],
            'entry_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
            'lines' => ['nullable', 'array', 'max:500'],
            'lines.*.accounting_account_id' => [
                'nullable',
                'integer',
                TenantRule::exists('accounting_accounts')->where(fn ($query) => $query
                    ->where('is_group', false)
                    ->where('allow_manual_entries', true)),
            ],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $entry = ! empty($validated['autosave_entry_id'])
            ? AccountingJournalEntry::findOrFail($validated['autosave_entry_id'])
            : null;
        if ($entry) {
            $this->assertManualAutosaveDraft($entry);
        }

        $lines = collect($validated['lines'] ?? [])
            ->filter(fn ($line) => ! empty($line['accounting_account_id']))
            ->map(fn ($line) => [
                'accounting_account_id' => (int) $line['accounting_account_id'],
                'description' => filled($line['description'] ?? null) ? trim((string) $line['description']) : null,
                'debit' => (float) ($line['debit'] ?? 0),
                'credit' => (float) ($line['credit'] ?? 0),
            ])->values()->all();

        if (! $entry && $lines === []) {
            return response()->json(['saved' => false]);
        }

        $entry = $posting->autosaveManualDraft($entry, $validated, $lines);

        return response()->json([
            'saved' => true,
            'entry_id' => $entry->id,
            'entry_no' => $entry->entry_no,
            'updated_at' => $entry->updated_at->format('H:i:s'),
            'edit_url' => route('accounting.journal-entries.edit', $entry),
            'line_ids' => $entry->lines->pluck('id')->values(),
        ]);
    }

    public function importTemplate(JournalEntryExcelImportService $service)
    {
        $writer = new Xlsx($service->buildTemplate());

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'قالب-استيراد-أسطر-قيد-يدوي.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importUpload(Request $request, JournalEntryExcelImportService $service)
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls'],
        ]);

        $result = $service->parse($request->file('excel_file'));
        $validRows = collect($result['rows'])->filter(fn ($r) => empty($r['errors']))->values();
        $errorRows = collect($result['rows'])->filter(fn ($r) => ! empty($r['errors']))->values();

        if ($validRows->isEmpty()) {
            return back()->with('error', 'الملف لا يحتوي على أي سطر صالح للاستيراد.');
        }

        session(['journal_entry_import' => $validRows->all()]);

        $statusMsg = 'تم استيراد '.$validRows->count().' سطر إلى نموذج القيد اليدوي — راجعها وأضف سطر الموازنة قبل الحفظ.';
        if ($errorRows->isNotEmpty()) {
            $reasons = $errorRows->map(fn ($r) => 'صف '.$r['row_number'].' ("'.$r['code_text'].'"): '.implode('، ', $r['errors']))->implode(' — ');
            $statusMsg .= ' تجاهلنا '.$errorRows->count().' صف: '.$reasons;
        }

        return redirect()->route('accounting.journal-entries.create')->with($errorRows->isNotEmpty() ? 'warning' : 'status', $statusMsg);
    }

    public function show(AccountingJournalEntry $journalEntry)
    {
        $journalEntry->load(['lines.account', 'createdBy', 'postedBy', 'canceledBy', 'period', 'reversalOf', 'reversedBy', 'imbalanceExceptionApprovedBy']);

        $activity = \App\Models\ActivityLog::with('employee:id,name')
            ->where('subject_type', AccountingJournalEntry::class)->where('subject_id', $journalEntry->id)
            ->orderByDesc('id')->limit(50)->get();
        // السابق = الأحدث رقمًا (ترتيب القائمة تنازلي بالمعرّف)، التالي = الأقدم.
        $prevEntryId = AccountingJournalEntry::where('id', '>', $journalEntry->id)->min('id');
        $nextEntryId = AccountingJournalEntry::where('id', '<', $journalEntry->id)->max('id');

        return view('accounting.journal-entries.show', compact('journalEntry', 'activity', 'prevEntryId', 'nextEntryId'));
    }

    public function print(AccountingJournalEntry $journalEntry)
    {
        $journalEntry->load(['lines.account', 'createdBy', 'postedBy', 'canceledBy', 'period']);

        $template = PrintTemplate::resolveForType('journal_entry');
        $config = PrintTemplateController::mergeConfigFor('journal_entry', $template->config ?? []);
        $totalDebit = (float) $journalEntry->lines->sum('debit');
        $totalCredit = (float) $journalEntry->lines->sum('credit');

        return view('print.report', [
            'title' => 'قيد يومي',
            'docNo' => $journalEntry->entry_no,
            'docDate' => $journalEntry->entry_date,
            'meta' => [
                ['label' => 'المصدر', 'value' => $journalEntry->sourceLabel()],
                ['label' => 'الحالة', 'value' => ['draft' => 'مسودة', 'posted' => 'مُرحّل', 'canceled' => 'ملغى'][$journalEntry->status] ?? $journalEntry->status],
                ['label' => 'الفترة المحاسبية', 'value' => $journalEntry->period?->name ?: '—'],
            ],
            'columns' => [
                ['key' => 'line_no', 'label' => '#'],
                ['key' => 'account', 'label' => 'الحساب'],
                ['key' => 'description', 'label' => 'البيان'],
                ['key' => 'debit', 'label' => 'مدين'],
                ['key' => 'credit', 'label' => 'دائن'],
            ],
            'groups' => [[
                'title' => $journalEntry->description,
                'rows' => $journalEntry->lines->map(fn ($line) => [
                    'line_no' => $line->line_no,
                    'account' => $line->account->code.' — '.$line->account->name_ar,
                    'description' => $line->description ?: '—',
                    'debit' => (float) $line->debit > 0 ? number_format((float) $line->debit, 2) : '—',
                    'credit' => (float) $line->credit > 0 ? number_format((float) $line->credit, 2) : '—',
                ])->all(),
                'subtotal' => [
                    'line_no' => '',
                    'account' => 'الإجمالي',
                    'description' => '',
                    'debit' => number_format($totalDebit, 2),
                    'credit' => number_format($totalCredit, 2),
                ],
            ]],
            'totals' => [
                ['label' => 'إجمالي مدين', 'value' => number_format($totalDebit, 2)],
                ['label' => 'إجمالي دائن', 'value' => number_format($totalCredit, 2)],
                ['label' => 'الفرق', 'value' => number_format($totalDebit - $totalCredit, 2)],
            ],
            'notes' => $journalEntry->status === 'canceled'
                ? 'سبب الإلغاء: '.$journalEntry->cancellation_reason
                : null,
            'config' => $config,
            'setting' => Setting::current(),
        ]);
    }

    public function edit(AccountingJournalEntry $journalEntry)
    {
        $journalEntry->load(['lines.account', 'reversedBy']);
        abort_if(
            ! $journalEntry->isManualEntry()
                || $journalEntry->reversal_of_entry_id
                || $journalEntry->reversedBy
                || $journalEntry->status === 'canceled',
            404,
        );

        $accounts = AccountingAccount::query()
            ->where('is_group', false)
            ->where(function ($query) use ($journalEntry) {
                $query->where('is_active', true)
                    ->orWhereIn('id', $journalEntry->lines->pluck('accounting_account_id'));
            })
            ->orderBy('code')
            ->get();

        return view('accounting.journal-entries.edit', compact('journalEntry', 'accounts'));
    }

    public function update(Request $request, AccountingJournalEntry $journalEntry, AccountingPostingService $posting)
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:500'],
            'correction_reason' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.line_id' => ['nullable', 'integer', 'distinct'],
            'lines.*.accounting_account_id' => ['required', TenantRule::exists('accounting_accounts')],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $posting->updateEntry($journalEntry, $validated, $validated['lines']);

        if ($request->boolean('then_post') && $journalEntry->fresh()->status === 'draft') {
            $posting->post($journalEntry->fresh());

            return redirect()->route('accounting.journal-entries.show', $journalEntry)
                ->with('status', 'تم حفظ القيد '.$journalEntry->entry_no.' وترحيله.');
        }

        return redirect()->route('accounting.journal-entries.show', $journalEntry)
            ->with('status', 'تم تعديل القيد '.$journalEntry->entry_no.' وحفظ سجل التصحيح.');
    }

    public function post(AccountingJournalEntry $journalEntry, AccountingPostingService $posting, AssetDepreciationService $assetDepreciationService)
    {
        if ($journalEntry->source_type === 'asset_depreciation') {
            $depreciation = AssetDepreciation::findOrFail($journalEntry->source_id);
            $assetDepreciationService->post($depreciation);

            return redirect()->route('assets.show', $depreciation->asset_id)
                ->with('status', 'تم ترحيل إهلاك الأصل وتحديث صافي القيمة الدفترية.');
        }

        $posting->post($journalEntry);

        return back()->with('status', 'تم ترحيل القيد.');
    }

    public function approveImbalanceException(Request $request, AccountingJournalEntry $journalEntry, AccountingPostingService $posting)
    {
        $validated = $request->validate([
            'exception_reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $posting->approveDetectedImbalanceException($journalEntry, $validated['exception_reason']);

        return redirect()->route('accounting.reports.control-report')
            ->with('status', 'تم اعتماد مشكلة عدم التوازن كاستثناء رقابي مع تسجيل السبب والمعتمد، دون إنشاء قيد جديد.');
    }

    public function reverse(AccountingJournalEntry $journalEntry, AccountingPostingService $posting)
    {
        abort_if(! $journalEntry->isManualEntry(), 422, 'عكس القيد متاح للقيود اليدوية فقط. استخدم مستند العملية الأصلي لإنشاء الأثر العكسي.');

        $posting->reverse($journalEntry);

        return redirect()->route('accounting.journal-entries.index')->with('status', 'تم إنشاء قيد عكسي وترحيله.');
    }

    public function cancel(Request $request, AccountingJournalEntry $journalEntry, AccountingPostingService $posting)
    {
        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $posting->cancelDraft($journalEntry, $validated['cancellation_reason']);

        return redirect()->route('accounting.journal-entries.show', $journalEntry)
            ->with('status', 'تم إلغاء مسودة القيد '.$journalEntry->entry_no.'.');
    }

    private function assertManualAutosaveDraft(AccountingJournalEntry $entry): void
    {
        if ($entry->status !== 'draft' || ! $entry->isManualEntry() || $entry->reversal_of_entry_id) {
            throw ValidationException::withMessages([
                'autosave_entry_id' => 'المسودة المحددة ليست قيدًا يدويًا قابلًا للحفظ التلقائي.',
            ]);
        }
    }
}
