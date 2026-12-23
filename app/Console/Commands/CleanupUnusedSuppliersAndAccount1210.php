<?php

namespace App\Console\Commands;

use App\Models\AccountingAccount;
use App\Models\Supplier;
use App\Services\PartyPermanentDeletionService;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class CleanupUnusedSuppliersAndAccount1210 extends Command
{
    protected $signature = 'maintenance:cleanup-unused-suppliers
        {--workspace= : تنفيذ العملية على مساحة عمل محددة فقط}
        {--execute : تنفيذ الحذف فعليًا؛ بدون هذا الخيار يعرض محاكاة فقط}';

    protected $description = 'يحذف الموردين غير المستخدمين مع حساباتهم، ويحذف فرع الحساب 1210 إذا كان غير مرتبط';

    public function handle(PartyPermanentDeletionService $deletion): int
    {
        $execute = (bool) $this->option('execute');
        $workspaceId = $this->option('workspace');

        if (! $execute) {
            $this->warn('محاكاة فقط — لم يتم حذف أي بيانات. أضف --execute للتنفيذ الفعلي.');
        }

        $supplierQuery = Supplier::withTrashed()->withoutGlobalScopes()->orderBy('workspace_id')->orderBy('id');
        $accountQuery = AccountingAccount::withoutGlobalScopes()->where('code', '1210')->orderBy('workspace_id');

        if ($workspaceId !== null) {
            $supplierQuery->where('workspace_id', $workspaceId);
            $accountQuery->where('workspace_id', $workspaceId);
        }

        $suppliers = $supplierQuery->get();
        $roots = $accountQuery->get();
        $workspaceIds = $suppliers->pluck('workspace_id')
            ->merge($roots->pluck('workspace_id'))
            ->filter()
            ->unique();

        if ($execute && $workspaceId === null && $workspaceIds->count() > 1) {
            $this->error('توجد أكثر من مساحة عمل. حدّد المقصودة صراحة باستخدام --workspace=ID ثم أعد التنفيذ.');

            return self::FAILURE;
        }

        [$deletable, $blocked] = $suppliers->partition(fn (Supplier $supplier) => $deletion->canDelete($supplier));

        $this->line('الموردون الموجودون: '.$suppliers->count());
        $this->line('الموردون القابلون للحذف: '.$deletable->count());
        $this->line('الموردون المرتبطون بحركات وسيبقون: '.$blocked->count());

        if ($execute) {
            foreach ($deletable as $supplier) {
                $deletion->delete($supplier);
            }
        }

        $removedBranches = 0;
        $blockedBranches = 0;

        foreach ($roots as $root) {
            $nodes = $this->branchNodes($root);
            $this->line("فرع 1210 بمساحة العمل {$root->workspace_id}: {$nodes->count()} حساب");

            if (! $execute) {
                continue;
            }

            try {
                DB::transaction(function () use ($nodes) {
                    foreach ($nodes->reverse() as $account) {
                        $account->delete();
                    }
                });
                $removedBranches++;
            } catch (QueryException $exception) {
                report($exception);
                $blockedBranches++;
                $this->error("تعذر حذف فرع 1210 بمساحة العمل {$root->workspace_id}: ما زال مرتبطًا بالنظام.");
            } catch (Throwable $exception) {
                report($exception);
                $blockedBranches++;
                $this->error("تعذر حذف فرع 1210 بمساحة العمل {$root->workspace_id}: {$exception->getMessage()}");
            }
        }

        if ($execute) {
            $this->info('تم حذف '.$deletable->count().' مورد وحساباتهم. فروع 1210 المحذوفة: '.$removedBranches.'.');
        }

        if (! $execute) {
            return self::SUCCESS;
        }

        return ($blocked->isNotEmpty() || $blockedBranches > 0) ? self::FAILURE : self::SUCCESS;
    }

    /** @return Collection<int, AccountingAccount> */
    private function branchNodes(AccountingAccount $root): Collection
    {
        $nodes = collect([$root]);
        $parentIds = collect([$root->id]);

        while ($parentIds->isNotEmpty()) {
            $children = AccountingAccount::withoutGlobalScopes()->whereIn('parent_id', $parentIds)->get();
            $nodes->push(...$children);
            $parentIds = $children->pluck('id');
        }

        return $nodes;
    }
}
