<?php

namespace App\Support;

use App\Models\SalesInvoice;

/**
 * قالب طباعة «عرض السعر» ومرتجعه: تعريف واحد لأعمدته ونصوصه يقرأه القالب ومحرّر «تخصيص الطباعة».
 * كل المفاتيح تبدأ بـpq_، والنص الفارغ يعني «استخدم الافتراضي».
 */
class PriceQuoteTemplate
{
    public const TYPES = ['price_quote', 'price_quote_return'];

    /** العمود => [العنوان العربي، العنوان الإنجليزي، العرض بمقاس التصميم (0 = يأخذ الباقي)] */
    public const COLUMNS = [
        'index' => ['م', 'S', 39],
        'details' => ['التفاصيل', 'Details', 0],
        'qty' => ['العدد', 'Qnty', 65],
        'weight' => ['الوزن القائم', 'Weight', 137],
        'karat' => ['العيار', 'karat', 71],
        'lobes' => ['وزن الفصوص', 'Lobes', 92],
        'price' => ['سعر الجرام', 'Price', 115],
        'total' => ['الاجمالي', 'Total', 137],
    ];

    /** صف الإجمالي => [العنوان العربي، العنوان الإنجليزي] */
    public const TOTALS = [
        'subtotal' => ['الاجمالي بدون ضريبة', 'Total (VAT Excluding)'],
        'tax' => ["مجموع ضريبة القيمة المضافة \u{2066}15%\u{2069}", 'Total VAT'],
        'total' => ['إجمالي المبلغ', 'Total Amount Due'],
        'weight' => ['اجمالي الوزن القائم', 'Total Gold'],
    ];

    /** حقل البيانات => [العنوان العربي، العنوان الإنجليزي] */
    public const FIELDS = [
        'no' => ['رقم العرض', 'Quote NO.'],
        'date' => ['التاريخ', 'Date'],
        'hijri' => ['الموافق', ''],
        'currency' => ['العملة', 'Currency'],
        'name' => ['اسم العميل', 'Name'],
        'phone' => ['رقم الهاتف:', 'Phone'],
        'document' => ['رقم الوثيقة:', 'ID No.'],
    ];

    public const SIGNATURES = ['customer' => 'توقيع العميل', 'authorized' => 'المفوض بالتوقيع'];

    /** مفاتيح الإعداد التي تسقط من تصميم فاتورة بيع قديم (قبل هذا القالب) حتى لا يفسد مقاسه وعنوانه. */
    public const LEGACY_KEYS = [
        'document_title', 'page_size', 'page_width', 'page_height', 'margin_top', 'margin_right', 'margin_bottom', 'margin_left',
        'qr_size', 'qr_position', 'show_qr_code', 'show_logo', 'show_notes', 'show_tax_number',
    ];

    /**
     * قالب A4 الثنائي صار لمرتجع عرض السعر وحده؛ عرض السعر وفاتورة البيع يُطبعان بقالب فاتورة البيع العادي
     * (بترويسة الشركة في «وزن بدون مخزون») ويُخصَّصان من قالب «فاتورة البيع».
     */
    public static function appliesTo(string $type): bool
    {
        return $type === 'price_quote_return';
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function fields(string $type): array
    {
        return match ($type) {
            'price_quote_return' => array_merge(self::FIELDS, ['no' => ['رقم المرتجع', 'Return NO.']]),
            'sales_invoice' => array_merge(self::FIELDS, ['no' => ['رقم الفاتورة', 'Invoice NO.'], 'currency' => ['عملة الفاتورة', 'Currency']]),
            default => self::FIELDS,
        };
    }

    /**
     * فاتورة البيع بصيغة هذا القالب.
     *
     * @return array{0: PrintSummary, 1: \Illuminate\Support\Collection<int, PrintableLine>}
     */
    public static function salesInvoice(SalesInvoice $invoice): array
    {
        $customer = $invoice->customer;
        // مشترٍ برقم ضريبي: بياناته النظامية تُطبع دائمًا (فاتورة ضريبية غير مبسطة).
        $walkInTax = (bool) $invoice->walk_in_has_tax_number;

        $labels = ['cash' => 'كاش', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
        $payments = collect($invoice->payment_allocations ?? [])->filter(fn ($row) => abs((float) ($row['amount'] ?? 0)) >= 0.005)->values();
        $methods = $payments->isNotEmpty()
            ? $payments->map(fn ($row) => $labels[$row['method'] ?? ''] ?? 'غير محدد')
            : collect(filled($invoice->payment_method) ? [$labels[$invoice->payment_method] ?? $invoice->payment_method] : []);

        $extra = [];
        if ($payments->count() > 1) {
            foreach ($payments as $row) {
                $extra[] = ['label' => 'المدفوع — '.($labels[$row['method'] ?? ''] ?? 'غير محدد'), 'value' => number_format((float) $row['amount'], 2)];
            }
        }
        if ((float) $invoice->deposit_applied > 0) {
            $extra[] = ['label' => 'عربون حجز', 'value' => number_format((float) $invoice->deposit_applied, 2)];
        }

        $lines = $invoice->lines->map(function ($line) use ($invoice) {
            $item = $line->line_type === 'weight_pool' ? null : $line->jewelryItem;
            $qty = max((int) ($line->qty ?? 1), 1);

            return new PrintableLine(
                jewelryItem: (object) [
                    'name' => $item ? $item->name : ($line->description ?: $line->category?->name),
                    'karat' => $item ? $item->karat : $line->category?->karat,
                    'weight_g' => $item ? (float) $item->weight_g * $qty : (float) $line->weight_g,
                    'pre_tax' => $line->netAmount($invoice->tax_mode),
                ],
                unitPrice: (float) $line->unit_price,
                lineTotal: (float) $line->line_total,
                qty: $qty,
            );
        });

        return [new PrintSummary(
            docNo: $invoice->invoice_no,
            docDate: $invoice->posted_at ?? $invoice->created_at ?? now(),
            status: (string) $invoice->status,
            partyName: $invoice->partyName(),
            subtotal: (float) $invoice->subtotal,
            tax: (float) $invoice->tax,
            total: (float) $invoice->total,
            notes: $invoice->notes,
            paymentMethod: $methods->unique()->implode(' + ') ?: null,
            partyPhone: $customer?->phone ?: $invoice->walk_in_phone,
            partyAddress: $walkInTax ? $invoice->walk_in_national_address : (filled($customer?->tax_number) ? $customer->address : null),
            partyTaxNumber: $walkInTax ? $invoice->walk_in_tax_number : $customer?->tax_number,
            partyCommercialRegister: $walkInTax ? $invoice->walk_in_commercial_register : (filled($customer?->tax_number) ? $customer->commercial_register : null),
            extraTotals: $extra,
            partyDocument: $customer
                ? IdentityTypes::describe($customer->identity_type, $customer->identity_number)
                : IdentityTypes::describe($invoice->walk_in_identity_type, $invoice->walk_in_identity_number),
        ), $lines];
    }

    /** @return array<string, bool|int|string> */
    public static function defaults(): array
    {
        $defaults = [
            // 1 = تصميم حُفظ بهذا القالب؛ الأقدم منه تُتجاهل مقاساته (LEGACY_KEYS).
            'pq_layout_version' => 0,
            'pq_show_header' => true,
            'pq_header_height' => 226,
            'pq_header_ar' => '',
            'pq_header_en' => '',
            'pq_cr_number' => '',
            'pq_subtitle' => '',
            'pq_show_info' => true,
            'pq_show_hijri' => true,
            'pq_show_name' => true,
            'pq_show_phone' => true,
            'pq_show_document' => true,
            'pq_show_english_row' => true,
            'pq_table_height' => 380,
            'pq_weight_decimals' => 3,
            'pq_show_signatures' => true,
            'pq_terms' => '',
            'pq_font' => 'Arial',
            'pq_font_scale' => 100,
            'pq_border_color' => '#000000',
            'pq_text_color' => '#000000',
        ];

        foreach (self::FIELDS as $key => $labels) {
            $defaults["pq_field_{$key}_ar"] = '';
            $defaults["pq_field_{$key}_en"] = '';
        }
        foreach (self::COLUMNS as $key => $column) {
            $defaults["pq_col_{$key}_show"] = true;
            $defaults["pq_col_{$key}_ar"] = '';
            $defaults["pq_col_{$key}_en"] = '';
        }
        foreach (self::TOTALS as $key => $labels) {
            $defaults["pq_total_{$key}_show"] = true;
            $defaults["pq_total_{$key}_ar"] = '';
            $defaults["pq_total_{$key}_en"] = '';
        }
        foreach (self::SIGNATURES as $key => $label) {
            $defaults["pq_sign_{$key}"] = '';
        }

        return $defaults;
    }
}
