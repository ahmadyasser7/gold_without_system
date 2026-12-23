<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartyPermanentDeletionService
{
    /**
     * @var array<string, array<int, array{0:string, 1:string}>>
     */
    private const DIRECT_REFERENCES = [
        'customer' => [
            ['opening_entry_lines', 'customer_id'],
            ['receipt_vouchers', 'customer_id'],
            ['payment_vouchers', 'customer_id'],
            ['purchase_invoices', 'customer_id'],
            ['offer_vouchers', 'customer_id'],
            ['customer_payouts', 'customer_id'],
            ['quotations', 'customer_id'],
            ['quotation_returns', 'customer_id'],
            ['price_quotes', 'customer_id'],
            ['sales_invoices', 'customer_id'],
            ['exhibition_sales', 'customer_id'],
            ['store_reservations', 'customer_id'],
            ['store_reservation_returns', 'customer_id'],
        ],
        'supplier' => [
            ['opening_entry_lines', 'supplier_id'],
            ['receipt_vouchers', 'supplier_id'],
            ['payment_vouchers', 'supplier_id'],
            ['purchase_invoices', 'supplier_id'],
            ['offer_vouchers', 'supplier_id'],
            ['customer_payouts', 'supplier_id'],
        ],
    ];

    /**
     * يحذف طرفًا وحسابه الفرعي فقط إذا كانا خاليين تمامًا من أي حركة أو ارتباط.
     *
     * @return int رقم الحساب المحذوف، أو صفر إذا لم يكن للطرف حساب
     */
    public function delete(Customer|Supplier $party): int
    {
        $type = $party instanceof Supplier ? 'supplier' : 'customer';
        $label = $type === 'supplier' ? 'المورد' : 'العميل';

        if (! $this->canDelete($party)) {
            throw ValidationException::withMessages([
                'party' => "لا يمكن حذف {$label} نهائيًا لأنه مرتبط بحركات أو مستندات محاسبية. أبقه في الأرشيف حفاظًا على السجلات.",
            ]);
        }

        $accountIds = $this->accountIds($party);

        try {
            DB::transaction(function () use ($party, $accountIds, $label) {
                $party->forceDelete();

                foreach ($accountIds as $accountId) {
                    $account = AccountingAccount::find($accountId);
                    if (! $account) {
                        continue;
                    }

                    if ($account->is_system || $account->children()->exists()) {
                        throw ValidationException::withMessages([
                            'party' => "حُذف {$label} لكن تعذر حذف حسابه لأنه حساب نظامي أو تحته حسابات فرعية.",
                        ]);
                    }

                    $account->delete();
                }
            });
        } catch (QueryException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'party' => "لا يمكن حذف {$label} نهائيًا لأن له ارتباطات مستخدمة في النظام.",
            ]);
        }

        return (int) ($accountIds->first() ?? 0);
    }

    public function canDelete(Customer|Supplier $party): bool
    {
        $type = $party instanceof Supplier ? 'supplier' : 'customer';

        return ! $this->hasActivity($party, $type);
    }

    private function hasActivity(Model $party, string $type): bool
    {
        foreach (self::DIRECT_REFERENCES[$type] as [$table, $column]) {
            if (DB::table($table)->where($column, $party->getKey())->exists()) {
                return true;
            }
        }

        if (DB::table('accounting_journal_entry_lines')
            ->where('party_type', $type)
            ->where('party_id', $party->getKey())
            ->exists()) {
            return true;
        }

        $accountIds = $this->accountIds($party);
        if ($accountIds->isEmpty()) {
            return false;
        }

        $otherCustomerUsesAccount = Customer::withTrashed()
            ->when($party instanceof Customer, fn ($query) => $query->whereKeyNot($party->getKey()))
            ->where(function ($query) use ($accountIds) {
                $query->whereIn('accounting_account_id', $accountIds)
                    ->orWhereIn('payable_accounting_account_id', $accountIds);
            })
            ->exists();
        $otherSupplierUsesAccount = Supplier::withTrashed()
            ->when($party instanceof Supplier, fn ($query) => $query->whereKeyNot($party->getKey()))
            ->whereIn('accounting_account_id', $accountIds)
            ->exists();

        return DB::table('accounting_journal_entry_lines')->whereIn('accounting_account_id', $accountIds)->exists()
            || DB::table('opening_entry_lines')->whereIn('accounting_account_id', $accountIds)->exists()
            || $otherCustomerUsesAccount
            || $otherSupplierUsesAccount;
    }

    private function accountIds(Customer|Supplier $party): \Illuminate\Support\Collection
    {
        return collect([
            $party->accounting_account_id,
            $party instanceof Customer ? $party->payable_accounting_account_id : null,
        ])->filter()->map(fn ($id) => (int) $id)->unique()->values();
    }
}
