<?php

namespace App\Services;

use App\Models\Exhibition;
use App\Models\ExhibitionReturn;
use App\Models\ExhibitionSale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ترحيل إيراد وتكلفة مبيعات/مرتجعات المعرض — منفصل تمامًا عن SalesDocumentPostingService
 * لأن مبيعات المعرض أبسط (بدون ضريبة/عربون/سندات عرض)، لكنه يعيد استخدام نفس مبدأ التوزيع:
 * تكلفة القطعة تُقيَّد على حساب المخزون الحقيقي لمستودعها الأصلي لو كانت من المخزون، أو على
 * حساب "أمانات موردي المعارض" لو كانت قطعة خارجية (ما دخلت المخزون أصلًا). راجع خطة تنفيذ
 * "توسيع وحدة المعارض" — هذا القيد يترحّل فقط عند إقفال المعرض واختيار "ترحيل"، لا عند البيع.
 */
class ExhibitionSalePostingService
{
    public function __construct(
        private AccountingPostingService $posting,
        private PartyAccountProvisioningService $accountProvisioning,
    ) {}

    public function postSale(ExhibitionSale $sale): ExhibitionSale
    {
        if ($sale->journal_entry_id) {
            return $sale;
        }
        if ($sale->status !== 'posted') {
            throw ValidationException::withMessages(['sale' => 'لا يمكن ترحيل فاتورة معرض ملغاة.']);
        }

        $sale->loadMissing('exhibition', 'customer', 'exhibitionCustomer.customer', 'cashAccount', 'lines.exhibitionProduct.jewelryItem.warehouse');

        return DB::transaction(function () use ($sale) {
            if (ExhibitionSale::whereKey($sale->id)->lockForUpdate()->whereNotNull('journal_entry_id')->exists()) {
                return $sale->fresh();
            }

            $exhibition = $sale->exhibition;
            $lines = [];

            $lines[] = $this->debitPartyLine($sale, (float) $sale->total);
            $lines[] = ['accounting_account_id' => $this->revenueAccountId($exhibition), 'credit' => round((float) $sale->total, 2)];

            array_push($lines, ...$this->costLinesByProductSource($exhibition, $sale->lines, 'credit'));

            $entry = $this->posting->createDraft(
                'فاتورة بيع معرض '.$exhibition->name.' — '.$sale->sale_no,
                $lines,
                optional($sale->created_at)->toDateString() ?? now()->toDateString(),
                'exhibition_sale',
                $sale->id,
            );
            $this->posting->post($entry);

            $sale->update(['journal_entry_id' => $entry->id, 'posted_at' => now()]);

            return $sale->fresh();
        });
    }

    public function postReturn(ExhibitionReturn $return): ExhibitionReturn
    {
        if ($return->journal_entry_id) {
            return $return;
        }

        $return->loadMissing('exhibitionSale.exhibition', 'exhibitionSale.customer', 'exhibitionSale.exhibitionCustomer.customer', 'exhibitionSale.cashAccount', 'lines.exhibitionProduct.jewelryItem.warehouse');

        return DB::transaction(function () use ($return) {
            $sale = $return->exhibitionSale;
            $exhibition = $sale->exhibition;

            // المبلغ محسوب من سعر أسطر البيع الأصلية (exhibition_sale_item_id)، لا بالسعر الحالي للقطعة.
            $return->loadMissing('lines.exhibitionSaleItem');
            $returnTotal = round((float) $return->lines->sum(fn ($line) => $line->qty * (float) $line->exhibitionSaleItem->unit_price), 2);

            $lines = [];
            $lines[] = ['accounting_account_id' => $this->revenueAccountId($exhibition), 'debit' => $returnTotal];
            $lines[] = $this->debitPartyLine($sale, $returnTotal, credit: true);

            array_push($lines, ...$this->costLinesByProductSource($exhibition, $return->lines, 'debit'));

            $entry = $this->posting->createDraft(
                'مرتجع بيع معرض '.$exhibition->name.' — '.$return->return_no,
                $lines,
                optional($return->created_at)->toDateString() ?? now()->toDateString(),
                'exhibition_return',
                $return->id,
            );
            $this->posting->post($entry);

            $return->update(['journal_entry_id' => $entry->id, 'posted_at' => now()]);

            return $return->fresh();
        });
    }

    /**
     * مدين حساب العميل المسجّل (ذمم مدينة) لو الفاتورة لعميل حقيقي، أو مدين حساب "ذمم
     * عملاء المعارض" العام لو لعميل معرض غير مربوط بعميل حقيقي، أو مدين صندوق المعرض
     * لو نقدي. عند الاستدعاء للمرتجع، نفس الحساب لكن بالاتجاه المعاكس (credit: true).
     */
    private function debitPartyLine(ExhibitionSale $sale, float $amount, bool $credit = false): array
    {
        $side = $credit ? 'credit' : 'debit';

        if ($sale->customer_id && $sale->customer) {
            return ['accounting_account_id' => $this->accountProvisioning->customerAccountId($sale->customer), $side => $amount, 'party_type' => 'customer', 'party_id' => $sale->customer_id];
        }

        if ($sale->exhibition_customer_id && $sale->exhibitionCustomer) {
            $linkedCustomer = $sale->exhibitionCustomer->customer;
            if ($linkedCustomer) {
                return ['accounting_account_id' => $this->accountProvisioning->customerAccountId($linkedCustomer), $side => $amount, 'party_type' => 'customer', 'party_id' => $linkedCustomer->id];
            }

            if (! $sale->exhibition->customer_receivable_account_id) {
                throw ValidationException::withMessages(['customer_receivable_account_id' => 'المعرض "'.$sale->exhibition->name.'" غير مربوط بحساب ذمم عملاء المعارض — اربطه من إعدادات المعرض أولاً.']);
            }

            return ['accounting_account_id' => $sale->exhibition->customer_receivable_account_id, $side => $amount];
        }

        if (! $sale->cashAccount || ! $sale->cashAccount->ledger_account_id) {
            throw ValidationException::withMessages(['cash_account_id' => 'فاتورة البيع النقدي "'.$sale->sale_no.'" غير مربوطة بصندوق له حساب بشجرة الحسابات.']);
        }

        return ['accounting_account_id' => $sale->cashAccount->ledger_account_id, $side => $amount];
    }

    private function revenueAccountId(Exhibition $exhibition): int
    {
        if (! $exhibition->revenue_account_id) {
            throw ValidationException::withMessages(['revenue_account_id' => 'المعرض "'.$exhibition->name.'" غير مربوط بحساب إيراد — اربطه من إعدادات المعرض أولاً.']);
        }

        return $exhibition->revenue_account_id;
    }

    private function costOfSalesAccountId(Exhibition $exhibition): int
    {
        if (! $exhibition->cost_of_sales_account_id) {
            throw ValidationException::withMessages(['cost_of_sales_account_id' => 'المعرض "'.$exhibition->name.'" غير مربوط بحساب تكلفة مبيعات — اربطه من إعدادات المعرض أولاً.']);
        }

        return $exhibition->cost_of_sales_account_id;
    }

    private function externalPayableAccountId(Exhibition $exhibition): int
    {
        if (! $exhibition->external_supplier_payable_account_id) {
            throw ValidationException::withMessages(['external_supplier_payable_account_id' => 'المعرض "'.$exhibition->name.'" غير مربوط بحساب أمانات موردي القطع الخارجية — اربطه من إعدادات المعرض أولاً.']);
        }

        return $exhibition->external_supplier_payable_account_id;
    }

    /**
     * مدين/دائن (حسب $inventorySide) تكلفة كل سطر — المخزون الحقيقي للمستودع الأصلي لو القطعة
     * من المخزون، أو حساب أمانات موردي المعارض لو خارجية. مقابلها دائمًا مدين/دائن تكلفة
     * المبيعات بإجمالي التكلفة (سطر واحد مجمّع، بعكس جانب المخزون المفصّل بالمصدر).
     *
     * @param  \Illuminate\Support\Collection  $lines  أسطر ExhibitionSaleItem أو ExhibitionReturnItem (كل عنصر له ->exhibitionProduct)
     */
    private function costLinesByProductSource(Exhibition $exhibition, $lines, string $inventorySide): array
    {
        $totalCost = round((float) $lines->sum(fn ($line) => $line->qty * (float) $line->exhibitionProduct->cost_price), 2);
        if ($totalCost <= 0) {
            return [];
        }

        $costOfSalesSide = $inventorySide === 'credit' ? 'debit' : 'credit';
        $out = [['accounting_account_id' => $this->costOfSalesAccountId($exhibition), $costOfSalesSide => $totalCost]];

        $groups = $lines->groupBy(fn ($line) => $line->exhibitionProduct->source_type === 'inventory' && $line->exhibitionProduct->jewelryItem
            ? 'wh_'.$line->exhibitionProduct->jewelryItem->warehouse_id
            : 'external');

        foreach ($groups as $key => $groupLines) {
            $groupCost = round((float) $groupLines->sum(fn ($line) => $line->qty * (float) $line->exhibitionProduct->cost_price), 2);
            if ($groupCost <= 0) {
                continue;
            }

            if ($key === 'external') {
                $out[] = ['accounting_account_id' => $this->externalPayableAccountId($exhibition), $inventorySide => $groupCost];

                continue;
            }

            $warehouse = $groupLines->first()->exhibitionProduct->jewelryItem->warehouse;
            if (! $warehouse || ! $warehouse->inventory_account_id) {
                throw ValidationException::withMessages(['lines' => 'المستودع الأصلي لقطعة معرض غير مربوط بحساب مخزون — اربطه من صفحة المستودعات.']);
            }
            $out[] = ['accounting_account_id' => $warehouse->inventory_account_id, $inventorySide => $groupCost];
        }

        return $out;
    }
}
