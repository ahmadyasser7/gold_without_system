<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeeCommissionSetting;
use App\Models\ProductVariantDefinition;
use App\Models\Role;
use App\Models\Workspace;
use App\Services\WorkspaceAccessService;
use App\Support\CurrentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    /**
     * قائمة الموظفين.
     */
    public function index()
    {
        $employees = Employee::orderBy('name')->get();

        $workspaceChips = [];
        $actor = Auth::user();
        if ($actor && current_employee()?->is_admin) {
            $workspaceChips = app(WorkspaceAccessService::class)->accessibleWorkspaceNames(
                $actor,
                $employees->pluck('account_id')->filter()->unique()->values()->all(),
                CurrentWorkspace::id()
            );
        }

        return view('employees.index', compact('employees', 'workspaceChips'));
    }

    /**
     * نتائج بحث لحظي عن الموظفين (نفس نمط CustomerController::searchOptions) — تُستخدم بمنتقي
     * الموظفين متعدد الاختيار بكشف حساب الموظف.
     */
    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));

        if ($term === '') {
            return response()->json([]);
        }

        $employees = Employee::query()
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('employee_code', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");

                if (ctype_digit($term)) {
                    $query->orWhere('id', (int) $term);
                }
            })
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [ctype_digit($term) ? (int) $term : 0])
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'name', 'employee_code', 'email']);

        return response()->json($employees);
    }

    /**
     * نموذج إضافة موظف جديد.
     */
    public function create()
    {
        $variantDefinitions = ProductVariantDefinition::where('is_active', true)
            ->where('value_type', 'number')
            ->orderBy('sort_order')
            ->get();
        $roles = Role::orderBy('name')->get();

        return view('employees.create', compact('variantDefinitions', 'roles'));
    }

    /**
     * حفظ موظف جديد.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'employee_code' => $this->codeRules(),
            'email' => ['nullable', 'required_without:employee_code', 'email', 'max:150', Rule::unique('employees', 'email')->where('workspace_id', current_workspace()->id)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
            'role_id' => ['nullable', Rule::exists('roles', 'id')->where('workspace_id', current_workspace()->id)],
            ...$this->commissionRules(),
            ...$this->payrollRules(),
        ]);

        // بدون بريد حقيقي: نولّد بريدًا داخليًا من الرمز (جدولا accounts/employees يشترطان بريدًا فريدًا).
        $validated['email'] = filled($validated['email'] ?? null)
            ? $validated['email']
            : Employee::placeholderEmail($validated['employee_code']);

        $existingAccount = Account::where('email', $validated['email'])->first();
        if ($existingAccount) {
            $actor = Auth::user();
            $grantFrom = $actor && current_employee()?->is_admin
                ? app(WorkspaceAccessService::class)->workspacesWhereAccessCouldBeGrantedFrom($actor, $existingAccount, (int) CurrentWorkspace::id())
                : [];

            throw ValidationException::withMessages([
                'email' => $grantFrom
                    ? 'هذا البريد لموظف موجود في مساحة «'.implode('» و«', $grantFrom).'»؛ لا يُربط تلقائيًا. افتح صفحة تعديله هناك وفعّل الوصول لهذه المساحة من قسم «الوصول لمساحات عمل أخرى».'
                    : 'هذا البريد مرتبط بحساب دخول موجود مسبقًا. لا يتم ربط الحسابات بمساحات عمل أخرى تلقائيًا؛ استخدم دعوة/منح وصول صريح عند الحاجة.',
            ]);
        }

        $account = Account::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $employee = Employee::create([
            'account_id' => $account->id,
            'name' => $validated['name'],
            'employee_code' => $validated['employee_code'] ?? null,
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'is_active' => $request->boolean('is_active', true),
            'role_id' => $validated['role_id'] ?? null,
            ...$this->payrollData($request, $validated),
        ]);

        $this->saveCommissionSetting($employee, $validated);

        if ($workspaceId = session('current_workspace_id')) {
            Workspace::find($workspaceId)?->accounts()->syncWithoutDetaching([$account->id => ['is_owner' => false]]);
        }

        $status = 'تمت إضافة الموظف بنجاح.';

        return redirect()->route('employees.index')->with('status', $status);
    }

    /**
     * ملف الموظف (V2 فقط — بياناته من App\Support\V2EmployeeData). مستخدم V1 لا توجد له صفحة ملف فيُحوَّل للتعديل.
     */
    public function show(Employee $employee)
    {
        if (! ui_v2()) {
            return redirect()->route('employees.edit', $employee);
        }

        return view('employees.show', compact('employee'));
    }

    /**
     * نموذج تعديل موظف.
     */
    public function edit(Employee $employee)
    {
        $employee->load(['commissionSetting.variantRates']);

        $variantDefinitions = ProductVariantDefinition::where('is_active', true)
            ->where('value_type', 'number')
            ->orderBy('sort_order')
            ->get();

        $commissionEntries = $employee->commissionEntries()
            ->with('salesInvoice:id,invoice_no,total,posted_at')
            ->latest()
            ->limit(15)
            ->get();

        $roles = Role::orderBy('name')->get();

        $access = $this->workspaceAccessData($employee);

        return view('employees.edit', array_merge(
            compact('employee', 'variantDefinitions', 'commissionEntries', 'roles'),
            $access
        ));
    }

    /**
     * تحديث بيانات موظف.
     */
    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            // الرمز يُقفل بعد حفظه؛ يُقبل فقط للموظف الذي ما عنده رمز بعد.
            'employee_code' => filled($employee->employee_code) ? ['nullable'] : $this->codeRules($employee->id),
            'email' => ['nullable', 'email', 'max:150', Rule::unique('employees', 'email')->ignore($employee->id)->where('workspace_id', current_workspace()->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
            'role_id' => ['nullable', Rule::exists('roles', 'id')->where('workspace_id', current_workspace()->id)],
            ...$this->commissionRules(),
            ...$this->payrollRules(),
        ]);

        if (filled($employee->employee_code)) {
            $validated['employee_code'] = $employee->employee_code;
        }

        // ترك البريد فارغًا يُبقي البريد الحالي؛ ولا يُسمح بموظف بلا رمز ولا بريد حقيقي.
        if (blank($validated['email'] ?? null)) {
            $validated['email'] = $employee->email;
        }

        if (filled($employee->employee_code) || filled($validated['employee_code'] ?? null)) {
            // الرمز موجود → البريد الداخلي المولَّد مقبول.
        } elseif ($employee->hasPlaceholderEmail() || blank($validated['email'])) {
            return back()->withErrors(['employee_code' => 'أدخل رمز الموظف أو بريدًا إلكترونيًا.'])->withInput();
        }

        $accessInput = $request->input('workspace_access');
        if (is_array($accessInput) && $accessInput !== []) {
            abort_unless(current_employee()?->is_admin, 403);
        }

        $accessInput = $request->input('workspace_access');
        $accessPlans = [];
        if (is_array($accessInput) && $accessInput !== []) {
            abort_unless(current_employee()?->is_admin, 403);
            // تحقق كامل قبل أي كتابة — فشله يمنع حفظ كل التعديلات (يرجع للنموذج بأخطائه).
            $accessPlans = app(WorkspaceAccessService::class)->prepare($employee, Auth::user(), CurrentWorkspace::id(), $accessInput, $validated['email']);
        }

        $account = $employee->account_id ? Account::find($employee->account_id) : null;

        if ($account) {
            $account->name = $validated['name'];

            if ($account->email !== $validated['email']) {
                $conflict = Account::where('email', $validated['email'])->where('id', '!=', $account->id)->exists();

                if ($conflict) {
                    return back()->withErrors(['email' => 'هذا البريد مستخدم بالفعل لحساب دخول آخر بمساحة عمل أخرى.'])->withInput();
                }

                $account->email = $validated['email'];
            }

            if (! empty($validated['password'])) {
                $account->password = $validated['password'];
            }

            $account->save();
        }

        $employee->name = $validated['name'];
        $employee->employee_code = $validated['employee_code'] ?? null;
        $employee->email = $validated['email'];
        $employee->is_active = $request->boolean('is_active', true);
        $employee->role_id = $validated['role_id'] ?? null;
        $employee->fill($this->payrollData($request, $validated));

        if (! empty($validated['password'])) {
            $employee->password = bcrypt($validated['password']);
        }

        $employee->save();

        $this->saveCommissionSetting($employee, $validated);

        $status = 'تم تحديث بيانات الموظف.';

        if ($accessPlans) {
            $changed = app(WorkspaceAccessService::class)->commit($accessPlans, $employee->fresh(), $validated['email']);
            if ($changed) {
                $status .= ' تم تحديث الوصول لمساحات: '.implode('، ', $changed).'.';
            }
        }

        return redirect()->route('employees.index')->with('status', $status);
    }

    /**
     * تفعيل/تعطيل موظف.
     */
    public function toggleActive(Employee $employee)
    {
        if ($employee->id === current_employee()?->id && $employee->is_active) {
            return back()->with('error', 'لا يمكنك تعطيل حسابك الخاص.');
        }

        $employee->update(['is_active' => ! $employee->is_active]);

        return back()->with('status', $employee->is_active ? 'تم تفعيل الموظف.' : 'تم تعطيل الموظف.');
    }

    /**
     * بيانات قسم «الوصول لمساحات عمل أخرى». فارغ لغير المدير، أو عند تعديل حسابك الشخصي،
     * أو لموظف بلا حساب دخول.
     */
    private function workspaceAccessData(Employee $employee): array
    {
        $actor = Auth::user();
        $empty = ['workspaceAccess' => [], 'accountWorkspaceNames' => []];

        if (! $actor || ! current_employee()?->is_admin || ! $employee->account_id) {
            return $empty;
        }

        $service = app(WorkspaceAccessService::class);
        $names = $service->accessibleWorkspaceNames($actor, [(int) $employee->account_id], CurrentWorkspace::id())[$employee->account_id] ?? [];

        if ((int) $employee->account_id === (int) $actor->id) {
            return ['workspaceAccess' => [], 'accountWorkspaceNames' => $names];
        }

        $target = Account::find($employee->account_id);
        $workspaces = $service->grantableWorkspaces($actor, CurrentWorkspace::id());

        return [
            'workspaceAccess' => $target ? $service->stateFor($target, $workspaces) : [],
            'accountWorkspaceNames' => $names,
        ];
    }

    /**
     * أدوار مساحة أخرى + معاينة صلاحياتها (JSON للقراءة فقط) — يتطلب مديرًا وحق منح الوصول لتلك المساحة.
     */
    public function workspaceRoles(Workspace $workspace, WorkspaceAccessService $service)
    {
        abort_unless(current_employee()?->is_admin, 403);

        try {
            $service->assertGrantable(Auth::user(), $workspace->id, CurrentWorkspace::id());
        } catch (ValidationException) {
            abort(403);
        }

        return response()->json(['roles' => $service->rolePreviews($workspace)]);
    }

    /** رمز الموظف: 3 أرقام بالضبط، فريد على كل الشركات (الدخول يتم قبل اختيار الشركة). */
    private function codeRules(?int $ignoreId = null): array
    {
        $unique = Rule::unique('employees', 'employee_code');
        if ($ignoreId) {
            $unique->ignore($ignoreId);
        }

        return ['nullable', 'regex:/^\d{3}$/', $unique];
    }

    private function payrollRules(): array
    {
        return [
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'housing_allowance' => ['nullable', 'numeric', 'min:0'],
            'transport_allowance' => ['nullable', 'numeric', 'min:0'],
            'meal_allowance' => ['nullable', 'numeric', 'min:0'],
            'phone_allowance' => ['nullable', 'numeric', 'min:0'],
            'gosi_enabled' => ['nullable', 'boolean'],
            'gosi_employee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'gosi_company_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'medical_insurance_enabled' => ['nullable', 'boolean'],
            'medical_insurance_monthly_cost' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    private function payrollData(Request $request, array $validated): array
    {
        $gosiEnabled = $request->boolean('gosi_enabled');
        $medicalEnabled = $request->boolean('medical_insurance_enabled');

        return [
            'base_salary' => $validated['base_salary'] ?? 0,
            'housing_allowance' => $validated['housing_allowance'] ?? 0,
            'transport_allowance' => $validated['transport_allowance'] ?? 0,
            'meal_allowance' => $validated['meal_allowance'] ?? 0,
            'phone_allowance' => $validated['phone_allowance'] ?? 0,
            'gosi_enabled' => $gosiEnabled,
            'gosi_employee_percent' => $gosiEnabled ? ($validated['gosi_employee_percent'] ?? null) : null,
            'gosi_company_percent' => $gosiEnabled ? ($validated['gosi_company_percent'] ?? null) : null,
            'medical_insurance_enabled' => $medicalEnabled,
            'medical_insurance_monthly_cost' => $medicalEnabled ? ($validated['medical_insurance_monthly_cost'] ?? null) : null,
        ];
    }

    private function commissionRules(): array
    {
        return [
            'commission_enabled' => ['nullable', 'boolean'],
            'commission_method' => ['nullable', Rule::in(array_keys(EmployeeCommissionSetting::METHODS))],
            'commission_invoice_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_profit_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commission_fixed_per_invoice' => ['nullable', 'numeric', 'min:0'],
            'commission_gold_rate' => ['nullable', 'numeric', 'min:0'],
            'commission_variant_rates' => ['nullable', 'array'],
            'commission_variant_rates.*' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    private function saveCommissionSetting(Employee $employee, array $data): void
    {
        $enabled = (bool) ($data['commission_enabled'] ?? false);

        $setting = EmployeeCommissionSetting::updateOrCreate(
            ['employee_id' => $employee->id],
            [
                'enabled' => $enabled,
                'method' => $enabled ? ($data['commission_method'] ?? null) : null,
                'invoice_percent' => $data['commission_invoice_percent'] ?? null,
                'profit_percent' => $data['commission_profit_percent'] ?? null,
                'fixed_per_invoice' => $data['commission_fixed_per_invoice'] ?? null,
                'gold_rate' => $data['commission_gold_rate'] ?? null,
            ]
        );

        $setting->variantRates()->delete();

        foreach ($data['commission_variant_rates'] ?? [] as $variantDefinitionId => $rate) {
            if ((float) $rate <= 0) {
                continue;
            }

            $setting->variantRates()->create([
                'variant_definition_id' => $variantDefinitionId,
                'rate' => $rate,
            ]);
        }
    }
}
