<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use App\Support\NoStockWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Warehouse extends Model
{
    use BelongsToWorkspace;

    public const TYPES = ['inventory', 'offer'];

    protected $fillable = [
        'name', 'code', 'type',
        'inventory_account_id', 'revenue_account_id', 'cost_of_sales_account_id', 'deposit_account_id',
        'manufacturing_revenue_account_id',
        'default_cash_account_id', 'default_transfer_account_id', 'default_card_account_id',
        'offer_holding_account_id', 'offer_cost_account_id', 'offer_revenue_account_id',
        'offer_liability_customer_account_id', 'offer_liability_supplier_account_id',
    ];

    private const LINKED_ACCOUNT_EXPECTATIONS = [
        'inventory_account_id' => ['type' => 'asset', 'normal_balance' => 'debit'],
        'revenue_account_id' => ['type' => 'revenue', 'normal_balance' => 'credit'],
        'cost_of_sales_account_id' => ['type' => 'cost_of_sales', 'normal_balance' => 'debit'],
        'deposit_account_id' => ['type' => 'liability', 'normal_balance' => 'credit'],
        'manufacturing_revenue_account_id' => ['type' => 'revenue', 'normal_balance' => 'credit'],
        'offer_holding_account_id' => ['type' => 'asset', 'normal_balance' => 'debit'],
        'offer_cost_account_id' => ['type' => 'cost_of_sales', 'normal_balance' => 'debit'],
        'offer_revenue_account_id' => ['type' => 'revenue', 'normal_balance' => 'credit'],
        'offer_liability_customer_account_id' => ['type' => 'liability', 'normal_balance' => 'credit'],
        'offer_liability_supplier_account_id' => ['type' => 'liability', 'normal_balance' => 'credit'],
    ];

    /** المستودع الثابت لمساحة «وزن بدون مخزون»: لا يُحذف ولا يتغير اسمه أو رمزه أو نوعه. */
    public function isFixedSalesWarehouse(): bool
    {
        return current_workspace_is_no_stock() && $this->getOriginal('code') === NoStockWorkspace::WAREHOUSE_CODE;
    }

    protected static function booted(): void
    {
        static::updating(function (Warehouse $warehouse) {
            if ($warehouse->isFixedSalesWarehouse() && $warehouse->isDirty(['name', 'code', 'type'])) {
                throw ValidationException::withMessages(['name' => 'هذا المستودع ثابت: لا يتغير اسمه أو رمزه أو نوعه.']);
            }
        });

        static::deleting(function (Warehouse $warehouse) {
            if ($warehouse->isFixedSalesWarehouse()) {
                throw ValidationException::withMessages(['name' => 'هذا المستودع ثابت ولا يمكن حذفه.']);
            }
        });

        static::saving(function (Warehouse $warehouse) {
            foreach (self::LINKED_ACCOUNT_EXPECTATIONS as $field => $expected) {
                if ($warehouse->{$field}) {
                    $warehouse->validateLinkedAccount($field, $expected['type'], $expected['normal_balance']);
                }
            }
        });
    }

    private function validateLinkedAccount(string $field, string $expectedType, string $expectedNormalBalance): void
    {
        $account = AccountingAccount::find($this->{$field});

        if (! $account || ! $account->canAcceptPostings()) {
            throw ValidationException::withMessages([$field => 'الحساب المختار غير صالح للترحيل عليه.']);
        }

        if ($account->account_type !== $expectedType || $account->normal_balance !== $expectedNormalBalance) {
            throw ValidationException::withMessages([$field => 'الحساب المختار لا يطابق نوع/طبيعة الحقل المطلوب.']);
        }
    }

    public function items(): HasMany
    {
        return $this->hasMany(JewelryItem::class);
    }

    public function inventoryAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'inventory_account_id');
    }

    public function revenueAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'revenue_account_id');
    }

    public function costOfSalesAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'cost_of_sales_account_id');
    }

    public function depositAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'deposit_account_id');
    }

    public function manufacturingRevenueAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'manufacturing_revenue_account_id');
    }

    public function defaultCashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'default_cash_account_id');
    }

    public function defaultTransferAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'default_transfer_account_id');
    }

    public function defaultCardAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'default_card_account_id');
    }

    public function offerHoldingAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'offer_holding_account_id');
    }

    public function offerCostAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'offer_cost_account_id');
    }

    public function offerRevenueAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'offer_revenue_account_id');
    }

    public function offerLiabilityCustomerAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'offer_liability_customer_account_id');
    }

    public function offerLiabilitySupplierAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'offer_liability_supplier_account_id');
    }
}
