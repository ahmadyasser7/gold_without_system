<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\DailyClosing;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\DailyClosingService;
use App\Services\ReportExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DailyClosingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->rangeFilters($request);

        $closings = DailyClosing::with(['closedBy', 'reopenedBy', 'snapshots'])
            ->when($filters['date_from'], fn ($q) => $q->whereDate('closing_date', '>=', $filters['date_from']))
            ->when($filters['date_to'], fn ($q) => $q->whereDate('closing_date', '<=', $filters['date_to']))
            ->orderBy('closing_date')
            ->paginate(20)
            ->withQueryString();

        return view('reports.daily-closing.index', compact('closings', 'filters'));
    }

    public function create(Request $request, DailyClosingService $service)
    {
        $month = (string) $request->query('month', now()->format('Y-m'));

        try {
            [$periodStart, $periodEnd] = $service->monthBounds($month);
        } catch (ValidationException $e) {
            return redirect()->route('reports.daily-closing.index')->with('error', collect($e->errors())->flatten()->first());
        }

        if ($periodStart->greaterThan(now()->startOfMonth())) {
            return redirect()->route('reports.daily-closing.index')->with('error', 'لا يمكن إقفال شهر مستقبلي.');
        }

        $existingClosing = DailyClosing::whereDate('closing_date', $periodEnd->toDateString())->first();
        if ($existingClosing && ! $existingClosing->isReopened()) {
            return redirect()->route('reports.daily-closing.show', $existingClosing)->with('error', 'هذا الشهر مُقفل بالفعل.');
        }

        $cashAccounts = CashAccount::where('is_active', true)->orderBy('name')->get();
        $previews = $cashAccounts->mapWithKeys(fn (CashAccount $account) => [
            $account->id => $service->computeSnapshotForPeriod(
                $account,
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ),
        ]);

        return view('reports.daily-closing.create', compact(
            'cashAccounts', 'previews', 'month', 'periodStart', 'periodEnd', 'existingClosing'
        ));
    }

    public function store(Request $request, DailyClosingService $service)
    {
        $validated = $request->validate([
            'closing_month' => ['required', 'date_format:Y-m'],
            'counted_balances' => ['nullable', 'array'],
            'counted_balances.*' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $closing = $service->closeMonth(
                $validated['closing_month'],
                $validated['counted_balances'] ?? [],
                $validated['notes'] ?? null,
            );
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('reports.daily-closing.show', $closing)->with('status', 'تم إقفال الشهر بنجاح.');
    }

    public function show(DailyClosing $dailyClosing)
    {
        $dailyClosing->load(['snapshots.cashAccount', 'closedBy', 'reopenedBy']);

        return view('reports.daily-closing.show', compact('dailyClosing'));
    }

    public function reopen(DailyClosing $dailyClosing, DailyClosingService $service)
    {
        abort_unless(current_employee()?->is_admin, 403);

        try {
            $hasLaterClosing = $service->reopen($dailyClosing);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        $status = 'تم فتح الشهر مجددًا، ويمكن تعديل حركاته ثم إقفاله مرة أخرى.';
        if ($hasLaterClosing) {
            $status .= ' تنبيه: فيه شهر لاحق ما زال مُقفلًا — أرقامه المحفوظة اتحسبت قبل هذا التعديل، راجع إقفاله وأعد إقفاله لو أثّر عليه.';
        }

        return back()->with('status', $status);
    }

    public function print(DailyClosing $dailyClosing)
    {
        $dailyClosing->load(['snapshots.cashAccount', 'closedBy']);

        $columns = [
            ['key' => 'cash_account', 'label' => 'الصندوق'],
            ['key' => 'opening_balance', 'label' => 'الرصيد الافتتاحي'],
            ['key' => 'total_in', 'label' => 'إجمالي الوارد'],
            ['key' => 'total_out', 'label' => 'إجمالي الصادر'],
            ['key' => 'expected_closing_balance', 'label' => 'الرصيد المتوقع'],
            ['key' => 'counted_balance', 'label' => 'الرصيد الفعلي'],
            ['key' => 'variance', 'label' => 'الفرق'],
        ];

        $rows = $dailyClosing->snapshots->map(fn ($s) => [
            'cash_account' => optional($s->cashAccount)->name,
            'opening_balance' => number_format((float) $s->opening_balance, 2),
            'total_in' => number_format((float) $s->total_in, 2),
            'total_out' => number_format((float) $s->total_out, 2),
            'expected_closing_balance' => number_format((float) $s->expected_closing_balance, 2),
            'counted_balance' => $s->counted_balance !== null ? number_format((float) $s->counted_balance, 2) : '—',
            'variance' => $s->variance !== null ? number_format((float) $s->variance, 2) : '—',
            '_highlight' => match (true) {
                $s->variance === null => null,
                abs((float) $s->variance) < 0.01 => 'success',
                (float) $s->variance < 0 => 'danger',
                default => 'warning',
            },
        ])->all();

        $template = PrintTemplate::resolveForType('daily_closing_report');

        return view('print.report', [
            'title' => 'تقرير الإقفال الشهري',
            'docNo' => null,
            'docDate' => $dailyClosing->closing_date,
            'meta' => [
                ['label' => 'شهر الإقفال', 'value' => $dailyClosing->closing_date->format('Y-m')],
                ['label' => 'أقفله', 'value' => optional($dailyClosing->closedBy)->name ?? '—'],
                ['label' => 'الحالة', 'value' => $dailyClosing->isReopened() ? 'أُعيد فتحه' : 'مُقفل'],
            ],
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [],
            'notes' => $dailyClosing->notes,
            'config' => PrintTemplateController::mergeConfigFor('daily_closing_report', $template->config ?? []),
            'setting' => Setting::current(),
            'signatureLabels' => ['أمين الصندوق', 'المشرف المعتمِد'],
        ]);
    }

    public function rangePrint(Request $request)
    {
        $filters = $this->rangeFilters($request);
        $closings = $this->rangeClosings($filters);

        $columns = [
            ['key' => 'date', 'label' => 'الشهر'],
            ['key' => 'cash_accounts_count', 'label' => 'عدد الصناديق'],
            ['key' => 'total_in', 'label' => 'إجمالي الوارد'],
            ['key' => 'total_out', 'label' => 'إجمالي الصادر'],
            ['key' => 'expected_total', 'label' => 'الرصيد المتوقع'],
            ['key' => 'counted_total', 'label' => 'الرصيد الفعلي'],
            ['key' => 'variance_total', 'label' => 'الفرق'],
            ['key' => 'closed_by', 'label' => 'أُقفل بواسطة'],
            ['key' => 'status', 'label' => 'الحالة'],
        ];

        $rows = $this->rangeRows($closings);
        $template = PrintTemplate::resolveForType('daily_closing_range_report');

        return view('print.report', [
            'title' => 'كشف إقفالات لفترة',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [
                ['label' => 'الفترة', 'value' => ($filters['date_from'] ?: 'البداية').' → '.($filters['date_to'] ?: 'الآن')],
            ],
            'columns' => $columns,
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد الإقفالات', 'value' => number_format($closings->count())],
                ['label' => 'إجمالي الفروقات', 'value' => number_format((float) $closings->flatMap->snapshots->sum('variance'), 2)],
            ],
            'notes' => null,
            'config' => PrintTemplateController::mergeConfigFor('daily_closing_range_report', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    public function rangeExport(Request $request)
    {
        $filters = $this->rangeFilters($request);
        $closings = $this->rangeClosings($filters);

        $headers = ['الشهر', 'عدد الصناديق', 'إجمالي الوارد', 'إجمالي الصادر', 'الرصيد المتوقع', 'الرصيد الفعلي', 'الفرق', 'أُقفل بواسطة', 'الحالة'];
        $rows = $this->rangeRows($closings)->map(fn ($r) => [
            $r['date'], $r['cash_accounts_count'], $r['total_in'], $r['total_out'],
            $r['expected_total'], $r['counted_total'], $r['variance_total'], $r['closed_by'], $r['status'],
        ])->all();

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);
        $sheet = $spreadsheet->createSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('كشف الإقفالات');
        ReportExcelHelper::writeSheet($sheet, $headers, $rows);
        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'closing_').'.xlsx';
        $writer->save($tempFile);

        return response()->download($tempFile, 'كشف_إقفالات_'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend(true);
    }

    private function rangeFilters(Request $request): array
    {
        $from = $request->query('date_from');
        $to = $request->query('date_to');

        return [
            'date_from' => is_string($from) && preg_match('/^\d{4}-\d{2}$/', $from) ? $from.'-01' : $from,
            'date_to' => is_string($to) && preg_match('/^\d{4}-\d{2}$/', $to)
                ? \Carbon\Carbon::createFromFormat('!Y-m', $to)->endOfMonth()->toDateString()
                : $to,
        ];
    }

    private function rangeClosings(array $filters)
    {
        return DailyClosing::with(['snapshots', 'closedBy'])
            ->when($filters['date_from'], fn ($q) => $q->whereDate('closing_date', '>=', $filters['date_from']))
            ->when($filters['date_to'], fn ($q) => $q->whereDate('closing_date', '<=', $filters['date_to']))
            ->orderBy('closing_date')
            ->get();
    }

    private function rangeRows($closings)
    {
        return $closings->map(function (DailyClosing $c) {
            $totalIn = (float) $c->snapshots->sum('total_in');
            $totalOut = (float) $c->snapshots->sum('total_out');
            $expected = (float) $c->snapshots->sum('expected_closing_balance');
            $hasAllCounted = ! $c->snapshots->contains(fn ($s) => $s->counted_balance === null);
            $counted = (float) $c->snapshots->sum('counted_balance');
            $variance = (float) $c->snapshots->sum('variance');

            return [
                'date' => $c->closing_date->format('Y-m'),
                'cash_accounts_count' => $c->snapshots->count(),
                'total_in' => number_format($totalIn, 2),
                'total_out' => number_format($totalOut, 2),
                'expected_total' => number_format($expected, 2),
                'counted_total' => $hasAllCounted ? number_format($counted, 2) : '—',
                'variance_total' => number_format($variance, 2),
                'closed_by' => optional($c->closedBy)->name ?? '—',
                'status' => $c->isReopened() ? 'أُعيد فتحه' : 'مُقفل',
                '_highlight' => match (true) {
                    ! $hasAllCounted => null,
                    abs($variance) < 0.01 => 'success',
                    $variance < 0 => 'danger',
                    default => 'warning',
                },
            ];
        })->values();
    }
}
