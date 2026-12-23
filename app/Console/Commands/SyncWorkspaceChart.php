<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SyncWorkspaceChart extends Command
{
    protected $signature = 'workspaces:sync-chart
        {source : رقم مساحة العمل المصدر}
        {target : رقم مساحة العمل الهدف}
        {--exclude=* : بادئات أكواد تُستثنى من النسخ (مثل 1212)}
        {--execute : تنفيذ الإضافة فعليًا}
        {--confirmation= : اسم مساحة الهدف مطابقًا تمامًا للتأكيد}';

    protected $description = 'إضافة الحسابات الناقصة من شجرة مساحة المصدر إلى مساحة الهدف ومواءمة ترتيبها (sort_order) دون حذف أو تعديل اسم/نوع/أب أي حساب موجود، وبدون حسابات العملاء والموردين الفردية';

    public function handle(DatabaseBackupService $backup): int
    {
        $source = Workspace::query()->find((int) $this->argument('source'));
        $target = Workspace::query()->find((int) $this->argument('target'));

        if (! $source || ! $target || $source->is($target)) {
            $this->error('تأكد من أن المصدر والهدف موجودان ومختلفان.');

            return self::FAILURE;
        }

        $excludePrefixes = collect($this->option('exclude'))
            ->flatMap(fn ($v) => explode(',', (string) $v))
            ->map('trim')->filter()->values();

        $partyIds = $this->partyAccountIds($source->id);

        $sourceAccounts = DB::table('accounting_accounts as a')
            ->leftJoin('accounting_accounts as p', 'p.id', '=', 'a.parent_id')
            ->where('a.workspace_id', $source->id)
            ->orderBy('a.level')->orderBy('a.sort_order')->orderBy('a.id')
            ->get(['a.*', 'p.code as parent_code']);

        $targetByCode = DB::table('accounting_accounts as t')
            ->leftJoin('accounting_accounts as p', 'p.id', '=', 't.parent_id')
            ->where('t.workspace_id', $target->id)
            ->get(['t.id', 't.code', 't.name_ar', 't.account_type', 't.normal_balance', 't.is_group', 't.sort_order', 'p.code as parent_code'])
            ->keyBy('code');

        $missing = $sourceAccounts->filter(fn ($a) => ! $targetByCode->has($a->code));
        $partyExcluded = $missing->filter(fn ($a) => isset($partyIds[$a->id]));
        $prefixExcluded = $missing->reject(fn ($a) => isset($partyIds[$a->id]))
            ->filter(fn ($a) => $excludePrefixes->contains(fn ($p) => str_starts_with($a->code, $p)));
        $candidates = $missing->reject(fn ($a) => isset($partyIds[$a->id]))
            ->reject(fn ($a) => $excludePrefixes->contains(fn ($p) => str_starts_with($a->code, $p)));

        [$toInsert, $blocked] = $this->resolveInsertable($candidates, $targetByCode);

        $conflicts = $sourceAccounts->filter(fn ($a) => $targetByCode->has($a->code)
            && ($targetByCode[$a->code]->account_type !== $a->account_type
                || $targetByCode[$a->code]->normal_balance !== $a->normal_balance
                || (bool) $targetByCode[$a->code]->is_group !== (bool) $a->is_group));

        $renamed = $sourceAccounts->filter(fn ($a) => $targetByCode->has($a->code)
            && trim($targetByCode[$a->code]->name_ar) !== trim($a->name_ar));

        // مواءمة الترتيب: sort_order فقط للأكواد المشتركة (تجميلي، لا تتأثر به أي قيود أو روابط).
        $reorder = $sourceAccounts->filter(fn ($a) => $targetByCode->has($a->code)
            && (int) $targetByCode[$a->code]->sort_order !== (int) $a->sort_order);

        $parentDiffs = $sourceAccounts->filter(fn ($a) => $targetByCode->has($a->code)
            && ($targetByCode[$a->code]->parent_code ?? null) !== ($a->parent_code ?? null));

        $this->info("المصدر: {$source->name} (ID: {$source->id}) — {$sourceAccounts->count()} حساب");
        $this->warn("الهدف: {$target->name} (ID: {$target->id}) — {$targetByCode->count()} حساب");
        $this->line("ناقصة في الهدف: {$missing->count()} | مستثناة (أطراف): {$partyExcluded->count()} | مستثناة (بادئة): {$prefixExcluded->count()} | ستُضاف: {$toInsert->count()} | محجوبة (الأب غير موجود): {$blocked->count()}");
        $this->newLine();

        $this->table(['الكود', 'الاسم', 'النوع', 'مجموعة', 'الأب'], $toInsert->map(fn ($a) => [
            $a->code, $a->name_ar, $a->account_type, $a->is_group ? 'نعم' : 'لا', $a->parent_code ?? '-',
        ])->all());

        if ($blocked->isNotEmpty()) {
            $this->error('حسابات محجوبة (الأب غير موجود بالهدف أو ليس حساب مجموعة):');
            $this->table(['الكود', 'الاسم', 'الأب المطلوب'], $blocked->map(fn ($a) => [$a->code, $a->name_ar, $a->parent_code])->all());
        }

        if ($conflicts->isNotEmpty()) {
            $this->warn('تنبيه — أكواد موجودة بالهدف بنوع/رصيد طبيعي/مجموعة مختلفة (لن تُعدَّل):');
            $this->table(['الكود', 'اسم المصدر', 'اسم الهدف', 'نوع المصدر/الهدف'], $conflicts->map(fn ($a) => [
                $a->code, $a->name_ar, $targetByCode[$a->code]->name_ar, $a->account_type.' / '.$targetByCode[$a->code]->account_type,
            ])->all());
        }

        if ($renamed->isNotEmpty()) {
            $this->warn("تنبيه — {$renamed->count()} كود موجود بالهدف باسم مختلف عن المصدر (لن يُعدَّل):");
            $this->table(['الكود', 'اسم المصدر', 'اسم الهدف'], $renamed->map(fn ($a) => [
                $a->code, $a->name_ar, $targetByCode[$a->code]->name_ar,
            ])->values()->all());
        }

        if ($parentDiffs->isNotEmpty()) {
            $this->warn("تنبيه — {$parentDiffs->count()} حساب موجود بالهدف تحت أب مختلف عن المصدر (لن يُنقل، قرارك):");
            $this->table(['الكود', 'الاسم', 'أب المصدر', 'أب الهدف'], $parentDiffs->map(fn ($a) => [
                $a->code, $a->name_ar, $a->parent_code ?? '-', $targetByCode[$a->code]->parent_code ?? '-',
            ])->values()->all());
        }

        $this->line("ترتيب (sort_order) سيُوائَم مع المصدر لـ {$reorder->count()} حساب مشترك.");

        if (! $this->option('execute')) {
            $this->warn('معاينة فقط — لم يُعدَّل أي شيء.');
            $this->line("للتنفيذ: --execute --confirmation=\"{$target->name}\"");

            return self::SUCCESS;
        }

        if (! hash_equals($target->name, (string) $this->option('confirmation'))) {
            $this->error('قيمة --confirmation يجب أن تطابق اسم مساحة الهدف تمامًا.');

            return self::FAILURE;
        }

        if (! $backup->isMysql()) {
            $this->error('أوقف التنفيذ: يلزم اتصال MySQL حتى تُنشأ نسخة احتياطية تلقائية.');

            return self::FAILURE;
        }

        try {
            $this->info('نسخة احتياطية: '.$backup->create('manual'));

            $added = DB::transaction(function () use ($toInsert, $reorder, $target) {
                $idsByCode = DB::table('accounting_accounts')->where('workspace_id', $target->id)->pluck('id', 'code')->all();
                $now = now();
                $count = 0;

                foreach ($reorder as $a) {
                    DB::table('accounting_accounts')
                        ->where('workspace_id', $target->id)
                        ->where('code', $a->code)
                        ->update(['sort_order' => $a->sort_order, 'updated_at' => $now]);
                }

                foreach ($toInsert as $a) {
                    $idsByCode[$a->code] = DB::table('accounting_accounts')->insertGetId([
                        'workspace_id' => $target->id,
                        'parent_id' => $a->parent_code ? $idsByCode[$a->parent_code] : null,
                        'code' => $a->code,
                        'name_ar' => $a->name_ar,
                        'name_en' => $a->name_en,
                        'account_type' => $a->account_type,
                        'normal_balance' => $a->normal_balance,
                        'is_group' => $a->is_group,
                        'is_system' => $a->is_system,
                        'allow_manual_entries' => $a->allow_manual_entries,
                        'level' => $a->level,
                        'sort_order' => $a->sort_order,
                        'is_active' => $a->is_active,
                        'notes' => $a->notes,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $count++;
                }

                return $count;
            });
        } catch (Throwable $e) {
            report($e);
            $this->error('فشلت العملية ولم تكتمل: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("تمت إضافة {$added} حسابًا ومواءمة ترتيب {$reorder->count()} حساب في \"{$target->name}\".");

        return self::SUCCESS;
    }

    /** @return array<int,int> مفتاحها رقم الحساب */
    private function partyAccountIds(int $workspaceId): array
    {
        $ids = collect();
        foreach (['customers' => ['accounting_account_id', 'payable_accounting_account_id'], 'suppliers' => ['accounting_account_id']] as $table => $columns) {
            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                $ids = $ids->merge(DB::table($table)->where('workspace_id', $workspaceId)->whereNotNull($column)->pluck($column));
            }
        }

        return $ids->unique()->flip()->all();
    }

    /**
     * يرتّب الحسابات بحيث يسبق الأبُ ابنه، ويحجب أي حساب أبوه ليس بالهدف ولا ضمن المضاف.
     *
     * @return array{0: Collection, 1: Collection}
     */
    private function resolveInsertable(Collection $candidates, Collection $targetByCode): array
    {
        $insertable = collect();
        $remaining = $candidates->values();

        do {
            $progress = false;
            foreach ($remaining as $key => $a) {
                // الأب الموجود بالهدف يجب أن يكون حساب مجموعة، وإلا صار لحساب عليه قيود أبناء.
                $parentInTarget = $a->parent_code && $targetByCode->has($a->parent_code);
                $parentOk = ! $a->parent_code
                    || ($parentInTarget && $targetByCode[$a->parent_code]->is_group)
                    || $insertable->contains('code', $a->parent_code);

                if ($parentOk) {
                    $insertable->push($a);
                    $remaining->forget($key);
                    $progress = true;
                }
            }
        } while ($progress && $remaining->isNotEmpty());

        return [$insertable, $remaining->values()];
    }
}
