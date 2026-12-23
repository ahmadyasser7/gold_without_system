<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Supplier;

/**
 * يحدّد الحساب المقابل لسندات القبض والصرف تلقائيًا من العميل/المورد المختار
 * (حساب الذمة الخاص به من شجرة الحسابات) بدل أن يختاره المستخدم يدويًا.
 *
 * قبض: عميل ← حساب ذمة العميل، مورد ← حساب المورد.
 * صرف: مورد ← حساب المورد، عميل ← حساب دائني العميل (مستحقاته).
 * الموظف وغيره يبقى الحساب المقابل لهم يدويًا.
 */
class VoucherCounterAccountResolver
{
    public function __construct(private readonly PartyAccountProvisioningService $accounts)
    {
    }

    public function forReceipt(?string $payerType, ?int $customerId, ?int $supplierId): ?int
    {
        return match ($payerType) {
            'customer' => $this->customer($customerId, payable: false),
            'supplier' => $this->supplier($supplierId),
            default => null,
        };
    }

    public function forPayment(?string $payeeType, ?int $customerId, ?int $supplierId): ?int
    {
        return match ($payeeType) {
            'supplier' => $this->supplier($supplierId),
            'customer' => $this->customer($customerId, payable: true),
            default => null,
        };
    }

    private function customer(?int $id, bool $payable): ?int
    {
        $customer = $id ? Customer::find($id) : null;

        if (! $customer) {
            return null;
        }

        return $payable
            ? $this->accounts->customerPayableAccountId($customer)
            : $this->accounts->customerAccountId($customer);
    }

    private function supplier(?int $id): ?int
    {
        $supplier = $id ? Supplier::find($id) : null;

        return $supplier ? $this->accounts->supplierAccountId($supplier) : null;
    }
}
