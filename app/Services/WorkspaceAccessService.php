<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Employee;
use App\Models\Role;
use App\Models\RolePagePermission;
use App\Models\Workspace;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * منح حساب موظف وصولًا لمساحات عمل فرعية أخرى بدور مستقل لكل مساحة، من صفحة تعديل الموظف.
 *
 * الراتب والبدلات والتأمينات مستقلة أيضًا لكل مساحة: تُحفظ بصف الموظف في تلك المساحة (مفتاح
 * `payroll` داخل مدخلات المساحة، وغيابه = لا تغيير)، فيقرؤها مسيّر رواتب تلك المساحة كما هي.
 * العمولة لا تُدار من هنا: تُضبط من داخل المساحة نفسها.
 *
 * العزل: كل استعلام عبر مساحات يستخدم withoutGlobalScopes() مع workspace_id صريح، ولا يُبدَّل
 * CurrentWorkspace أبدًا (الصفوف الجديدة تُعبَّأ workspace_id يدويًا) — فلا حاجة لاسترجاعه ولا
 * خطر تسرّب سياق. هذه الخدمة هي المكان الوحيد المقصود الذي يقرأ/يكتب صفوفًا لمساحة غير الحالية.
 *
 * الإلغاء لا يحذف شيئًا: يفصل ربط account_workspace ويعطّل صف الموظف (is_active=false) مع
 * إبقاء الصف ودوره وتاريخه. إعادة التفعيل تعيد الربط وتفعّل الصف نفسه.
 */
class WorkspaceAccessService
{
    public const ADMIN_ROLE = 'admin';

    /** «بدون دور»: يُضاف الموظف لمساحة للرواتب فقط (بلا دور ولا دخول). */
    public const NO_ROLE = 'none';

    /** لاحقة شارة المساحة في قائمة الموظفين لمن هو فيها للرواتب فقط. */
    public const PAYROLL_CHIP_SUFFIX = ' — رواتب';

    /** مبالغ الراتب والبدلات المحفوظة بصف الموظف في كل مساحة. */
    public const PAYROLL_AMOUNT_FIELDS = ['base_salary', 'housing_allowance', 'transport_allowance', 'meal_allowance', 'phone_allowance'];

    public function __construct(private PagePermissionService $permissions) {}

    /**
     * المساحات الفرعية النشطة (غير الحالية) التي يحق للفاعل منح الوصول إليها: مرتبط بها، وهو مالكها
     * أو عنده فيها موظف مدير نشط. لا تشمل الرئيسية ولا المؤرشفة ولا المعطّلة ولا الحالية.
     *
     * @return Collection<int, Workspace>
     */
    public function grantableWorkspaces(Account $actor, ?int $currentWorkspaceId): Collection
    {
        $candidates = $actor->workspaces()
            ->where('workspaces.is_active', true)
            ->whereNull('workspaces.archived_at')
            ->where('workspaces.type', 'sub')
            ->when($currentWorkspaceId, fn ($q) => $q->where('workspaces.id', '!=', $currentWorkspaceId))
            ->orderBy('workspaces.name')
            ->get();

        if ($candidates->isEmpty()) {
            return $candidates;
        }

        $adminIn = Employee::withoutGlobalScopes()
            ->where('account_id', $actor->id)
            ->whereIn('workspace_id', $candidates->pluck('id'))
            ->where('is_admin', true)
            ->where('is_active', true)
            ->pluck('workspace_id')
            ->all();

        return $candidates
            ->filter(fn (Workspace $w) => (bool) $w->pivot->is_owner || in_array($w->id, $adminIn, true))
            ->values();
    }

    /**
     * حالة الحساب الهدف في كل مساحة قابلة للمنح، مع أدوار كل مساحة (بدون المعاينة).
     *
     * @param  Collection<int, Workspace>  $workspaces
     * @return list<array<string, mixed>>
     */
    public function stateFor(Account $target, Collection $workspaces): array
    {
        if ($workspaces->isEmpty()) {
            return [];
        }

        $ids = $workspaces->pluck('id');

        $links = DB::connection('central')->table('account_workspace')
            ->where('account_id', $target->id)
            ->whereIn('workspace_id', $ids)
            ->get()
            ->keyBy('workspace_id');

        $rows = Employee::withoutGlobalScopes()
            ->where('account_id', $target->id)
            ->whereIn('workspace_id', $ids)
            ->get()
            ->keyBy('workspace_id');

        $roles = Role::withoutGlobalScopes()
            ->whereIn('workspace_id', $ids)
            ->orderBy('name')
            ->get(['id', 'name', 'workspace_id'])
            ->groupBy('workspace_id');

        return $workspaces->map(function (Workspace $w) use ($links, $rows, $roles) {
            $link = $links->get($w->id);
            $row = $rows->get($w->id);
            // «للرواتب فقط»: صف نشط بلا دور ولا ربط (لا دخول) — يظهر مفعّلًا بخيار «بدون دور».
            $payrollOnly = $row && ! $link && $row->is_active && ! $row->is_admin && $row->role_id === null;

            return [
                'id' => $w->id,
                'name' => $w->name,
                'linked' => (bool) $link,
                'is_owner' => (bool) ($link->is_owner ?? false),
                'payroll_only' => (bool) $payrollOnly,
                'enabled' => (bool) $link || $payrollOnly,
                'active' => $row ? (bool) $row->is_active : true,
                'role' => $payrollOnly ? self::NO_ROLE : ($row ? ($row->is_admin ? self::ADMIN_ROLE : (string) ($row->role_id ?? '')) : ''),
                'roles' => ($roles->get($w->id) ?? collect())->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values()->all(),
                'payroll' => $this->payrollState($row),
            ];
        })->all();
    }

    /** قيم الراتب الحالية بصف الموظف في المساحة (أصفار/فارغ إن لم يوجد صف بعد). */
    private function payrollState(?Employee $row): array
    {
        $state = [];
        foreach (self::PAYROLL_AMOUNT_FIELDS as $field) {
            $state[$field] = (float) ($row?->{$field} ?? 0);
        }

        return $state + [
            'gosi_enabled' => (bool) ($row?->gosi_enabled ?? false),
            'gosi_employee_percent' => $row?->gosi_employee_percent !== null ? (float) $row->gosi_employee_percent : null,
            'gosi_company_percent' => $row?->gosi_company_percent !== null ? (float) $row->gosi_company_percent : null,
            'medical_insurance_enabled' => (bool) ($row?->medical_insurance_enabled ?? false),
            'medical_insurance_monthly_cost' => $row?->medical_insurance_monthly_cost !== null ? (float) $row->medical_insurance_monthly_cost : null,
        ];
    }

    /**
     * يتحقق من مدخلات الراتب لمساحة ويحوّلها لسمات تُكتب بصف الموظف. المفاتيح الغائبة لا تُمَسّ؛
     * وإلغاء تفعيل التأمينات/الطبي يمسح نسبتيهما وتكلفته (كما بنموذج الموظف). فارغ = لا تغيير.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function payrollAttributes(array $entry, Workspace $workspace): array
    {
        $input = $entry['payroll'] ?? null;
        if (! is_array($input) || $input === []) {
            return [];
        }

        $validator = Validator::make($input, [
            'base_salary' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'housing_allowance' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'transport_allowance' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'meal_allowance' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'phone_allowance' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'gosi_enabled' => ['nullable', 'boolean'],
            'gosi_employee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'gosi_company_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'medical_insurance_enabled' => ['nullable', 'boolean'],
            'medical_insurance_monthly_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ], [], [
            'base_salary' => 'الراتب الأساسي', 'housing_allowance' => 'بدل السكن', 'transport_allowance' => 'بدل الانتقال',
            'meal_allowance' => 'بدل الوجبة', 'phone_allowance' => 'بدل الهاتف',
            'gosi_employee_percent' => 'نسبة خصم الموظف', 'gosi_company_percent' => 'نسبة تحمّل الشركة',
            'medical_insurance_monthly_cost' => 'تكلفة التأمين الطبي',
        ]);

        if ($validator->fails()) {
            $errors = [];
            foreach ($validator->errors()->messages() as $key => $messages) {
                $errors['workspace_access.'.$workspace->id.'.payroll.'.$key] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }

        $decimal = fn ($v) => ($v === null || $v === '') ? null : round((float) $v, 2);
        $out = [];

        foreach (self::PAYROLL_AMOUNT_FIELDS as $field) {
            if (array_key_exists($field, $input)) {
                $out[$field] = $decimal($input[$field]) ?? 0.0;
            }
        }

        if (array_key_exists('gosi_enabled', $input)) {
            $on = filter_var($input['gosi_enabled'], FILTER_VALIDATE_BOOLEAN);
            $out['gosi_enabled'] = $on;
            $out['gosi_employee_percent'] = $on ? $decimal($input['gosi_employee_percent'] ?? null) : null;
            $out['gosi_company_percent'] = $on ? $decimal($input['gosi_company_percent'] ?? null) : null;
        }

        if (array_key_exists('medical_insurance_enabled', $input)) {
            $on = filter_var($input['medical_insurance_enabled'], FILTER_VALIDATE_BOOLEAN);
            $out['medical_insurance_enabled'] = $on;
            $out['medical_insurance_monthly_cost'] = $on ? $decimal($input['medical_insurance_monthly_cost'] ?? null) : null;
        }

        return $out;
    }

    /** هل تختلف سمات الراتب المطلوبة عن المحفوظة بصف الموظف؟ (صف غير موجود = نعم متى طُلبت سمات). */
    private function payrollDiffers(?Employee $row, array $payroll): bool
    {
        if (! $payroll) {
            return false;
        }

        if (! $row) {
            return true;
        }

        foreach ($payroll as $field => $value) {
            $current = $row->{$field};

            if (is_bool($value)) {
                if ((bool) $current !== $value) {
                    return true;
                }
            } elseif ($value === null || $current === null) {
                if ($value !== ($current === null ? null : (float) $current)) {
                    return true;
                }
            } elseif (round((float) $current, 2) !== round((float) $value, 2)) {
                return true;
            }
        }

        return false;
    }

    /**
     * معاينة للقراءة فقط لصلاحيات أدوار مساحة: لكل دور الصفحات (مجمّعة بالمجموعة) والإجراءات.
     *
     * @return list<array<string, mixed>>
     */
    public function rolePreviews(Workspace $workspace): array
    {
        $roles = Role::withoutGlobalScopes()->where('workspace_id', $workspace->id)->orderBy('name')->get(['id', 'name']);
        $perms = RolePagePermission::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)
            ->whereIn('role_id', $roles->pluck('id'))
            ->get()
            ->groupBy('role_id');

        $pages = $this->permissions->pages($workspace);
        $groups = $this->permissions->groups();
        $actionLabels = $this->permissions->actions();

        return $roles->map(function ($role) use ($perms, $pages, $groups, $actionLabels) {
            $byGroup = [];
            $pageCount = 0;

            foreach (($perms->get($role->id) ?? collect()) as $perm) {
                $actions = array_values(array_filter((array) $perm->actions, fn ($a) => isset($actionLabels[$a])));
                if (! $actions || ! isset($pages[$perm->page_key])) {
                    continue;
                }
                $page = $pages[$perm->page_key];
                $byGroup[$page['group']][] = [
                    'label' => $page['label'],
                    'actions' => array_map(fn ($a) => $actionLabels[$a], $actions),
                ];
                $pageCount++;
            }

            $summary = [];
            foreach ($groups as $groupKey => $groupLabel) {
                if (isset($byGroup[$groupKey])) {
                    $summary[] = ['group' => $groupLabel, 'pages' => $byGroup[$groupKey]];
                }
            }

            return ['id' => $role->id, 'name' => $role->name, 'pages_count' => $pageCount, 'summary' => $summary];
        })->values()->all();
    }

    /** @throws ValidationException إن لم تكن المساحة ضمن ما يحق للفاعل منحه. */
    public function assertGrantable(Account $actor, int $workspaceId, ?int $currentWorkspaceId): Workspace
    {
        $workspace = $this->grantableWorkspaces($actor, $currentWorkspaceId)->firstWhere('id', $workspaceId);

        if (! $workspace) {
            throw ValidationException::withMessages([
                'workspace_access' => 'مساحة العمل المطلوبة غير متاحة لمنح الوصول إليها.',
            ]);
        }

        return $workspace;
    }

    /**
     * يتحقق من كل المدخلات دون كتابة أي شيء ويرجع خطة التنفيذ (المفاتيح الغائبة من $input لا تُمَسّ).
     * $email هو البريد النهائي للموظف بعد الحفظ (قد يتغير في نفس الطلب) ويُفحص تعارضه بكل مساحة.
     *
     * @param  array<int|string, array<string, mixed>>  $input  [workspace_id => ['enabled'=>bool,'role'=>'admin'|id,'active'=>bool,'payroll'=>[base_salary,…]?]]
     * @return list<array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function prepare(Employee $source, Account $actor, ?int $currentWorkspaceId, array $input, ?string $email = null): array
    {
        if ($input === [] || ! $source->account_id) {
            return [];
        }

        // لا يُدار وصول حسابك الشخصي من هنا (يمنع قفل نفسك).
        if ((int) $source->account_id === (int) $actor->id) {
            throw ValidationException::withMessages(['workspace_access' => 'لا يمكنك تعديل وصول حسابك الشخصي لمساحات أخرى من هنا.']);
        }

        $target = Account::find($source->account_id);
        if (! $target) {
            return [];
        }

        $email = $email ?: (string) $target->email;
        $grantable = $this->grantableWorkspaces($actor, $currentWorkspaceId)->keyBy('id');
        $plans = [];

        foreach ($input as $key => $entry) {
            $workspace = $grantable->get((int) $key);
            if (! $workspace) {
                throw ValidationException::withMessages(['workspace_access' => 'مساحة العمل المطلوبة غير متاحة لمنح الوصول إليها.']);
            }

            $plan = $this->plan($workspace, $target, is_array($entry) ? $entry : [], $email);
            if ($plan) {
                $plans[] = $plan;
            }
        }

        return $plans;
    }

    /**
     * ينفّذ خطة prepare() داخل معاملة (central ثم التشغيلية). يُستدعى بعد حفظ بيانات الموظف.
     *
     * @param  list<array<string, mixed>>  $plans
     * @return list<string> أسماء المساحات التي تغيّر وصولها
     */
    public function commit(array $plans, Employee $source, string $email): array
    {
        if (! $plans) {
            return [];
        }

        $target = Account::findOrFail($source->account_id);

        DB::connection('central')->transaction(function () use ($plans, $source, $target, $email) {
            DB::transaction(function () use ($plans, $source, $target, $email) {
                foreach ($plans as $plan) {
                    $this->execute($plan, $source, $target, $email);
                }
            });
        });

        return array_map(fn ($p) => $p['workspace']->name, $plans);
    }

    /**
     * prepare + commit دفعة واحدة (للأوامر/الاختبارات).
     *
     * @return list<string>
     */
    public function apply(Employee $source, Account $actor, ?int $currentWorkspaceId, array $input): array
    {
        $email = (string) $source->email;

        return $this->commit($this->prepare($source, $actor, $currentWorkspaceId, $input, $email), $source, $email);
    }

    /** @return array<string, mixed>|null null = لا تغيير مطلوب */
    private function plan(Workspace $workspace, Account $target, array $entry, string $email): ?array
    {
        $enabled = filter_var($entry['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $active = filter_var($entry['active'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $roleInput = (string) ($entry['role'] ?? '');
        $field = 'workspace_access.'.$workspace->id.'.role';

        $link = DB::connection('central')->table('account_workspace')
            ->where('account_id', $target->id)->where('workspace_id', $workspace->id)->first();

        if ($link && $link->is_owner) {
            throw ValidationException::withMessages([
                $field => "الحساب مالك لمساحة «{$workspace->name}»؛ لا يُدار وصوله من هنا.",
            ]);
        }

        $row = Employee::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)->where('account_id', $target->id)->first();

        if (! $enabled) {
            if (! $link && (! $row || ! $row->is_active)) {
                return null;
            }
            $this->guardLastAdmin($workspace, $row, $field, willBeAdmin: false, willBeActive: false);

            return ['workspace' => $workspace, 'link' => $link, 'row' => $row, 'enabled' => false];
        }

        // «بدون دور» = للرواتب فقط: صف نشط بلا دور ولا صلاحيات ولا ربط بالمساحة، فيظهر بقائمة موظفيها
        // وبمسيّر رواتبها لكنه لا يدخلها. النشاط مفروض (إيقافه = إلغاء الإضافة من المفتاح).
        $payrollOnly = $roleInput === self::NO_ROLE;
        $isAdmin = $roleInput === self::ADMIN_ROLE;
        $roleId = null;

        if ($payrollOnly) {
            $active = true;
        } elseif (! $isAdmin) {
            $role = ctype_digit($roleInput)
                ? Role::withoutGlobalScopes()->where('workspace_id', $workspace->id)->find((int) $roleInput)
                : null;

            if (! $role) {
                throw ValidationException::withMessages([
                    $field => "اختر دورًا من أدوار مساحة «{$workspace->name}» أو «مدير كامل» أو «بدون دور (للرواتب فقط)».",
                ]);
            }
            $roleId = $role->id;
        }

        $payroll = $this->payrollAttributes($entry, $workspace);

        $unchanged = $payrollOnly
            ? (! $link && $row && $row->is_active && ! $row->is_admin && $row->role_id === null)
            : ($link && $row && (bool) $row->is_active === $active && (bool) $row->is_admin === $isAdmin && (int) $row->role_id === (int) $roleId);

        if ($unchanged && ! $this->payrollDiffers($row, $payroll)) {
            return null;
        }

        $this->guardLastAdmin($workspace, $row, $field, willBeAdmin: $isAdmin, willBeActive: $active);

        $conflict = Employee::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)
            ->where('email', $email)
            ->when($row, fn ($q) => $q->where('id', '!=', $row->id))
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                $field => "بريد هذا الموظف مستخدم لموظف آخر داخل مساحة «{$workspace->name}».",
            ]);
        }

        return [
            'workspace' => $workspace, 'link' => $link, 'row' => $row, 'enabled' => true,
            'is_admin' => $isAdmin, 'role_id' => $roleId, 'active' => $active, 'payroll' => $payroll,
            'payroll_only' => $payrollOnly,
        ];
    }

    /** لا يُسمح بإزالة/تخفيض/تعطيل آخر مدير نشط في المساحة الهدف. */
    private function guardLastAdmin(Workspace $workspace, ?Employee $row, string $field, bool $willBeAdmin, bool $willBeActive): void
    {
        if (! $row || ! $row->is_admin || ! $row->is_active) {
            return;
        }

        if ($willBeAdmin && $willBeActive) {
            return;
        }

        $others = Employee::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)
            ->where('id', '!=', $row->id)
            ->where('is_admin', true)->where('is_active', true)
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages([
                $field => "هذا الموظف آخر مدير نشط في «{$workspace->name}»؛ عيّن مديرًا آخر أولًا.",
            ]);
        }
    }

    private function execute(array $plan, Employee $source, Account $target, string $email): void
    {
        /** @var Workspace $workspace */
        $workspace = $plan['workspace'];
        $row = $plan['row'];

        if (! $plan['enabled']) {
            // لا حذف: فصل الربط + تعطيل الصف فقط (الدور والتاريخ يبقيان).
            DB::connection('central')->table('account_workspace')
                ->where('account_id', $target->id)->where('workspace_id', $workspace->id)->delete();

            if ($row && $row->is_active) {
                $row->forceFill(['is_active' => false])->save();
            }

            return;
        }

        if ($plan['payroll_only'] ?? false) {
            // للرواتب فقط: لا دخول للمساحة، فلا ربط؛ وأي ربط سابق (كان له دور) يُفصل.
            if ($plan['link']) {
                DB::connection('central')->table('account_workspace')
                    ->where('account_id', $target->id)->where('workspace_id', $workspace->id)->delete();
            }
        } elseif (! $plan['link']) {
            // ربط جديد فقط بـis_owner=false — ولا نلمس ربطًا موجودًا (syncWithoutDetaching كان سيعيد كتابة is_owner).
            $workspace->accounts()->attach($target->id, ['is_owner' => false]);
        }

        // الراتب بمدخلات الخطة فقط (غيابها = لا تغيير بالصف الموجود، وافتراضي صفر بالصف الجديد).
        $attrs = [
            'name' => $source->name,
            'email' => $email,
            'is_active' => $plan['active'],
            'is_admin' => $plan['is_admin'],
            'role_id' => $plan['role_id'],
        ] + ($plan['payroll'] ?? []);

        if ($row) {
            $row->forceFill($attrs)->save();

            return;
        }

        // رمز الموظف فريد على كل المساحات: ينسخ فقط لو حرًّا (عمليًا يبقى فارغًا لأن صف المصدر يستخدمه،
        // والدخول بالرمز يحل نفس الحساب أصلًا). العمولة تبقى افتراضية وتُضبط من داخل المساحة.
        $code = filled($source->employee_code)
            && ! Employee::withoutGlobalScopes()->where('employee_code', $source->employee_code)->exists()
            ? $source->employee_code : null;

        $new = new Employee();
        $new->forceFill($attrs + [
            'workspace_id' => $workspace->id,
            'account_id' => $target->id,
            'employee_code' => $code,
            'password' => $source->password, // نفس الهاش (bcrypt)؛ cast hashed لا يعيد تشفير قيمة مُشفَّرة أصلًا
        ])->save();
    }

    /**
     * عند إنشاء موظف ببريد حساب موجود: المساحات التي فيها صف لهذا الحساب ويقدر الفاعل منها منح الوصول
     * للمساحة الحالية (فاعل مدير هناك وهنا). تُستخدم فقط لتحسين رسالة الرفض — لا ربط تلقائي.
     *
     * @return list<string> أسماء المساحات
     */
    public function workspacesWhereAccessCouldBeGrantedFrom(Account $actor, Account $existing, int $currentWorkspaceId): array
    {
        $holding = Employee::withoutGlobalScopes()
            ->where('account_id', $existing->id)
            ->where('workspace_id', '!=', $currentWorkspaceId)
            ->pluck('workspace_id')->all();

        if (! $holding) {
            return [];
        }

        // الفاعل لازم يكون مديرًا (أو مالكًا) في المساحة الحالية كهدف، ومديرًا في مساحة الشخص كمصدر.
        $currentOk = Employee::withoutGlobalScopes()
            ->where('account_id', $actor->id)->where('workspace_id', $currentWorkspaceId)
            ->where('is_admin', true)->where('is_active', true)->exists();

        if (! $currentOk) {
            return [];
        }

        $names = [];
        foreach (Workspace::whereIn('id', $holding)->where('is_active', true)->whereNull('archived_at')->where('type', 'sub')->get() as $w) {
            $adminThere = Employee::withoutGlobalScopes()
                ->where('account_id', $actor->id)->where('workspace_id', $w->id)
                ->where('is_admin', true)->where('is_active', true)->exists();
            $linked = $actor->workspaces()->where('workspaces.id', $w->id)->exists();

            if ($adminThere && $linked) {
                $names[] = $w->name;
            }
        }

        return $names;
    }

    /**
     * أسماء المساحات (غير الحالية، النشطة) التي يصلها الحساب وللفاعل وصول لها أيضًا — عرض فقط.
     *
     * @param  list<int>  $accountIds
     * @return array<int, list<string>> account_id => names
     */
    public function accessibleWorkspaceNames(Account $actor, array $accountIds, ?int $currentWorkspaceId): array
    {
        if (! $accountIds) {
            return [];
        }

        $visible = $actor->workspaces()
            ->where('workspaces.is_active', true)
            ->when($currentWorkspaceId, fn ($q) => $q->where('workspaces.id', '!=', $currentWorkspaceId))
            ->pluck('workspaces.name', 'workspaces.id');

        if ($visible->isEmpty()) {
            return [];
        }

        $out = [];
        $links = DB::connection('central')->table('account_workspace')
            ->whereIn('account_id', $accountIds)->whereIn('workspace_id', $visible->keys())->get();

        $linked = [];
        foreach ($links as $link) {
            $out[$link->account_id][] = $visible[$link->workspace_id];
            $linked[$link->account_id][$link->workspace_id] = true;
        }

        // من هو في مساحة «للرواتب فقط» (صف نشط بلا دور ولا ربط) يظهر بلاحقة تميّزه عمّن يدخلها.
        $payrollRows = Employee::withoutGlobalScopes()
            ->whereIn('account_id', $accountIds)->whereIn('workspace_id', $visible->keys())
            ->where('is_active', true)->where('is_admin', false)->whereNull('role_id')
            ->get(['account_id', 'workspace_id']);

        foreach ($payrollRows as $row) {
            if (! isset($linked[$row->account_id][$row->workspace_id])) {
                $out[$row->account_id][] = $visible[$row->workspace_id].self::PAYROLL_CHIP_SUFFIX;
            }
        }

        return $out;
    }
}
