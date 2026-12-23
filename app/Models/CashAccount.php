<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Support\Facades\DB;

class CashAccount extends Model
{
    use BelongsToWorkspace;

    /**
     * كود المجموعة تحت 1207 "النقد ومافي حكمه" اللي تتفرّع منها صناديق المعارض — تُنشأ
     * أول مرة تلقائيًا (idempotent)، ثم يُنشأ تحتها حساب فرعي جديد بترقيم تسلسلي لكل معرض
     * (نفس نمط PartyAccountProvisioningService::accountIdFor()). لا تلمس 12070001-12070007
     * (حسابات نشطة عليها قيود فعلية) — هذي مجموعة جديدة صريحة بجانبها.
     */
    private const EXHIBITION_CASH_GROUP_CODE = '12070008';

    private const EXHIBITION_CASH_PARENT_CODE = '1207';

    protected $fillable = ['name', 'type', 'exhibition_id', 'ledger_account_id', 'opening_balance', 'is_active', 'notes'];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'ledger_account_id');
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    /**
     * يزوّد صندوق نقدية مستقل لمعرض — تزويد كسول: أول استدعاء ينشئ حساب أستاذ فرعي جديد
     * تحت مجموعة "صناديق نقدية المعارض" (تُنشأ هي نفسها أول مرة لو ما كانت موجودة) ثم صف
     * cash_accounts مرتبط به. لو المعرض عنده صندوق بالفعل يرجّعه كما هو (idempotent) —
     * يمنع تكرار الإنشاء لو استُدعيت الدالة أكثر من مرة بالغلط.
     */
    public static function forExhibition(Exhibition $exhibition, float $openingBalance = 0): self
    {
        return DB::transaction(function () use ($exhibition, $openingBalance) {
            $existing = static::withoutGlobalScopes()->where('exhibition_id', $exhibition->id)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }

            $workspaceId = $exhibition->workspace_id ? (int) $exhibition->workspace_id : null;
            $group = self::exhibitionCashLedgerGroup($workspaceId);

            $lastChild = AccountingAccount::withoutGlobalScopes()->where('parent_id', $group->id)
                ->orderByDesc('code')
                ->lockForUpdate()
                ->first();
            $nextSuffix = $lastChild ? ((int) substr($lastChild->code, strlen($group->code)) + 1) : 1;

            $ledgerAccount = new AccountingAccount([
                'parent_id' => $group->id,
                'code' => $group->code.str_pad((string) $nextSuffix, 4, '0', STR_PAD_LEFT),
                'name_ar' => 'صندوق نقدية معرض '.$exhibition->name,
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
                $ledgerAccount->workspace_id = $workspaceId;
            }
            $ledgerAccount->save();

            return static::create([
                'name' => 'صندوق معرض '.$exhibition->name,
                'type' => 'cash',
                'exhibition_id' => $exhibition->id,
                'ledger_account_id' => $ledgerAccount->id,
                'opening_balance' => round($openingBalance, 2),
                'is_active' => true,
            ]);
        });
    }

    private static function exhibitionCashLedgerGroup(?int $workspaceId): AccountingAccount
    {
        $groupQuery = AccountingAccount::withoutGlobalScopes()->where('code', self::EXHIBITION_CASH_GROUP_CODE);
        if ($workspaceId) {
            $groupQuery->where('workspace_id', $workspaceId);
        }
        $group = $groupQuery->lockForUpdate()->first();
        if ($group) {
            return $group;
        }

        $parentQuery = AccountingAccount::withoutGlobalScopes()->where('code', self::EXHIBITION_CASH_PARENT_CODE)->where('is_group', true);
        if ($workspaceId) {
            $parentQuery->where('workspace_id', $workspaceId);
        }
        $parent = $parentQuery->firstOrFail();

        $group = new AccountingAccount([
            'parent_id' => $parent->id,
            'code' => self::EXHIBITION_CASH_GROUP_CODE,
            'name_ar' => 'صناديق نقدية المعارض',
            'account_type' => $parent->account_type,
            'normal_balance' => $parent->normal_balance,
            'is_group' => true,
            'is_system' => false,
            'allow_manual_entries' => false,
            'level' => $parent->level + 1,
            'sort_order' => 80,
            'is_active' => true,
        ]);
        if ($workspaceId) {
            $group->workspace_id = $workspaceId;
        }
        $group->save();

        return $group;
    }
}
