<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EmployeeScopeService
{
    /**
     * null = غير مقيّد (مدير النظام فقط). المصفوفة الفارغة تعني لا توجد مستودعات مسموحة.
     */
    public function allowedWarehouseIds(?Employee $employee = null): ?array
    {
        $employee ??= current_employee();

        if (! $employee || $employee->is_admin) {
            return null;
        }

        $ids = $employee->allowedWarehouses()->pluck('warehouses.id')->all();

        return $ids;
    }

    public function allowedCashAccountIds(?Employee $employee = null): ?array
    {
        $employee ??= current_employee();

        if (! $employee || $employee->is_admin) {
            return null;
        }

        $ids = $employee->allowedCashAccounts()->pluck('cash_accounts.id')->all();

        return $ids;
    }

    public function warehouses(?Employee $employee = null): Collection
    {
        $ids = $this->allowedWarehouseIds($employee);

        return Warehouse::when($ids !== null, fn (Builder $q) => $q->whereIn('id', $ids))
            ->orderBy('name')
            ->get();
    }

    public function cashAccounts(?Employee $employee = null): Collection
    {
        $ids = $this->allowedCashAccountIds($employee);

        // صناديق المعارض (exhibition_id غير فارغ) مستثناة من القائمة العامة عمدًا — تظهر فقط
        // بشاشات المعرض المحدد الخاصة بها (بيع/مصروف المعرض)، لا بأي شاشة عامة (بيع، شراء،
        // سندات، تحويل بين صناديق)، لأن رصيدها أثناء نشاط المعرض تشغيلي لا محاسبي (راجع
        // ExhibitionCashBoxService) فلا يصح خلطها بصناديق الشركة الحقيقية بهذي الشاشات.
        return CashAccount::where('is_active', true)
            ->whereNull('exhibition_id')
            ->when($ids !== null, fn (Builder $q) => $q->whereIn('id', $ids))
            ->orderBy('name')
            ->get();
    }

    public function canUseWarehouse(int $warehouseId, ?Employee $employee = null): bool
    {
        $ids = $this->allowedWarehouseIds($employee);

        return $ids === null || in_array($warehouseId, $ids, true);
    }

    public function canUseCashAccount(int $cashAccountId, ?Employee $employee = null): bool
    {
        $ids = $this->allowedCashAccountIds($employee);

        return $ids === null || in_array($cashAccountId, $ids, true);
    }
}
