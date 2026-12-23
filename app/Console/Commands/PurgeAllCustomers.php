<?php

namespace App\Console\Commands;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\CommissionEntry;
use App\Models\Customer;
use App\Models\CustomerPayout;
use App\Models\CustomerPayoutPayment;
use App\Models\ExhibitionReturn;
use App\Models\ExhibitionSale;
use App\Models\OfferReturn;
use App\Models\OfferVoucher;
use App\Models\OpeningEntryLine;
use App\Models\PaymentVoucher;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\Quotation;
use App\Models\QuotationReturn;
use App\Models\ReceiptVoucher;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\StoreReservation;
use App\Models\StoreReservationReturn;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * حذف كامل ونهائي لعملاء (كلهم أو مصدر معيّن عبر --source) وكل مستند/قيد مرتبط فيهم — بيانات
 * تجريبية فقط، بطلب صريح من المستخدم لبدء نظيف. يعمل عميل-عميل داخل معاملة مستقلة (لا معاملة
 * واحدة ضخمة على كل الجدول). سندات القبض/الصرف تُحذف فعليًا هي كمان (بطلب صريح)، لا تُترك
 * موجودة بربط فارغ (nullOnDelete كان السلوك الافتراضي، لكن المستخدم فضّل الحذف الكامل).
 */
class PurgeAllCustomers extends Command
{
    protected $signature = 'customers:purge-all
        {--dry-run : عرض الأعداد فقط بدون حذف فعلي}
        {--source= : فلترة العملاء حسب مصدر الإضافة (manual/store/excel) — افتراضيًا كل العملاء}';

    protected $description = 'يحذف عملاء (كلهم أو مصدر معيّن) وكل ما يرتبط فيهم (فواتير، مرتجعات، سندات، حسابات فرعية) نهائيًا';

    private array $totals = [];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $source = $this->option('source');

        $query = Customer::withTrashed();
        if ($source) {
            $query->where('source', $source);
        }
        $customers = $query->get();

        $this->info(($dryRun ? '[محاكاة — بدون حذف فعلي] ' : '').'عدد العملاء: '.$customers->count().($source ? " (مصدر: {$source})" : ''));

        if ($customers->isEmpty()) {
            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($customers->count());
        $bar->start();

        foreach ($customers as $customer) {
            DB::transaction(function () use ($customer, $dryRun) {
                $journalEntryIds = collect();

                // فواتير البيع + مرتجعاتها
                $salesInvoiceIds = SalesInvoice::where('customer_id', $customer->id)->pluck('id');
                $salesReturns = SalesReturn::whereIn('sales_invoice_id', $salesInvoiceIds)->get(['id', 'journal_entry_id']);
                $journalEntryIds->push(...$salesReturns->pluck('journal_entry_id'));
                $this->tally('sales_returns', $salesReturns->count());
                if (! $dryRun) {
                    SalesReturn::whereIn('id', $salesReturns->pluck('id'))->delete();
                }

                $journalEntryIds->push(...SalesInvoice::where('customer_id', $customer->id)->pluck('journal_entry_id'));
                $this->tally('commission_entries', CommissionEntry::whereIn('sales_invoice_id', $salesInvoiceIds)->count());
                $this->tally('sales_invoices', $salesInvoiceIds->count());
                if (! $dryRun) {
                    SalesInvoice::where('customer_id', $customer->id)->delete();
                }

                // فواتير شراء (party_type=customer) + مرتجعاتها
                $purchaseInvoiceIds = PurchaseInvoice::where('customer_id', $customer->id)->pluck('id');
                $purchaseReturns = PurchaseReturn::whereIn('purchase_invoice_id', $purchaseInvoiceIds)->get(['id', 'journal_entry_id']);
                $journalEntryIds->push(...$purchaseReturns->pluck('journal_entry_id'));
                $this->tally('purchase_returns', $purchaseReturns->count());
                if (! $dryRun) {
                    PurchaseReturn::whereIn('id', $purchaseReturns->pluck('id'))->delete();
                }

                $journalEntryIds->push(...PurchaseInvoice::where('customer_id', $customer->id)->pluck('journal_entry_id'));
                $this->tally('purchase_invoices', $purchaseInvoiceIds->count());
                if (! $dryRun) {
                    PurchaseInvoice::where('customer_id', $customer->id)->delete();
                }

                // سندات أمانة/عرض + مرتجعاتها
                $offerVoucherIds = OfferVoucher::where('customer_id', $customer->id)->pluck('id');
                $offerReturns = OfferReturn::whereIn('offer_voucher_id', $offerVoucherIds)->get(['id', 'journal_entry_id']);
                $journalEntryIds->push(...$offerReturns->pluck('journal_entry_id'));
                $this->tally('offer_returns', $offerReturns->count());
                if (! $dryRun) {
                    OfferReturn::whereIn('id', $offerReturns->pluck('id'))->delete();
                }

                $journalEntryIds->push(...OfferVoucher::where('customer_id', $customer->id)->pluck('journal_entry_id'));
                $this->tally('offer_vouchers', $offerVoucherIds->count());
                if (! $dryRun) {
                    OfferVoucher::where('customer_id', $customer->id)->delete();
                }

                // سندات تصفية أمانة (customer payouts)
                $customerPayoutIds = CustomerPayout::where('customer_id', $customer->id)->pluck('id');
                $journalEntryIds->push(...CustomerPayout::whereIn('id', $customerPayoutIds)->pluck('journal_entry_id'));
                $journalEntryIds->push(...CustomerPayoutPayment::whereIn('customer_payout_id', $customerPayoutIds)->pluck('journal_entry_id'));
                $this->tally('customer_payouts', $customerPayoutIds->count());
                if (! $dryRun) {
                    CustomerPayout::whereIn('id', $customerPayoutIds)->delete();
                }

                // عروض الأسعار + مرتجعاتها (بلا قيود)
                $priceQuoteIds = \App\Models\PriceQuote::where('customer_id', $customer->id)->pluck('id');
                $this->tally('price_quotes', $priceQuoteIds->count());
                if (! $dryRun) {
                    \App\Models\PriceQuoteReturn::whereIn('price_quote_id', $priceQuoteIds)->delete();
                    \App\Models\PriceQuote::whereIn('id', $priceQuoteIds)->delete();
                }

                // سندات الأمانة (quotations) + مرتجعاتها
                $quotationIds = Quotation::where('customer_id', $customer->id)->pluck('id');
                $quotationReturnIds = QuotationReturn::whereIn('quotation_id', $quotationIds)
                    ->orWhere('customer_id', $customer->id)->pluck('id');
                $this->tally('quotation_returns', $quotationReturnIds->count());
                if (! $dryRun) {
                    QuotationReturn::whereIn('id', $quotationReturnIds)->delete();
                }

                $this->tally('quotations', $quotationIds->count());
                if (! $dryRun) {
                    Quotation::where('customer_id', $customer->id)->delete();
                }

                // مبيعات المعارض + مرتجعاتها
                $exhibitionSaleIds = ExhibitionSale::where('customer_id', $customer->id)->pluck('id');
                $exhibitionReturnIds = ExhibitionReturn::whereIn('exhibition_sale_id', $exhibitionSaleIds)->pluck('id');
                $this->tally('exhibition_returns', $exhibitionReturnIds->count());
                if (! $dryRun) {
                    ExhibitionReturn::whereIn('id', $exhibitionReturnIds)->delete();
                }

                $this->tally('exhibition_sales', $exhibitionSaleIds->count());
                if (! $dryRun) {
                    ExhibitionSale::where('customer_id', $customer->id)->delete();
                }

                // حجوزات المتجر الإلكتروني + مرتجعاتها
                $reservationIds = StoreReservation::where('customer_id', $customer->id)->pluck('id');
                $reservationReturnIds = StoreReservationReturn::whereIn('store_reservation_id', $reservationIds)
                    ->orWhere('customer_id', $customer->id)->pluck('id');
                $this->tally('store_reservation_returns', $reservationReturnIds->count());
                if (! $dryRun) {
                    StoreReservationReturn::whereIn('id', $reservationReturnIds)->delete();
                }

                $this->tally('store_reservations', $reservationIds->count());
                if (! $dryRun) {
                    StoreReservation::where('customer_id', $customer->id)->delete();
                }

                // سندات القبض/الصرف — تُحذف فعليًا (بطلب صريح، بدل تركها بربط فارغ)
                $receiptVoucherJournalIds = ReceiptVoucher::where('customer_id', $customer->id)->pluck('journal_entry_id');
                $journalEntryIds->push(...$receiptVoucherJournalIds);
                $this->tally('receipt_vouchers', $receiptVoucherJournalIds->count());
                if (! $dryRun) {
                    ReceiptVoucher::where('customer_id', $customer->id)->delete();
                }

                $paymentVoucherJournalIds = PaymentVoucher::where('customer_id', $customer->id)->pluck('journal_entry_id');
                $journalEntryIds->push(...$paymentVoucherJournalIds);
                $this->tally('payment_vouchers', $paymentVoucherJournalIds->count());
                if (! $dryRun) {
                    PaymentVoucher::where('customer_id', $customer->id)->delete();
                }

                // القيود المحاسبية المجمّعة من كل المستندات فوق (تُحذف هنا بعد جمع كل المصادر،
                // شاملة سندات القبض/الصرف اللي انضافت للتو)
                $journalEntryIds = $journalEntryIds->filter()->unique();
                $this->tally('accounting_journal_entries', $journalEntryIds->count());
                if (! $dryRun) {
                    AccountingJournalEntry::whereIn('id', $journalEntryIds)->delete();
                }

                // opening_entry_lines.customer_id عليها cascadeOnDelete — تُحذف تلقائيًا مع
                // العميل، بس نعدّها هنا للتقرير فقط (بدون حذف مباشر، الحذف يصير مع forceDelete)
                $this->tally('opening_entry_lines', OpeningEntryLine::where('customer_id', $customer->id)->count());

                $accountingAccountIds = collect([
                    $customer->accounting_account_id,
                    $customer->payable_accounting_account_id,
                ])->filter()->unique();
                $this->tally('customers', 1);
                if (! $dryRun) {
                    // forceDelete أولًا — يحذف opening_entry_lines تلقائيًا (cascade)، وهي تحديدًا
                    // تحمل accounting_account_id بقيد restrictOnDelete يمنع حذف الحساب الفرعي
                    // قبلها لو ما زالت موجودة
                    $customer->forceDelete();
                }

                // الحساب الفرعي المستقل بشجرة الحسابات (إن وُجد) — يُحذف بعد العميل مباشرة
                if ($accountingAccountIds->isNotEmpty()) {
                    $this->tally('accounting_accounts', $accountingAccountIds->count());
                    if (! $dryRun) {
                        AccountingAccount::whereIn('id', $accountingAccountIds)->delete();
                    }
                }
            });

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $rows = collect($this->totals)->map(fn ($count, $table) => [$table, $count])->values()->all();
        $this->table(['الجدول', 'عدد الصفوف'], $rows);

        return self::SUCCESS;
    }

    private function tally(string $table, int $count): void
    {
        $this->totals[$table] = ($this->totals[$table] ?? 0) + $count;
    }
}
