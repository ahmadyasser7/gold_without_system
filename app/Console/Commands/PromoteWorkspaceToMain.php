<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Services\WorkspaceChartCloneService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * يحوّل مساحة عمل فرعية موجودة (لازم تكون فارغة من بيانات تشغيلية) إلى المساحة الرئيسية
 * الوحيدة بالنظام — بديل لإنشاء مساحة رئيسية فاضية عبر app:bootstrap-main-workspace.
 * النظام يبقى دائمًا بمساحة رئيسية واحدة فقط: لو فيه رئيسية سابقة، تُنقل كل حسابات الوصول
 * المرتبطة بها للمساحة الجديدة، ثم تُؤرشف (بنفس آلية WorkspaceController::destroy) لأنها
 * مضمونة الفراغ بحكم كونها رئيسية أصلًا. راجع decisions.md.
 */
class PromoteWorkspaceToMain extends Command
{
    protected $signature = 'app:promote-workspace-to-main {workspace : اسم مساحة العمل أو رقمها (id)}';

    protected $description = 'يحوّل مساحة عمل فرعية فارغة إلى المساحة الرئيسية الوحيدة بالنظام';

    public function handle(WorkspaceChartCloneService $cloner): int
    {
        $identifier = (string) $this->argument('workspace');

        $target = is_numeric($identifier)
            ? Workspace::find((int) $identifier)
            : Workspace::where('name', $identifier)->first();

        if (! $target) {
            $this->error("ما لقيت مساحة عمل بالاسم أو الرقم: {$identifier}");

            return self::FAILURE;
        }

        if ($target->isMain()) {
            $this->error("\"{$target->name}\" مساحة رئيسية أصلًا.");

            return self::FAILURE;
        }

        try {
            $cloner->ensureTargetCanBeReplaced((int) $target->id);
        } catch (ValidationException $e) {
            $this->error("\"{$target->name}\" فيها بيانات تشغيلية — ما تقدر تصير رئيسية. أنشئ مساحة فارغة جديدة بدلها.");
            $this->line(collect($e->errors())->flatten()->first());

            return self::FAILURE;
        }

        $previousMain = Workspace::where('type', 'main')->where('is_active', true)->where('id', '!=', $target->id)->first();

        DB::connection('central')->transaction(function () use ($target, $previousMain) {
            if ($previousMain) {
                foreach ($previousMain->accounts as $account) {
                    $target->accounts()->syncWithoutDetaching([
                        $account->id => ['is_owner' => (bool) $account->pivot->is_owner],
                    ]);
                }

                $previousMain->accounts()->detach();
                $previousMain->update([
                    // النوع يرجع 'sub' عمدًا — لولا كذا، أي كود يستعلم لاحقًا Workspace::where('type','main')
                    // بدون فلترة is_active (زي app:bootstrap-main-workspace) يلقى هذا الصف الأرشيفي بالغلط.
                    'type' => 'sub',
                    'is_active' => false,
                    'archived_at' => now(),
                    'purge_after' => now()->addDays(90),
                ]);
            }

            $target->update(['type' => 'main']);
        });

        $this->info("تم تحويل \"{$target->name}\" إلى المساحة الرئيسية.");

        if ($previousMain) {
            $this->line("نُقلت صلاحيات الوصول من \"{$previousMain->name}\" وأُرشفت (كانت فارغة أصلًا، تُحذف نهائيًا تلقائيًا بعد 90 يومًا).");
        }

        return self::SUCCESS;
    }
}
