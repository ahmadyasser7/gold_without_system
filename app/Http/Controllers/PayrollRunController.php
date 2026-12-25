<?php

namespace App\Http\Controllers;

use App\Models\PayrollRun;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Services\PayrollPostingService;
use App\Services\PayrollRunService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PayrollRunController extends Controller
{
    public function index()
    {
        $runs = PayrollRun::withCount('lines')->orderByDesc('period_start')->paginate(20);

        return view('payroll-runs.index', compact('runs'));
    }

    public function print(PayrollRun $payrollRun)
    {
        $payrollRun->load(['lines.employee', 'lines.extraAmounts', 'columns', 'postedBy']);
        $xcols = $payrollRun->columns;
        $f = fn ($v) => number_format((float) $v, 2);

        $rows = $payrollRun->lines->sortBy(fn ($l) => $l->employee?->name)->map(fn ($l) => [
            'employee' => $l->employee?->label() ?? '—',
            'base_salary' => $f($l->base_salary),
            'allowances' => $f((float) $l->housing_allowance + (float) $l->transport_allowance + (float) $l->meal_allowance + (float) $l->phone_allowance),
            'commission' => $f($l->commission_amount),
            'gross' => $f($l->gross_amount),
            'gosi' => $f($l->gosi_employee_amount),
            'advance' => $f($l->advance_deduction),
            'late' => $f($l->late_penalty_deduction),
            'other' => $f($l->other_deduction),
            'net' => $f($l->net_amount),
        ] + $xcols->mapWithKeys(fn ($c) => ['x'.$c->id => $f(optional($l->extraAmounts->firstWhere('payroll_run_column_id', $c->id))->amount ?? 0)])->all() + [
            '_highlight' => (float) $l->net_amount < 0 ? 'danger' : null,
        ])->values()->all();

        $sum = fn (string $col) => $payrollRun->lines->sum($col);
        $template = PrintTemplate::resolveForType('payroll_run');

        return view('print.report', [
            'title' => 'مسيّر رواتب',
            'docNo' => null,
            'docDate' => now(),
            'meta' => [
                ['label' => 'الفترة', 'value' => $payrollRun->period_start->format('Y-m-d').' → '.$payrollRun->period_end->format('Y-m-d')],
                ['label' => 'الحالة', 'value' => $payrollRun->status === 'draft' ? 'مسودة' : 'مُرحّل'],
            ],
            'columns' => collect([
                'employee' => 'الموظف', 'base_salary' => 'الأساسي', 'allowances' => 'البدلات', 'commission' => 'العمولة',
                'gross' => 'الإجمالي', 'gosi' => 'التأمينات', 'advance' => 'السلفة', 'late' => 'غرامات التأخير',
                'other' => 'خصومات أخرى',
            ] + $xcols->mapWithKeys(fn ($c) => ['x'.$c->id => ($c->isAddition() ? '+ ' : '− ').$c->name])->all() + ['net' => 'الصافي'])->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all(),
            'groups' => [['title' => null, 'rows' => $rows, 'subtotal' => null]],
            'totals' => [
                ['label' => 'عدد الموظفين', 'value' => number_format($payrollRun->lines->count())],
                ['label' => 'الإجمالي', 'value' => $f($sum('gross_amount'))],
                ['label' => 'إجمالي الخصومات', 'value' => $f($sum('gosi_employee_amount') + $sum('advance_deduction') + $sum('late_penalty_deduction') + $sum('other_deduction'))],
                ['label' => 'صافي الرواتب', 'value' => $f($sum('net_amount'))],
            ],
            'notes' => null,
            'config' => PrintTemplateController::mergeConfigFor('payroll_run', $template->config ?? []),
            'setting' => Setting::current(),
        ]);
    }

    public function store(Request $request, PayrollRunService $service)
    {
        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        $overlapping = PayrollRun::where('period_start', $validated['period_start'])
            ->where('period_end', $validated['period_end'])
            ->exists();

        if ($overlapping) {
            return back()->with('error', 'يوجد مسيّر رواتب بنفس الفترة بالضبط مسبقًا.')->withInput();
        }

        $run = $service->generate($validated['period_start'], $validated['period_end']);

        return redirect()->route('payroll-runs.show', $run)->with('status', 'تم توليد مسيّر الرواتب — راجع السطور قبل الاعتماد.');
    }

    public function show(PayrollRun $payrollRun)
    {
        $payrollRun->load(['lines.employee', 'lines.extraAmounts', 'columns', 'journalEntry', 'createdBy', 'postedBy']);
        $accounts = \App\Models\AccountingAccount::where('is_group', false)->orderBy('code')->get(['id', 'code', 'name_ar']);

        return view('payroll-runs.show', compact('payrollRun', 'accounts'));
    }

    public function update(Request $request, PayrollRun $payrollRun, PayrollRunService $service)
    {
        if ($payrollRun->status !== 'draft') {
            return back()->with('error', 'هذا المسيّر مُرحّل بالفعل — ما ينعدّل.');
        }

        $validated = $request->validate([
            'advance_deduction' => ['nullable', 'array'],
            'advance_deduction.*' => ['nullable', 'numeric', 'min:0'],
            'late_penalty_deduction' => ['nullable', 'array'],
            'late_penalty_deduction.*' => ['nullable', 'numeric', 'min:0'],
            'other_deduction' => ['nullable', 'array'],
            'other_deduction.*' => ['nullable', 'numeric', 'min:0'],
            'extra' => ['nullable', 'array'],
            'extra.*' => ['nullable', 'array'],
            'extra.*.*' => ['nullable', 'numeric', 'min:0'],
        ]);
        $payrollRun->load('columns');
        $colKinds = $payrollRun->columns->mapWithKeys(fn ($c) => [$c->id => $c->isAddition()]);

        // نتحقق من كل الأسطر قبل أي حفظ: الصافي السالب يرفض الحفظ كله ويسمّي الموظف.
        $values = [];
        foreach ($payrollRun->lines as $line) {
            $advance = (float) ($validated['advance_deduction'][$line->id] ?? 0);
            $late = (float) ($validated['late_penalty_deduction'][$line->id] ?? 0);
            $other = (float) ($validated['other_deduction'][$line->id] ?? 0);
            $xa = 0.0; $xd = 0.0;
            foreach ((array) ($validated['extra'][$line->id] ?? []) as $cid => $amt) {
                if (! $colKinds->has((int) $cid)) { continue; }
                if ($colKinds[(int) $cid]) { $xa += (float) $amt; } else { $xd += (float) $amt; }
            }
            $net = round((float) $line->gross_amount - (float) $line->gosi_employee_amount - $advance - $late - $other + $xa - $xd, 2);

            if ($net < 0) {
                return back()->withInput()->with('error', 'الخصومات أكبر من إجمالي راتب "'.$line->employee->label().'" فيصير الصافي سالبًا — صحّح الخصومات وأعد الحفظ.');
            }

            $values[$line->id] = [$advance, $late, $other];
        }

        foreach ($payrollRun->lines as $line) {
            [$advance, $late, $other] = $values[$line->id];
            foreach ($colKinds->keys() as $cid) {
                \App\Models\PayrollRunLineAmount::updateOrCreate(['payroll_run_line_id' => $line->id, 'payroll_run_column_id' => $cid], ['amount' => (float) ($validated['extra'][$line->id][$cid] ?? 0)]);
            }
            $line->unsetRelation('extraAmounts');
            $line->advance_deduction = $advance;
            $line->late_penalty_deduction = $late;
            $line->other_deduction = $other;
            $line->save();
            $service->recalculate($line);
        }

        return back()->with('status', 'تم حفظ التعديلات.');
    }

    public function storeColumn(Request $request, PayrollRun $payrollRun)
    {
        if ($payrollRun->status !== 'draft') {
            return back()->with('error', 'المسيّر مُرحّل — ما تقدر تضيف أعمدة.');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'kind' => ['required', 'in:addition,deduction'],
            'accounting_account_id' => ['required', 'integer', function ($attr, $v, $fail) { if (! \App\Models\AccountingAccount::where('id', $v)->where('is_group', false)->exists()) { $fail('الحساب المحاسبي المحدد غير صالح.'); } }],
        ], ['name.required' => 'اكتب اسم العمود.', 'accounting_account_id.required' => 'اختر الحساب المحاسبي للعمود.']);
        $payrollRun->columns()->create($data + ['sort' => (int) $payrollRun->columns()->max('sort') + 1]);

        return back()->with('status', 'تمت إضافة العمود.');
    }

    public function destroyColumn(PayrollRun $payrollRun, \App\Models\PayrollRunColumn $column, PayrollRunService $service)
    {
        if ($payrollRun->status !== 'draft' || $column->payroll_run_id !== $payrollRun->id) {
            return back()->with('error', 'ما تقدر تحذف هذا العمود.');
        }
        $column->delete();
        foreach ($payrollRun->lines()->get() as $line) { $service->recalculate($line); }

        return back()->with('status', 'تم حذف العمود.');
    }

    public function post(PayrollRun $payrollRun, PayrollPostingService $posting)
    {
        try {
            $posting->post($payrollRun);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('status', 'تم اعتماد وترحيل مسيّر الرواتب.');
    }

    public function destroy(PayrollRun $payrollRun)
    {
        if ($payrollRun->status !== 'draft') {
            return back()->with('error', 'ما تقدر تحذف مسيّر مُرحّل.');
        }

        $payrollRun->delete();

        return redirect()->route('payroll-runs.index')->with('status', 'تم حذف مسيّر الرواتب.');
    }
}
