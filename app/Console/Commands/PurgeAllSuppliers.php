<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * حذف بيانات الموردين التجريبية وكل السلسلة التشغيلية المتفرعة منها.
 *
 * أُضيف بطلب صريح بعد فحص إنتاج أثبت وجود: أرصدة افتتاحية، فواتير شراء، سندات عرض،
 * سندات تصفية، قطع، وفواتير بيع مترابطة. التنفيذ كله بمعاملة واحدة حتى لا يحدث حذف جزئي.
 */
class PurgeAllSuppliers extends Command
{
    protected $signature = 'suppliers:purge-all
        {--workspace= : مساحة العمل المطلوب تنظيفها}
        {--execute : تنفيذ الحذف فعليًا؛ بدون هذا الخيار تُعرض محاكاة فقط}';

    protected $description = 'يحذف كل الموردين وارتباطاتهم التشغيلية والمحاسبية وحساباتهم، ثم فرع الحساب 1210';

    public function handle(): int
    {
        $execute = (bool) $this->option('execute');
        $workspaceId = $this->option('workspace');

        $workspaceIds = DB::table('suppliers')->select('workspace_id')
            ->union(DB::table('accounting_accounts')->where('code', '1210')->select('workspace_id'))
            ->pluck('workspace_id')
            ->filter()
            ->unique()
            ->values();

        if ($workspaceId === null && $workspaceIds->count() > 1) {
            $this->error('توجد أكثر من مساحة عمل. حدّد المقصودة باستخدام --workspace=ID.');

            return self::FAILURE;
        }

        $workspaceId = (int) ($workspaceId ?? $workspaceIds->first());
        if (! $workspaceId) {
            $this->info('لا يوجد موردون أو حساب 1210 للحذف.');

            return self::SUCCESS;
        }

        $plan = $this->buildPlan($workspaceId);

        if ($plan['supplier_ids']->isEmpty() && $plan['account_1210_ids']->isEmpty()) {
            $this->info('لا توجد بيانات مطابقة للحذف.');

            return self::SUCCESS;
        }

        $this->table(['البيان', 'العدد'], collect($plan['counts'])->map(fn ($count, $label) => [$label, $count])->values()->all());

        if ($plan['unexpected'] !== []) {
            foreach ($plan['unexpected'] as $label => $count) {
                $this->error("ارتباط غير مدعوم {$label}: {$count}");
            }
            $this->error('توقف الأمر قبل الحذف لأن القطع مرتبطة بمسارات إضافية تحتاج معالجة صريحة.');

            return self::FAILURE;
        }

        if (! $execute) {
            $this->warn('محاكاة فقط — لم يتم حذف أي بيانات. أعد الأمر مع --execute بعد مراجعة الأعداد.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($plan) {
            // المستندات الناتجة من بيع قطع الموردين، ثم مستندات مصدر القطع نفسها.
            DB::table('sales_returns')->whereIn('id', $plan['sales_return_ids'])->delete();
            DB::table('sales_invoices')->whereIn('id', $plan['sales_invoice_ids'])->delete();
            DB::table('purchase_returns')->whereIn('id', $plan['purchase_return_ids'])->delete();
            DB::table('offer_returns')->whereIn('id', $plan['offer_return_ids'])->delete();
            DB::table('customer_payouts')->whereIn('id', $plan['payout_ids'])->delete();
            DB::table('receipt_vouchers')->whereIn('id', $plan['receipt_voucher_ids'])->delete();
            DB::table('payment_vouchers')->whereIn('id', $plan['payment_voucher_ids'])->delete();
            DB::table('purchase_invoices')->whereIn('id', $plan['purchase_invoice_ids'])->delete();
            DB::table('offer_vouchers')->whereIn('id', $plan['offer_voucher_ids'])->delete();

            // بعد حذف كل المستندات المقيدة للقطع، تصبح القطع ومرفقاتها قابلة للحذف (البقية cascade).
            DB::table('jewelry_items')->whereIn('id', $plan['item_ids'])->delete();

            // نحذف سطور الرصيد أولًا، ونحذف مستند الرصيد نفسه فقط لو صار فارغًا.
            DB::table('opening_entry_lines')->whereIn('id', $plan['opening_line_ids'])->delete();
            foreach ($plan['opening_entry_ids'] as $openingEntryId) {
                if (! DB::table('opening_entry_lines')->where('opening_entry_id', $openingEntryId)->exists()) {
                    DB::table('opening_entries')->where('id', $openingEntryId)->delete();
                }
            }

            DB::table('accounting_journal_entries')->whereIn('id', $plan['journal_entry_ids'])->delete();
            DB::table('suppliers')->whereIn('id', $plan['supplier_ids'])->delete();
            DB::table('accounting_accounts')->whereIn('id', $plan['supplier_account_ids'])->delete();

            // branchNodes تُرجع الأب أولًا ثم الأبناء؛ reverse يضمن حذف الأعمق قبل الأب
            // حتى لو كانت قيمة level القديمة غير دقيقة.
            foreach ($plan['account_1210_ids']->reverse() as $accountId) {
                DB::table('accounting_accounts')->where('id', $accountId)->delete();
            }
        });

        $this->info('تم حذف الموردين وكل ارتباطاتهم وحساباتهم وفرع 1210 بنجاح.');

        return self::SUCCESS;
    }

    /** @return array<string, mixed> */
    private function buildPlan(int $workspaceId): array
    {
        $supplierIds = DB::table('suppliers')->where('workspace_id', $workspaceId)->pluck('id');
        $supplierAccountIds = DB::table('suppliers')->where('workspace_id', $workspaceId)
            ->whereNotNull('accounting_account_id')->pluck('accounting_account_id')->unique();

        $purchaseInvoices = DB::table('purchase_invoices')->whereIn('supplier_id', $supplierIds)->get(['id', 'journal_entry_id']);
        $purchaseInvoiceIds = $purchaseInvoices->pluck('id');
        $purchaseLineIds = DB::table('purchase_invoice_lines')->whereIn('purchase_invoice_id', $purchaseInvoiceIds)->pluck('id');

        $offerVouchers = DB::table('offer_vouchers')->whereIn('supplier_id', $supplierIds)->get(['id', 'journal_entry_id']);
        $offerVoucherIds = $offerVouchers->pluck('id');
        $offerLineIds = DB::table('offer_voucher_lines')->whereIn('offer_voucher_id', $offerVoucherIds)->pluck('id');

        $itemIds = DB::table('jewelry_items')
            ->where(function ($query) use ($purchaseLineIds, $offerLineIds) {
                $query->whereIn('purchase_invoice_line_id', $purchaseLineIds)
                    ->orWhereIn('offer_voucher_line_id', $offerLineIds);
            })->pluck('id');

        $salesInvoiceIds = DB::table('sales_invoice_lines')->whereIn('jewelry_item_id', $itemIds)
            ->pluck('sales_invoice_id')->unique();
        $salesInvoices = DB::table('sales_invoices')->whereIn('id', $salesInvoiceIds)->get(['id', 'journal_entry_id']);
        $salesReturns = DB::table('sales_returns')->whereIn('sales_invoice_id', $salesInvoiceIds)->get(['id', 'journal_entry_id']);

        $purchaseReturns = DB::table('purchase_returns')->whereIn('purchase_invoice_id', $purchaseInvoiceIds)->get(['id', 'journal_entry_id']);
        $offerReturns = DB::table('offer_returns')->whereIn('offer_voucher_id', $offerVoucherIds)->get(['id', 'journal_entry_id']);

        $payoutIdsFromItems = DB::table('customer_payout_lines')->whereIn('jewelry_item_id', $itemIds)->pluck('customer_payout_id');
        $payouts = DB::table('customer_payouts')
            ->whereIn('supplier_id', $supplierIds)
            ->orWhereIn('id', $payoutIdsFromItems)
            ->get(['id', 'journal_entry_id']);
        $payoutIds = $payouts->pluck('id')->unique();
        $payoutPaymentJournalIds = DB::table('customer_payout_payments')->whereIn('customer_payout_id', $payoutIds)
            ->pluck('journal_entry_id');

        $receiptVouchers = DB::table('receipt_vouchers')->whereIn('supplier_id', $supplierIds)->get(['id', 'journal_entry_id']);
        $paymentVouchers = DB::table('payment_vouchers')->whereIn('supplier_id', $supplierIds)->get(['id', 'journal_entry_id']);
        $openingLines = DB::table('opening_entry_lines')->whereIn('supplier_id', $supplierIds)->get(['id', 'opening_entry_id']);

        $partyJournalIds = DB::table('accounting_journal_entry_lines')
            ->where('party_type', 'supplier')->whereIn('party_id', $supplierIds)->pluck('journal_entry_id');

        $journalEntryIds = collect()
            ->merge($purchaseInvoices->pluck('journal_entry_id'))
            ->merge($offerVouchers->pluck('journal_entry_id'))
            ->merge($salesInvoices->pluck('journal_entry_id'))
            ->merge($salesReturns->pluck('journal_entry_id'))
            ->merge($purchaseReturns->pluck('journal_entry_id'))
            ->merge($offerReturns->pluck('journal_entry_id'))
            ->merge($payouts->pluck('journal_entry_id'))
            ->merge($payoutPaymentJournalIds)
            ->merge($receiptVouchers->pluck('journal_entry_id'))
            ->merge($paymentVouchers->pluck('journal_entry_id'))
            ->merge($partyJournalIds)
            ->filter()->unique()->values();

        $account1210Ids = $this->branchAccountIds($workspaceId, '1210');

        $unexpected = collect([
            'quotation_lines' => DB::table('quotation_lines')->whereIn('jewelry_item_id', $itemIds)->count(),
            'quotation_return_lines' => DB::table('quotation_return_lines')->whereIn('jewelry_item_id', $itemIds)->count(),
            'stocktake_lines' => DB::table('stocktake_lines')->whereIn('jewelry_item_id', $itemIds)->count(),
            'exhibition_products' => DB::table('exhibition_products')->whereIn('jewelry_item_id', $itemIds)->count(),
            'store_reservation_lines' => DB::table('store_reservation_lines')->whereIn('jewelry_item_id', $itemIds)->count(),
        ])->filter()->all();

        return [
            'supplier_ids' => $supplierIds,
            'supplier_account_ids' => $supplierAccountIds,
            'purchase_invoice_ids' => $purchaseInvoiceIds,
            'offer_voucher_ids' => $offerVoucherIds,
            'item_ids' => $itemIds,
            'sales_invoice_ids' => $salesInvoiceIds,
            'sales_return_ids' => $salesReturns->pluck('id'),
            'purchase_return_ids' => $purchaseReturns->pluck('id'),
            'offer_return_ids' => $offerReturns->pluck('id'),
            'payout_ids' => $payoutIds,
            'receipt_voucher_ids' => $receiptVouchers->pluck('id'),
            'payment_voucher_ids' => $paymentVouchers->pluck('id'),
            'opening_line_ids' => $openingLines->pluck('id'),
            'opening_entry_ids' => $openingLines->pluck('opening_entry_id')->filter()->unique(),
            'journal_entry_ids' => $journalEntryIds,
            'account_1210_ids' => $account1210Ids,
            'unexpected' => $unexpected,
            'counts' => [
                'الموردون' => $supplierIds->count(),
                'حسابات الموردين الفرعية' => $supplierAccountIds->count(),
                'سطور الرصيد الافتتاحي' => $openingLines->count(),
                'فواتير الشراء' => $purchaseInvoiceIds->count(),
                'سندات العرض' => $offerVoucherIds->count(),
                'سندات التصفية' => $payoutIds->count(),
                'القطع' => $itemIds->count(),
                'فواتير البيع المرتبطة' => $salesInvoiceIds->count(),
                'مرتجعات البيع' => $salesReturns->count(),
                'القيود المحاسبية' => $journalEntryIds->count(),
                'حسابات فرع 1210' => $account1210Ids->count(),
            ],
        ];
    }

    /** @return Collection<int, int> */
    private function branchAccountIds(int $workspaceId, string $code): Collection
    {
        $rootIds = DB::table('accounting_accounts')->where('workspace_id', $workspaceId)
            ->where('code', $code)->pluck('id');
        $ids = collect($rootIds);
        $frontier = collect($rootIds);

        while ($frontier->isNotEmpty()) {
            $children = DB::table('accounting_accounts')->whereIn('parent_id', $frontier)->pluck('id');
            $ids->push(...$children);
            $frontier = $children;
        }

        return $ids->unique()->values();
    }
}
