<?php

namespace App\Services;

use App\Models\AccountingJournalEntryLine;
use App\Models\JewelryItem;
use App\Models\Warehouse;
use Illuminate\Support\Collection;

/**
 * قراءة فقط: قيمة المخزون (مجموع تكلفة القطع المتوفرة) ورصيد دفاتر حساب المخزون لكل مستودع.
 * لا يكتب ولا يغيّر أي منطق مالي قائم.
 */
class WarehouseValuationService
{
    /**
     * @param  Collection<int, Warehouse>  $warehouses
     * @return array<int, array{stock_value: float, ledger_balance: ?float}>  مفهرسة بمعرّف المستودع
     */
    public function forWarehouses(Collection $warehouses): array
    {
        $values = JewelryItem::query()
            ->where('status', 'in_stock')
            ->whereIn('warehouse_id', $warehouses->pluck('id'))
            ->selectRaw('warehouse_id, COALESCE(SUM(cost), 0) as total')
            ->groupBy('warehouse_id')
            ->pluck('total', 'warehouse_id');

        $accountIds = $warehouses->pluck('inventory_account_id')->filter()->unique()->values();
        $ledger = $accountIds->isEmpty() ? collect() : AccountingJournalEntryLine::query()
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->whereIn('accounting_journal_entry_lines.accounting_account_id', $accountIds)
            ->where('e.status', 'posted')
            ->selectRaw('accounting_journal_entry_lines.accounting_account_id as aid, COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as bal')
            ->groupBy('accounting_journal_entry_lines.accounting_account_id')
            ->pluck('bal', 'aid');

        $out = [];
        foreach ($warehouses as $w) {
            $out[$w->id] = [
                'stock_value' => (float) ($values[$w->id] ?? 0),
                'ledger_balance' => $w->inventory_account_id ? (float) ($ledger[$w->inventory_account_id] ?? 0) : null,
            ];
        }

        return $out;
    }
}
