<?php

namespace App\Http\Controllers;

use App\Models\CategoryWeightBalance;
use App\Models\WeightStocktake;
use App\Services\EmployeeScopeService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * المرحلة 7 (الجرد العام) من ميزة "الذهب بالوزن": شاشة مقارنة/عرض فقط — بدون أي
 * قيد محاسبي وبدون أي تعديل على CategoryWeightBalance نفسه (راجع
 * gold_weight_pool_design_approved.md، بند 11). "الرصيد المتوقع" = القيمة الحية
 * الحالية لـCategoryWeightBalance.weight_grams، والفرق = الوزن الفعلي المعدود
 * يدويًا − الرصيد المتوقع، يُعرض فقط بدون أي تصحيح تلقائي للرصيد.
 */
class WeightStocktakeController extends Controller
{
    public function index()
    {
        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();

        $balances = CategoryWeightBalance::with(['category', 'warehouse'])
            ->when($allowedWarehouseIds !== null, fn ($q) => $q->whereIn('warehouse_id', $allowedWarehouseIds))
            ->get()
            ->sortBy([
                fn ($b) => $b->category->name ?? '',
                fn ($b) => $b->warehouse->name ?? '',
            ])
            ->values();

        $sessions = WeightStocktake::with('createdByEmployee')
            ->withCount('lines')
            ->orderByDesc('stocktake_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return view('weight-stocktakes.index', compact('balances', 'sessions'));
    }

    public function store(Request $request)
    {
        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();

        $validated = $request->validate([
            'stocktake_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.balance_id' => ['required', 'integer', TenantRule::exists('category_weight_balances')],
            // nullable عمدًا: الشاشة تُرسل صفًا لكل رصيد وزن موجود حتى لو المستخدم ما عدّه،
            // والفلترة الفعلية (تجاهل الأصناف بدون وزن فعلي مُدخَل) تتم أدناه بالخادم فقط —
            // لا يصح الاعتماد على تعطيل حقول بالمتصفح لضمان هذا (راجع تعليق الـJS بالشاشة).
            'lines.*.actual_weight_grams' => ['nullable', 'numeric', 'min:0'],
        ]);

        $enteredLines = collect($validated['lines'])->filter(
            fn (array $line) => isset($line['actual_weight_grams']) && $line['actual_weight_grams'] !== ''
        )->values();

        abort_if($enteredLines->isEmpty(), 422, 'أدخل الوزن الفعلي المعدود لصنف واحد على الأقل قبل الحفظ.');

        $balanceIds = $enteredLines->pluck('balance_id')->all();
        $balances = CategoryWeightBalance::with(['category', 'warehouse'])->whereIn('id', $balanceIds)->get()->keyBy('id');

        foreach ($enteredLines as $line) {
            $balance = $balances->get($line['balance_id']);
            abort_if(! $balance, 422, 'رصيد وزن غير موجود ضمن الأسطر المُرسَلة.');
            abort_if(
                $allowedWarehouseIds !== null && ! in_array((int) $balance->warehouse_id, $allowedWarehouseIds, true),
                403,
                'المستودع "'.($balance->warehouse->name ?? '').'" خارج نطاق صلاحياتك.'
            );
        }

        $weightStocktake = DB::transaction(function () use ($validated, $enteredLines, $balances) {
            $weightStocktake = WeightStocktake::create([
                'weight_stocktake_no' => WeightStocktake::nextNumber(),
                'stocktake_date' => $validated['stocktake_date'],
                'notes' => $validated['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($enteredLines as $line) {
                $balance = $balances->get($line['balance_id']);
                $expected = (float) $balance->weight_grams;
                $actual = (float) $line['actual_weight_grams'];

                $weightStocktake->lines()->create([
                    'product_category_id' => $balance->product_category_id,
                    'warehouse_id' => $balance->warehouse_id,
                    'expected_weight_grams' => $expected,
                    'actual_weight_grams' => $actual,
                    'difference_grams' => round($actual - $expected, 3),
                ]);
            }

            return $weightStocktake;
        });

        return redirect()->route('weight-stocktakes.show', $weightStocktake)
            ->with('status', 'تم حفظ جلسة الجرد بـ'.$weightStocktake->lines()->count().' سطر.');
    }

    public function show(WeightStocktake $weightStocktake)
    {
        $weightStocktake->load(['lines.category', 'lines.warehouse', 'createdByEmployee']);

        return view('weight-stocktakes.show', compact('weightStocktake'));
    }
}
