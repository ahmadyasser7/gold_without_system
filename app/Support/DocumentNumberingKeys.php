<?php

namespace App\Support;

class DocumentNumberingKeys
{
    /**
     * كل مفتاح: [الاسم بالعربي, البادئة الافتراضية]. تُستخدم القيم الافتراضية لو الأدمن
     * ما خصّص شي بإعدادات "ترقيم المستندات" (انظر Setting::documentPrefix()).
     */
    public const GROUPS = [
        'المبيعات' => [
            'sales_invoice' => ['فاتورة بيع', 'SI'],
            'sales_return' => ['مرتجع بيع', 'SR'],
            'price_quote' => ['عرض سعر', 'PQ'],
            'price_quote_return' => ['مرتجع عرض سعر', 'PQR'],
            'quotation' => ['سند أمانة', 'Q'],
            'quotation_return' => ['مرتجع سند أمانة', 'QR'],
        ],
        'المشتريات' => [
            'purchase_invoice' => ['فاتورة شراء', 'PI'],
            'purchase_return' => ['مرتجع شراء', 'PR'],
            'offer_voucher' => ['سند عرض', 'OV'],
            'offer_return' => ['مرتجع سند عرض', 'OR'],
            'customer_payout' => ['سند صرف عميل', 'CP'],
        ],
        'المحاسبة والصناديق' => [
            'journal_entry' => ['قيد محاسبي', 'JE'],
            'cash_transfer' => ['تحويل بين صناديق', 'CT'],
            'expense' => ['مصروف', 'EX'],
            'payment_voucher' => ['سند صرف', 'PV'],
            'receipt_voucher' => ['سند قبض', 'RV'],
            'opening_entry_customers' => ['رصيد افتتاحي عملاء', 'OBC'],
            'opening_entry_suppliers' => ['رصيد افتتاحي موردين', 'OBS'],
        ],
        'المخزون والمتجر' => [
            'stocktake' => ['جرد مخزون', 'ST'],
            'store_reservation' => ['حجز متجر إلكتروني', 'SR'],
            'store_reservation_return' => ['مرتجع حجز متجر', 'SRR'],
        ],
        'المعارض' => [
            'exhibition' => ['كود المعرض', 'EXH'],
            'exhibition_sale' => ['مبيعات المعرض', 'SI'],
            'exhibition_return' => ['مرتجعات المعرض', 'SR'],
            'exhibition_bulk_return' => ['مرتجعات مجمّعة بالمعرض', 'BR'],
            'exhibition_external_product' => ['قطعة خارجية بمعرض', 'EXT'],
            'exhibition_transfer_voucher' => ['سندات نقل القطع للمعرض', 'TV'],
            'exhibition_return_voucher' => ['سندات مرتجع القطع (مخزون / مورد)', 'RV'],
            'exhibition_stocktake_voucher' => ['سندات جرد بعد المعرض', 'ST'],
        ],
    ];

    /** مستندات محجوبة في مساحة «وزن بدون مخزون» (انظر NoStockWorkspace::BLOCKED_ROUTES): سند الأمانة والمشتريات والمخزون والمتجر والمعارض. */
    public const NO_STOCK_IRRELEVANT = [
        'quotation', 'quotation_return',
        'purchase_invoice', 'purchase_return', 'offer_voucher', 'offer_return', 'customer_payout',
        'stocktake', 'store_reservation', 'store_reservation_return',
        'exhibition', 'exhibition_sale', 'exhibition_return', 'exhibition_bulk_return', 'exhibition_external_product',
        'exhibition_transfer_voucher', 'exhibition_return_voucher', 'exhibition_stocktake_voucher',
    ];

    /** المجموعات المناسبة لنوع مساحة العمل الحالية: عروض الأسعار لـ«وزن بدون مخزون» فقط، وغير المناسب لها يُحذف مع المجموعات الفارغة. */
    public static function forCurrentWorkspace(): array
    {
        $out = [];
        foreach (self::GROUPS as $name => $keys) {
            foreach ($keys as $key => $def) {
                if (WorkspaceModules::numberingHidden($key)) {
                    unset($keys[$key]);
                }
            }
            if ($keys) {
                $out[$name] = $keys;
            }
        }

        return $out;
    }

    public static function all(): array
    {
        return array_merge(...array_values(self::GROUPS));
    }
}
