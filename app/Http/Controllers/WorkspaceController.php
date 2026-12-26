<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Workspace;
use App\Services\WorkspaceChartCloneService;
use App\Support\CurrentWorkspace;
use App\Support\NoStockWorkspace;
use Database\Seeders\AccountingAccountSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkspaceController extends Controller
{
    private const ACTIVE_BRANCH_LIMIT_MESSAGE = 'لقد تجاوزت الحد المسموح تواصل مع فريق التطوير';

    public function choose(Request $request)
    {
        $account = Auth::user();
        $workspaces = $account->usableWorkspaces()->sortBy('name')->values();
        // حد المساحتين لكل حساب يخص المساحات الفرعية فقط — المساحة الرئيسية (مشتركة، ممنوحة
        // يدويًا) لا تُحتسب منه.
        $subWorkspaces = $workspaces->where('type', 'sub')->values();

        return view('workspaces.choose', compact('workspaces', 'subWorkspaces'));
    }

    public function switch(Request $request)
    {
        $validated = $request->validate(['workspace_id' => ['required', 'integer']]);

        $account = Auth::user();
        $allowed = $account->usableWorkspaces()->contains('id', (int) $validated['workspace_id']);

        abort_unless($allowed, 403);

        $request->session()->put('current_workspace_id', $validated['workspace_id']);

        return redirect()->route('dashboard');
    }

    public function store(Request $request, WorkspaceChartCloneService $cloner)
    {
        abort_unless(can_create_workspaces(), 403, 'إنشاء مساحة عمل جديدة حصري لمدير النظام.');

        $account = Auth::user();
        // العد يستثني المساحة الرئيسية عمدًا — هي مشتركة لكل النظام ولا تُحسب مساحة فرعية.
        $activeWorkspaceCount = $account->workspaces()->where('workspaces.is_active', true)->where('workspaces.type', 'sub')->count();
        $this->ensureActiveBranchLimitAllowsCreate($activeWorkspaceCount);
        $requiresChartChoice = $activeWorkspaceCount > 0;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sub_kind' => ['nullable', 'in:pieces,weight,weight_no_stock'],
            'chart_setup' => [$requiresChartChoice ? 'required' : 'nullable', 'in:default,clone'],
            'source_workspace_id' => ['nullable', 'required_if:chart_setup,clone', 'integer'],
        ]);

        $sourceWorkspace = null;

        if (($validated['chart_setup'] ?? null) === 'clone') {
            $sourceWorkspace = $account->workspaces()
                ->where('workspaces.id', $validated['source_workspace_id'])
                ->where('workspaces.is_active', true)
                ->first();

            if (! $sourceWorkspace) {
                throw ValidationException::withMessages([
                    'source_workspace_id' => 'اختر مساحة عمل متاحة لحسابك لاستنساخ شجرة الحسابات منها.',
                ]);
            }
        }

        $workspace = DB::connection('central')->transaction(function () use ($account, $validated, $sourceWorkspace, $cloner) {
            DB::connection('central')->table('accounts')->where('id', $account->id)->lockForUpdate()->first();

            return DB::transaction(function () use ($account, $validated, $sourceWorkspace, $cloner) {
                $this->ensureActiveBranchLimitAllowsCreate();

                $workspace = Workspace::create([
                    'name' => $validated['name'],
                    'slug' => Workspace::uniqueSlug($validated['name']),
                    'type' => 'sub',
                    'sub_kind' => $validated['sub_kind'] ?? 'pieces',
                    'is_active' => true,
                ]);

                // الجداول التشغيلية مشتركة، ويضمن السياق تعبئة workspace_id الجديد
                // تلقائيًا للموظف وشجرة الحسابات الافتراضية.
                CurrentWorkspace::set($workspace);

                Employee::create([
                    'account_id' => $account->id,
                    'name' => $account->name,
                    'email' => $account->email,
                    'password' => $account->password,
                    'is_active' => true,
                    'is_admin' => true,
                ]);

                $workspace->accounts()->attach($account->id, ['is_owner' => true]);

                if ($sourceWorkspace) {
                    $cloner->clone($sourceWorkspace, $workspace);
                } else {
                    app(AccountingAccountSeeder::class)->run();
                }

                if ($workspace->isNoStockKind()) {
                    NoStockWorkspace::ensureWarehouse();
                    \App\Services\NoStockPrintTemplateService::ensureFor((int) $workspace->id);
                }

                return $workspace;
            });
        });

        $request->session()->put('current_workspace_id', $workspace->id);

        $message = 'تم إنشاء مساحة العمل "'.$workspace->name.'" بنجاح.';
        if ($sourceWorkspace) {
            $message = 'تم إنشاء مساحة العمل "'.$workspace->name.'" واستنساخ شجرة الحسابات من "'.$sourceWorkspace->name.'" بنجاح.';
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    public function update(Request $request, Workspace $workspace)
    {
        abort_if($workspace->isMain(), 403, 'لا يمكن تعديل المساحة الرئيسية من هنا.');

        $isOwner = Auth::user()->workspaces()
            ->where('workspaces.id', $workspace->id)
            ->wherePivot('is_owner', true)
            ->exists();

        abort_unless($isOwner && $workspace->is_active, 403);

        // حقل وحقيبة أخطاء مستقلان عن نموذج الإنشاء بنفس الصفحة — حتى لا تتسرّب
        // old('name') وأخطاؤها لحقل «إنشاء مساحة عمل جديدة».
        $validated = $request->validateWithBag('rename', [
            'workspace_name' => ['required', 'string', 'max:150'],
        ], [], ['workspace_name' => 'اسم مساحة العمل']);

        $workspace->update(['name' => $validated['workspace_name']]);

        return back()->with('status', 'تم تعديل اسم مساحة العمل بنجاح.');
    }

    public function destroy(Request $request, Workspace $workspace)
    {
        abort_if($workspace->isMain(), 403, 'لا يمكن حذف المساحة الرئيسية.');

        $isOwner = Auth::user()->workspaces()
            ->where('workspaces.id', $workspace->id)
            ->wherePivot('is_owner', true)
            ->exists();

        abort_unless($isOwner, 403);

        $validated = $request->validate([
            'confirmation' => ['required', 'string', 'max:150'],
        ]);

        if (! hash_equals($workspace->name, $validated['confirmation'])) {
            throw ValidationException::withMessages([
                'confirmation' => 'اكتب اسم مساحة العمل مطابقًا تمامًا لتأكيد الأرشفة.',
            ]);
        }

        DB::connection('central')->transaction(function () use ($workspace) {
            $lockedWorkspace = Workspace::query()->lockForUpdate()->findOrFail($workspace->id);

            if ($lockedWorkspace->archived_at) {
                return;
            }

            $lockedWorkspace->update([
                'is_active' => false,
                'archived_at' => now(),
                'purge_after' => now()->addDays(90),
            ]);
        });

        if ((int) $request->session()->get('current_workspace_id') === $workspace->id) {
            $request->session()->forget('current_workspace_id');
        }

        return redirect()->route('workspaces.choose')
            ->with('status', 'تمت أرشفة مساحة العمل وإخفاؤها. ستُحذف بياناتها نهائيًا بعد 90 يومًا.');
    }

    public function cloneChart(Request $request, Workspace $workspace, WorkspaceChartCloneService $cloner)
    {
        abort_if($workspace->isMain(), 403, 'لا تملك المساحة الرئيسية شجرة حسابات لاستنساخها.');

        $account = Auth::user();
        $canAccessSource = $account->workspaces()
            ->where('workspaces.id', $workspace->id)
            ->where('workspaces.is_active', true)
            ->exists();

        abort_unless($canAccessSource, 403);

        $validated = $request->validate([
            'target_workspace_id' => ['required', 'integer'],
            'confirmation' => ['required', 'string', 'max:150'],
        ]);

        $target = $account->workspaces()
            ->where('workspaces.id', $validated['target_workspace_id'])
            ->where('workspaces.is_active', true)
            ->where('workspaces.type', 'sub')
            ->wherePivot('is_owner', true)
            ->firstOrFail();

        if (! hash_equals($target->name, $validated['confirmation'])) {
            throw ValidationException::withMessages([
                'confirmation' => 'اكتب اسم مساحة الهدف مطابقًا تمامًا لتأكيد استبدال شجرتها.',
            ]);
        }

        $count = $cloner->clone($workspace, $target);

        return redirect()->route('workspaces.choose')
            ->with('status', "تم استنساخ {$count} حسابًا من \"{$workspace->name}\" إلى \"{$target->name}\" بنجاح.");
    }

    private function ensureActiveBranchLimitAllowsCreate(?int $activeBranchCount = null): void
    {
        $activeBranchCount ??= Auth::user()
            ->workspaces()
            ->where('workspaces.is_active', true)
            ->where('workspaces.type', 'sub')
            ->count();

        if ($activeBranchCount >= (int) config('workspaces.max_active_branches', 5)) {
            throw ValidationException::withMessages([
                'workspace' => self::ACTIVE_BRANCH_LIMIT_MESSAGE,
            ]);
        }
    }
}
