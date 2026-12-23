<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;

/**
 * يدير الحسابات الطرفية المستقلة: 1203 لمديونية المبيعات على العميل، 2203 لما تستحقه الشركة
 * للعميل، و2201 للمورد. حسابا العميل ينشآن عند أول حركة فعلية تخص كل جانب، وكل حساب محفوظ
 * بحقل مستقل لمنع خلط الرصيدين.
 */
class PartyAccountProvisioningService
{
    private const CUSTOMER_GROUP_CODE = '1203';

    private const CUSTOMER_PAYABLE_GROUP_CODE = '2203';

    private const SUPPLIER_GROUP_CODE = '2201';

    public function customerAccountId(Customer $customer): int
    {
        return $this->accountIdFor($customer, self::CUSTOMER_GROUP_CODE, 'accounting_account_id');
    }

    public function customerPayableAccountId(Customer $customer): int
    {
        return $this->accountIdFor($customer, self::CUSTOMER_PAYABLE_GROUP_CODE, 'payable_accounting_account_id');
    }

    public function supplierAccountId(Supplier $supplier): int
    {
        return $this->accountIdFor($supplier, self::SUPPLIER_GROUP_CODE, 'accounting_account_id');
    }

    public function accountIdFor(Model $party, string $groupCode, string $accountField = 'accounting_account_id'): int
    {
        if ($party->{$accountField}) {
            return (int) $party->{$accountField};
        }

        $workspaceId = $party->workspace_id ? (int) $party->workspace_id : null;

        $groupQuery = AccountingAccount::query()->where('code', $groupCode);
        if ($workspaceId) {
            $groupQuery->withoutGlobalScopes()->where('workspace_id', $workspaceId);
        }

        $group = $groupQuery->firstOrFail();

        $lastChild = AccountingAccount::where('parent_id', $group->id)
            ->orderByDesc('code')
            ->lockForUpdate()
            ->first();

        $nextSuffix = $lastChild ? ((int) substr($lastChild->code, strlen($groupCode)) + 1) : 1;

        $account = new AccountingAccount([
            'parent_id' => $group->id,
            'code' => $groupCode.str_pad((string) $nextSuffix, 4, '0', STR_PAD_LEFT),
            'name_ar' => $party->name,
            'account_type' => $group->account_type,
            'normal_balance' => $group->normal_balance,
            'is_group' => false,
            'is_system' => false,
            'allow_manual_entries' => true,
            'level' => $group->level + 1,
            'sort_order' => $nextSuffix,
            'is_active' => true,
        ]);
        if ($workspaceId) {
            $account->workspace_id = $workspaceId;
        }
        $account->save();

        $party->forceFill([$accountField => $account->id])->saveQuietly();

        return $account->id;
    }
}
