<?php

namespace App\Support;

use App\Models\AccountingAccount;
use App\Models\Warehouse;
use App\Services\CustomerReservationService;
use Illuminate\Support\Collection;

/**
 * حسابات ترحيل العربون المسموح اختيارها — بحقل المستودع وبنموذج الحجز معًا.
 *
 * القائمة مقصورة على أوراق مجموعة «إيراد مقدم» (2204) القابلة للترحيل، لأن باقي شجرة
 * الالتزامات تحتوي حساب مستقل لكل عميل/مورد يُنشأ آليًا (2201/2203)، وعرضها كلها يغرق
 * الكومبوبكس بمئات الخيارات غير المتعلقة بالعربون. يُضاف للقائمة دائمًا الحساب الافتراضي
 * وأي حساب مربوط فعليًا بمستودع، حتى لا يختفي إعداد قائم لو أُنشئ خارج المجموعة.
 */
class DepositAccountOptions
{
    public const ROOT_CODE = '2204';

    public static function accounts(): Collection
    {
        $liabilities = AccountingAccount::where('account_type', 'liability')
            ->where('normal_balance', 'credit')
            ->orderBy('code')
            ->get(['id', 'parent_id', 'code', 'name_ar', 'is_group', 'is_active']);

        $root = $liabilities->firstWhere('code', self::ROOT_CODE);
        $allowedIds = $root ? self::descendantIds($liabilities, $root->id) : collect();
        $allowedIds = $allowedIds->merge(
            Warehouse::whereNotNull('deposit_account_id')->pluck('deposit_account_id')
        )->unique();

        return $liabilities
            ->filter(fn (AccountingAccount $account) => $account->is_active && ! $account->is_group)
            ->filter(fn (AccountingAccount $account) => $allowedIds->contains($account->id)
                || $account->code === CustomerReservationService::DEPOSIT_ACCOUNT_CODE)
            ->values();
    }

    public static function ids(): Collection
    {
        return self::accounts()->pluck('id');
    }

    private static function descendantIds(Collection $accounts, int $rootId): Collection
    {
        $ids = collect();
        $frontier = collect([$rootId]);

        while ($frontier->isNotEmpty()) {
            $children = $accounts->whereIn('parent_id', $frontier->all())->pluck('id');
            $children = $children->reject(fn ($id) => $ids->contains($id));
            $ids = $ids->merge($children);
            $frontier = $children;
        }

        return $ids;
    }
}
