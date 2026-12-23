<?php

namespace Tests\Feature\Concerns;

use App\Models\AccountingAccount;
use App\Models\CommissionEntry;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Exhibition;
use App\Models\ExhibitionExpense;
use App\Models\ExhibitionProduct;
use App\Models\ExhibitionSale;
use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\OfferVoucherLine;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\Quotation;
use App\Models\QuotationLine;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use App\Models\Supplier;
use App\Models\Warehouse;

/**
 * بيانات تجريبية لتقارير V2 (أرباح المبيعات/المشتريات/سندات العرض/الأمانة/العمولات/المعارض) — تُستعمل بالاختبارات وبمعاينة المتصفح المحلية.
 * كل الصفوف تُنشأ مباشرةً بالموديلات (لا ترحيل محاسبي)؛ تكفي لحساب الخدمات التقريرية.
 */
trait SeedsReportData
{
    /** @return array<string, mixed> */
    protected function seedReportData(): array
    {
        static $uniq = 0;
        $u = ++$uniq.'-'.substr(md5((string) microtime(true)), 0, 4);

        if (! AccountingAccount::query()->exists()) {
            app(\Database\Seeders\AccountingAccountSeeder::class)->run();
        }

        $cats = [
            ProductCategory::create(['name' => 'خواتم ذهب عيار 21', 'code_prefix' => 'R'.$u, 'is_active' => true]),
            ProductCategory::create(['name' => 'أساور ذهب عيار 18', 'code_prefix' => 'B'.$u, 'is_active' => true]),
            ProductCategory::create(['name' => 'قلائد ذهب عيار 21', 'code_prefix' => 'N'.$u, 'is_active' => true]),
        ];
        $wh = [
            Warehouse::create(['name' => 'المستودع الرئيسي', 'code' => 'MW'.$u, 'type' => 'inventory']),
            Warehouse::create(['name' => 'معرض الرياض', 'code' => 'RW'.$u, 'type' => 'inventory']),
        ];
        $customers = [];
        foreach (['مجوهرات الفهد', 'نورة محمد القحطاني', 'معرض الريم للذهب', 'أحمد سعود العتيبي'] as $n) {
            $customers[] = Customer::create(['name' => $n, 'phone' => '05'.random_int(10000000, 99999999)]);
        }
        $suppliers = [];
        foreach (['مصنع الذهب الحديث', 'شركة الخليج للسبائك', 'مؤسسة الندى للمجوهرات'] as $n) {
            $suppliers[] = Supplier::create(['name' => $n, 'phone' => '05'.random_int(10000000, 99999999)]);
        }
        $sellers = [
            Employee::factory()->create(['name' => 'خالد السبيعي', 'is_active' => true]),
            Employee::factory()->create(['name' => 'نورة القحطاني', 'is_active' => true]),
        ];

        // ---- فواتير البيع (مرحّلة) بتواريخ موزعة على ثلاثة أشهر ----
        $invoices = [];
        $seq = 0;
        for ($i = 0; $i < 18; $i++) {
            $date = now()->subDays($i * 5 + 1)->startOfDay();
            $cust = $i % 5 === 4 ? null : $customers[$i % count($customers)];
            $inv = SalesInvoice::create([
                'invoice_no' => 'SI-'.$u.'-'.str_pad((string) ++$seq, 4, '0', STR_PAD_LEFT),
                'customer_id' => $cust?->id, 'walk_in_name' => $cust ? null : 'عميل نقدي',
                'seller_id' => $sellers[$i % 2]->id, 'status' => 'posted', 'tax_mode' => 'exclusive',
                'source_type' => $i % 6 === 5 ? 'quotation' : 'direct',
                'subtotal' => 0, 'tax' => 0, 'total' => 0, 'posted_at' => $date,
            ]);
            $sub = $tax = 0.0;
            foreach (range(0, $i % 3) as $k) {
                $cat = $cats[($i + $k) % 3];
                $price = 1000 + ($i * 137 + $k * 211) % 4000;
                $cost = round($price * (0.78 + (($i + $k) % 4) * 0.03), 2);
                $item = JewelryItem::create([
                    'item_code' => 'IT-'.$u.'-'.$i.'-'.$k, 'category_id' => $cat->id, 'warehouse_id' => $wh[$k % 2]->id,
                    'name' => 'قطعة '.$i.'-'.$k, 'cost' => $cost, 'sell_price' => $price, 'status' => 'sold', 'condition' => 'new',
                ]);
                $lt = round($price * 0.15, 2);
                SalesInvoiceLine::create([
                    'sales_invoice_id' => $inv->id, 'jewelry_item_id' => $item->id, 'item_condition' => 'new',
                    'unit_price' => $price, 'line_total' => $price, 'line_tax' => $lt,
                ]);
                $sub += $price;
                $tax += $lt;
            }
            $inv->update(['subtotal' => $sub, 'tax' => $tax, 'total' => $sub + $tax]);
            CommissionEntry::create(['employee_id' => $sellers[$i % 2]->id, 'sales_invoice_id' => $inv->id, 'method' => 'percent_of_net', 'amount' => round($sub * 0.01, 2)]);
            $invoices[] = $inv;
        }
        // مسودة وملغاة: لا تدخل التقارير
        SalesInvoice::create(['invoice_no' => 'SI-'.$u.'-D', 'source_type' => 'direct', 'walk_in_name' => 'مسودة', 'status' => 'draft', 'tax_mode' => 'exclusive', 'subtotal' => 9999, 'tax' => 0, 'total' => 9999]);

        // مرتجعات: على الفواتير الأولى (سطر واحد لكل مرتجع)
        $returns = [];
        foreach ([0, 2, 7] as $n => $idx) {
            $line = $invoices[$idx]->lines()->first();
            $ret = SalesReturn::create([
                'return_no' => 'SR-'.$u.'-'.$n, 'sales_invoice_id' => $invoices[$idx]->id, 'return_date' => $invoices[$idx]->posted_at->copy()->addDays(2),
                'settlement_type' => 'cash_refund', 'status' => 'posted', 'posted_at' => now(),
            ]);
            $ret->lines()->create(['sales_invoice_line_id' => $line->id, 'jewelry_item_id' => $line->jewelry_item_id, 'reason' => 'عيب']);
            $returns[] = $ret;
        }

        // ---- فواتير الشراء ----
        $purchases = [];
        for ($i = 0; $i < 7; $i++) {
            $sup = $suppliers[$i % 3];
            $sub = 5000 + $i * 900;
            $pi = PurchaseInvoice::create([
                'invoice_no' => 'PI-'.$u.'-'.($i + 1), 'party_type' => 'supplier', 'supplier_id' => $sup->id,
                'invoice_date' => now()->subDays($i * 9 + 2)->toDateString(), 'tax_mode' => 'exclusive', 'status' => 'posted',
                'subtotal' => $sub, 'tax_amount' => round($sub * 0.15, 2), 'total' => round($sub * 1.15, 2), 'posted_at' => now()->subDays($i * 9 + 2),
            ]);
            foreach ([0, 1] as $k) {
                PurchaseInvoiceLine::create(['purchase_invoice_id' => $pi->id, 'category_id' => $cats[$k]->id, 'warehouse_id' => $wh[0]->id, 'weight_g' => 20 + $i + $k, 'cost' => $sub / 2, 'condition' => 'new']);
            }
            $purchases[] = $pi;
        }

        // ---- سندات العرض: قطع مباعة غير مسدّدة + مسدّدة ----
        $offers = [];
        foreach ([0, 1, 2] as $i) {
            $ov = OfferVoucher::create([
                'voucher_no' => 'OV-'.$u.'-'.($i + 1), 'party_type' => 'customer', 'customer_id' => $customers[$i]->id,
                'voucher_date' => now()->subDays(40 + $i * 12)->toDateString(), 'payment_timing' => 'later', 'subtotal' => 0, 'status' => 'posted', 'posted_at' => now(),
            ]);
            $sum = 0;
            foreach ([0, 1] as $k) {
                $cost = 1500 + $i * 300 + $k * 200;
                $item = JewelryItem::create([
                    'item_code' => 'OI-'.$u.'-'.$i.'-'.$k, 'category_id' => $cats[$k]->id, 'warehouse_id' => $wh[0]->id,
                    'name' => 'قطعة عرض '.$i.$k, 'cost' => $cost, 'sell_price' => $cost * 1.4, 'status' => $k === 0 ? 'sold' : 'in_stock', 'condition' => 'new', 'payout_status' => 'unpaid',
                ]);
                $line = OfferVoucherLine::create(['offer_voucher_id' => $ov->id, 'jewelry_item_id' => $item->id, 'category_id' => $cats[$k]->id, 'warehouse_id' => $wh[0]->id, 'cost' => $cost, 'condition' => 'new']);
                $item->update(['offer_voucher_line_id' => $line->id]);
                $sum += $cost;
                if ($k === 0) {
                    $inv = SalesInvoice::create(['invoice_no' => 'SI-'.$u.'-OV'.$i, 'source_type' => 'direct', 'customer_id' => $customers[3]->id, 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => $cost * 1.4, 'tax' => 0, 'total' => $cost * 1.4, 'posted_at' => now()->subDays(10 + $i * 8)]);
                    SalesInvoiceLine::create(['sales_invoice_id' => $inv->id, 'jewelry_item_id' => $item->id, 'item_condition' => 'new', 'unit_price' => $cost * 1.4, 'line_total' => $cost * 1.4, 'line_tax' => 0]);
                }
            }
            $ov->update(['subtotal' => $sum]);
            $offers[] = $ov;
        }

        // ---- سندات الأمانة ----
        $quotes = [];
        foreach ([['sent', 0], ['approved', 1], ['converted', 2], ['draft', 3]] as [$st, $i]) {
            $q = Quotation::create(['quotation_no' => 'CN-'.$u.'-'.($i + 1), 'customer_id' => $customers[$i % 4]->id, 'status' => $st, 'subtotal' => 0, 'tax' => 0, 'total' => 0]);
            $q->forceFill(['created_at' => now()->subDays(5 + $i * 20)])->save();
            $item = JewelryItem::create(['item_code' => 'QI-'.$u.'-'.$i, 'category_id' => $cats[2]->id, 'warehouse_id' => $wh[0]->id, 'name' => 'قطعة أمانة '.$i, 'cost' => 2000 + $i * 100, 'sell_price' => 3000, 'status' => 'reserved', 'condition' => 'new']);
            QuotationLine::create(['quotation_id' => $q->id, 'jewelry_item_id' => $item->id, 'qty' => 1, 'unit_price' => 3000 + $i * 100, 'line_total' => 3000 + $i * 100]);
            $q->update(['subtotal' => 3000 + $i * 100, 'total' => 3000 + $i * 100]);
            $quotes[] = $q;
        }

        // ---- المعارض ----
        $acc = AccountingAccount::create(['code' => 'EX'.$u, 'name_ar' => 'مصروف معرض', 'account_type' => 'expense', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true]);
        $exhibitions = [];
        foreach ([['معرض الرياض للمجوهرات', 'الرياض', 'closed', 60], ['معرض جدة الدولي للذهب', 'جدة', 'active', 20]] as $i => [$name, $city, $status, $ago]) {
            $ex = Exhibition::create(['code' => 'EXH-'.$u.'-'.$i, 'name' => $name, 'city' => $city, 'start_date' => now()->subDays($ago)->toDateString(), 'end_date' => now()->subDays($ago - 7)->toDateString(), 'status' => $status]);
            ExhibitionProduct::create(['exhibition_id' => $ex->id, 'source_type' => 'internal', 'item_code' => 'EP-'.$u.'-'.$i, 'category_id' => $cats[0]->id, 'name' => 'منتج معرض', 'cost_price' => 800, 'exhibition_price' => 1200, 'quantity' => 10, 'sold_quantity' => 4 + $i, 'returned_quantity' => 3, 'remaining_quantity' => 3 - $i]);
            ExhibitionSale::create(['exhibition_id' => $ex->id, 'sale_no' => 'XS-'.$u.'-'.$i, 'status' => 'posted', 'total' => 5000 + $i * 700, 'posted_at' => now()]);
            ExhibitionExpense::create(['exhibition_id' => $ex->id, 'category' => 'إيجار', 'expense_date' => now()->toDateString(), 'amount' => 900 + $i * 100, 'tax_amount' => 0, 'accounting_account_id' => $acc->id, 'status' => 'posted']);
            $exhibitions[] = $ex;
        }

        return compact('cats', 'wh', 'customers', 'suppliers', 'sellers', 'invoices', 'returns', 'purchases', 'offers', 'quotes', 'exhibitions');
    }
}
