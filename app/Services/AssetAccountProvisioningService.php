<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\CashAccount;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetAccountProvisioningService
{
    public function parentOptions(string $kind): Collection
    {
        $types = $kind === 'expense' ? ['expense', 'other_expense'] : ['asset'];

        return AccountingAccount::with('parent.parent.parent.parent')
            ->whereIn('account_type', $types)
            ->where('is_group', true)
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->filter(function (AccountingAccount $account) use ($kind) {
                $path = $this->pathText($account);
                $hasDepreciation = $this->hasAny($path, ['اهلاك', 'إهلاك', 'استهلاك']);

                return match ($kind) {
                    'asset' => $this->hasAny($path, ['غير المتداول', 'غير متداول', 'الثابت', 'ثابتة'])
                        && ! $hasDepreciation,
                    'accumulated' => $hasDepreciation && str_contains($path, 'مجمع'),
                    'expense' => $hasDepreciation,
                    'cash' => $this->hasAny($path, ['نقد', 'صندوق', 'بنك', 'مصرف'])
                        || (str_contains($path, 'متداول')
                            && ! str_contains($path, 'غير المتداول')
                            && ! str_contains($path, 'غير متداول')),
                    default => false,
                };
            })
            ->values();
    }

    public function createAccount(string $kind, int $parentId, string $name): AccountingAccount
    {
        return DB::transaction(function () use ($kind, $parentId, $name) {
            $parent = AccountingAccount::whereKey($parentId)->lockForUpdate()->firstOrFail();
            if (! $this->parentOptions($kind)->contains('id', $parent->id)) {
                throw ValidationException::withMessages(['parent_id' => 'المجموعة المختارة لا تناسب نوع الحساب المطلوب.']);
            }

            $name = trim($name);
            if (AccountingAccount::where('parent_id', $parent->id)->where('name_ar', $name)->exists()) {
                throw ValidationException::withMessages(['name' => 'يوجد حساب بنفس الاسم تحت المجموعة المختارة.']);
            }

            return AccountingAccount::create([
                'parent_id' => $parent->id,
                'code' => $this->nextCode($parent),
                'name_ar' => $name,
                'account_type' => $parent->account_type,
                'normal_balance' => $kind === 'accumulated' ? 'credit' : 'debit',
                'is_group' => false,
                'is_system' => false,
                'allow_manual_entries' => true,
                'level' => $parent->level + 1,
                'is_active' => true,
            ]);
        });
    }

    public function createCashAccount(int $parentId, string $name, string $type): CashAccount
    {
        return DB::transaction(function () use ($parentId, $name, $type) {
            $ledger = $this->createAccount('cash', $parentId, $name);

            return CashAccount::create([
                'name' => trim($name),
                'type' => $type,
                'ledger_account_id' => $ledger->id,
                'opening_balance' => 0,
                'is_active' => true,
            ]);
        });
    }

    private function nextCode(AccountingAccount $parent): string
    {
        $codes = AccountingAccount::where('parent_id', $parent->id)->lockForUpdate()->pluck('code');
        $parentLength = strlen($parent->code);
        $suffixLength = max(2, (int) $codes->map(fn ($code) => strlen($code) - $parentLength)->max());
        $max = $codes
            ->filter(fn ($code) => str_starts_with($code, $parent->code) && ctype_digit(substr($code, $parentLength)))
            ->map(fn ($code) => (int) substr($code, $parentLength))
            ->max() ?? 0;

        return $parent->code.str_pad((string) ($max + 1), $suffixLength, '0', STR_PAD_LEFT);
    }

    private function pathText(AccountingAccount $account): string
    {
        $names = [];
        while ($account) {
            $names[] = $account->name_ar;
            $account = $account->parent;
        }

        return implode(' ', $names);
    }

    private function hasAny(string $value, array $terms): bool
    {
        return collect($terms)->contains(fn ($term) => str_contains($value, $term));
    }
}
