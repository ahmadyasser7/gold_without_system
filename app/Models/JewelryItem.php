<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class JewelryItem extends Model
{
    use BelongsToWorkspace;

    public const PAYOUT_STATUS_LABELS = [
        'unpaid' => 'غير مسدد',
        'partial' => 'مسدد جزئيًا',
        'paid' => 'مسدد',
    ];

    /** الجداول التي وجود صف بها لقطعة = أثر لاحق يمنع تعديلها من مستند منشأها. */
    private const DOWNSTREAM_DOCUMENT_TABLES = [
        'sales_invoice_lines' => 'فاتورة بيع',
        'sales_return_lines' => 'مرتجع بيع',
        'purchase_return_lines' => 'مرتجع شراء',
        'quotation_lines' => 'سند أمانة',
        'quotation_return_lines' => 'مرتجع سند أمانة',
        'offer_return_lines' => 'مرتجع سند عرض',
        'customer_payout_lines' => 'سند صرف عميل',
        'stocktake_lines' => 'جرد',
        'store_reservation_lines' => 'حجز متجر إلكتروني',
        'customer_reservations' => 'حجز عربون عميل',
        'exhibition_products' => 'معرض',
    ];

    public const STATUS_LABELS = [
        'in_stock' => 'متوفرة بالمخزون',
        'reserved' => 'محجوزة',
        'in_exhibition' => 'منقولة لمعرض',
        'sold' => 'مباعة',
        'returned' => 'مُرجعة',
        'purchase_return' => 'مُرجعة لمورد الشراء',
        'damaged' => 'تالفة',
        'missing' => 'مفقودة',
        'store_reserved' => 'محجوزة (متجر إلكتروني)',
    ];

    protected $fillable = [
        'item_code',
        'category_id',
        'name',
        'extra_number',
        'model_number',
        'warehouse_id',
        'customer_id',
        'purchase_invoice_line_id',
        'offer_voucher_line_id',
        'exhibition_product_id',
        'karat',
        'purity',
        'color',
        'weight_g',
        'cost',
        'additional_cost',
        'sell_price',
        'card_price',
        'status',
        'condition',
        'payout_status',
        'show_in_store',
        'is_featured',
        'is_private',
        'description',
        'image',
    ];

    protected function casts(): array
    {
        return [
            'weight_g' => 'decimal:3',
            'cost' => 'decimal:2',
            'additional_cost' => 'decimal:2',
            'sell_price' => 'decimal:2',
            'card_price' => 'decimal:2',
            'show_in_store' => 'boolean',
            'is_featured' => 'boolean',
            'is_private' => 'boolean',
        ];
    }

    protected function totalCost(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->cost + (float) $this->additional_cost, 2));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function purchaseInvoiceLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoiceLine::class);
    }

    /** العميل صاحب القطعة مباشرة (قطع قديمة بلا سند عرض). */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function offerVoucherLine(): BelongsTo
    {
        return $this->belongsTo(OfferVoucherLine::class);
    }

    public function customerPayoutLines(): HasMany
    {
        return $this->hasMany(CustomerPayoutLine::class);
    }

    public function hasPostedCustomerPayoutPayments(): bool
    {
        return $this->customerPayoutLines()
            ->whereHas('customerPayout.postedPayments')
            ->exists();
    }

    public function variantValues(): HasMany
    {
        return $this->hasMany(ItemVariantValue::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(JewelryItemImage::class)->orderBy('sort_order');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(ItemMovement::class)->latest('moved_at')->latest('id');
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(StoreSyncLog::class)->latest();
    }

    public function latestSyncLog(): HasOne
    {
        return $this->hasOne(StoreSyncLog::class)->latestOfMany();
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function payoutStatusLabel(): string
    {
        return self::PAYOUT_STATUS_LABELS[$this->payout_status] ?? '—';
    }

    public function variantsSummary(): string
    {
        return $this->variantValues
            ->filter(fn ($v) => optional($v->definition)->name)
            ->map(fn ($v) => $v->definition->name.': '.$v->value.($v->definition->unit ? ' '.$v->definition->unit : ''))
            ->implode('، ') ?: '—';
    }

    /**
     * توليد item_code تلقائيًا: {رمز المستودع}{رمز التصنيف}{تسلسل عام 6 خانات، مشترك بين كل الأصناف}.
     *
     * التسلسل يُشتق من **أكبر تسلسل موجود فعلًا + 1** لا من count()+1: حذف قطعة كان يُنقص العدّاد
     * فيعيد إصدار كود مستعمل سابقًا (يصطدم بقيد التفرد، أو يعيد استخدام كود قطعة محذوفة بسجلاتها).
     * الحلقة بعدها تغطي أي تصادم متبقٍ (بادئات متداخلة أو أكواد مُدخلة يدويًا).
     */
    public static function nextCode(ProductCategory $category, Warehouse $warehouse): string
    {
        if (! $warehouse->code) {
            throw new \InvalidArgumentException("المستودع \"{$warehouse->name}\" ما له رمز — حدده أولاً من صفحة المستودعات.");
        }

        $sequence = static::maxCodeSequence() + 1;

        do {
            $code = sprintf('%s%s%06d', $warehouse->code, $category->code_prefix, $sequence);
            $sequence++;
        } while (static::where('item_code', $code)->exists());

        return $code;
    }

    /**
     * أكبر تسلسل رقمي (آخر 6 خانات) بأكواد قطع مساحة العمل الحالية (النطاق العام BelongsToWorkspace).
     * بـSQL لا بجلب كل الأكواد للذاكرة لأن الدالة تُستدعى مرة لكل سطر بفاتورة قد تحمل مئات القطع.
     */
    private static function maxCodeSequence(): int
    {
        $query = static::query();
        $expression = $query->getConnection()->getDriverName() === 'mysql'
            ? 'MAX(CAST(RIGHT(item_code, 6) AS UNSIGNED))'
            : 'MAX(CAST(substr(item_code, -6) AS INTEGER))';

        return (int) $query->selectRaw($expression.' as seq')->value('seq');
    }

    /**
     * سبب منع تعديل/حذف القطعة من مستندها الأصلي، أو null لو ما زالت «بكرًا» بالمخزون بلا
     * أي أثر لاحق. أي صف بأي مستند لاحق (بيع، مرتجع، أمانة، صرف مستحق، جرد، حجز، معرض) أو
     * أي حركة مخزون غير حركة الدخول الأصلية لفاتورتها = القطعة صار لها تاريخ لا يجوز دهسه.
     */
    public function downstreamActivityReason(): ?string
    {
        if ($this->status !== 'in_stock') {
            return 'القطعة لم تعد بالمخزون (الحالة الحالية: '.$this->statusLabel().').';
        }

        // `unpaid` هي الحالة الطبيعية لقطعة أمانة لحظة ترحيل سندها (لا أثر لاحق)، بعكس
        // `partial`/`paid` اللي تعني أن تسديد مستحقها بدأ فعلًا. قطع الشراء payout_status
        // فيها null دائمًا، فالسلوك عندها لم يتغيّر.
        if ($this->payout_status !== null && $this->payout_status !== 'unpaid') {
            return 'بدأ تسديد مستحق القطعة لصاحبها (الحالة: '.$this->payoutStatusLabel().').';
        }

        foreach (self::DOWNSTREAM_DOCUMENT_TABLES as $table => $label) {
            if (self::downstreamDocumentQuery($table)->where('jewelry_item_id', $this->id)->exists()) {
                return 'القطعة مستخدمة في '.$label.'.';
            }
        }

        // حركات المخزون: حركة الدخول الأصلية لمستند منشأ القطعة (وأي حركة تصحيح لنفس المستند)
        // ملك ذلك المستند، وأي حركة غيرها تعني أن القطعة تحركت بمستند آخر. القطعة تنشأ إما من
        // سطر فاتورة شراء أو من سطر سند عرض — بلا مصدر معروف تُعتبر كل حركاتها أجنبية.
        [$ownRefType, $ownRefId, $ownMovementTypes] = $this->originDocumentReference();

        $foreignMovements = ItemMovement::where('jewelry_item_id', $this->id)
            ->when($ownRefId, fn ($query) => $query->whereNot(
                fn ($own) => $own->where('ref_type', $ownRefType)
                    ->where('ref_id', $ownRefId)
                    ->whereIn('movement_type', $ownMovementTypes)
            ))
            ->exists();

        return $foreignMovements ? 'القطعة لها حركة مخزون بمستند آخر.' : null;
    }

    /**
     * أسباب منع التعديل لمجموعة قطع دفعة واحدة — استعلام واحد لكل جدول بـwhereIn بدل
     * `downstreamActivityReason()` لكل سطر (12 استعلامًا للسطر الواحد: سند بـ150 سطرًا كان
     * يعني ~1800 استعلام على فتح صفحة التصحيح). تُستخدم بالواجهات فقط؛ الإنفاذ يبقى بالدالة
     * الفردية داخل الخدمة. الاثنتان تقرآن **نفس** `DOWNSTREAM_DOCUMENT_TABLES` و`downstreamDocumentQuery()`
     * فلا يقدران يختلفان على مجموعة الجداول ولا على استثناء السندات الملغاة.
     *
     * @param  \Illuminate\Support\Collection<int, int>|array<int, int>  $itemIds
     * @return array<int, string>  [jewelry_item_id => السبب]
     */
    public static function downstreamActivityReasonsFor($itemIds): array
    {
        $ids = collect($itemIds)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $reasons = [];

        foreach (static::whereKey($ids)->get(['id', 'status', 'payout_status']) as $item) {
            if ($item->status !== 'in_stock') {
                $reasons[$item->id] = 'القطعة لم تعد بالمخزون (الحالة الحالية: '.$item->statusLabel().').';
            } elseif ($item->payout_status !== null && $item->payout_status !== 'unpaid') {
                $reasons[$item->id] = 'بدأ تسديد مستحق القطعة لصاحبها (الحالة: '.$item->payoutStatusLabel().').';
            }
        }

        foreach (self::DOWNSTREAM_DOCUMENT_TABLES as $table => $label) {
            $hits = self::downstreamDocumentQuery($table)
                ->whereIn('jewelry_item_id', $ids)
                ->distinct()
                ->pluck('jewelry_item_id');

            foreach ($hits as $itemId) {
                $reasons[(int) $itemId] ??= 'القطعة مستخدمة في '.$label.'.';
            }
        }

        // الحركات الأجنبية تحتاج مستند منشأ كل قطعة، فتُحسب بعلاقات محمّلة مسبقًا لا بصف صف.
        $origins = static::whereKey($ids)
            ->with(['purchaseInvoiceLine:id,purchase_invoice_id', 'offerVoucherLine:id,offer_voucher_id'])
            ->get();
        $movements = ItemMovement::whereIn('jewelry_item_id', $ids)
            ->get(['jewelry_item_id', 'movement_type', 'ref_type', 'ref_id'])
            ->groupBy('jewelry_item_id');

        foreach ($origins as $item) {
            if (isset($reasons[$item->id])) {
                continue;
            }

            [$ownRefType, $ownRefId, $ownMovementTypes] = $item->originDocumentReference();

            $foreign = ($movements[$item->id] ?? collect())->contains(
                fn ($movement) => $ownRefId === null
                    || $movement->ref_type !== $ownRefType
                    || (int) $movement->ref_id !== (int) $ownRefId
                    || ! in_array($movement->movement_type, $ownMovementTypes, true),
            );

            if ($foreign) {
                $reasons[$item->id] = 'القطعة لها حركة مخزون بمستند آخر.';
            }
        }

        return $reasons;
    }

    /**
     * استعلام الجدول اللاحق. سند الصرف الملغى لا يُحتسب أثرًا — يجب أن يبقى هذا الاستثناء
     * متطابقًا مع حارس نسبة الربح بـPurchaseDocumentPostingService، وإلا صار لنفس الواقعة
     * معياران متعارضان.
     */
    private static function downstreamDocumentQuery(string $table): \Illuminate\Database\Query\Builder
    {
        $query = DB::table($table);

        if ($table === 'customer_payout_lines') {
            $query->whereExists(fn ($sub) => $sub->from('customer_payouts')
                ->whereColumn('customer_payouts.id', 'customer_payout_lines.customer_payout_id')
                ->where('customer_payouts.status', '!=', 'canceled'));
        }

        return $query;
    }

    /**
     * مستند منشأ القطعة وحركاته المملوكة له: [ref_type, ref_id, movement_types].
     *
     * @return array{0: ?string, 1: ?int, 2: array<int, string>}
     */
    private function originDocumentReference(): array
    {
        if ($this->purchase_invoice_line_id !== null) {
            return ['purchase_invoice', $this->purchaseInvoiceLine?->purchase_invoice_id, ['purchase_in', 'purchase_edit']];
        }

        if ($this->offer_voucher_line_id !== null) {
            return ['offer_voucher', $this->offerVoucherLine?->offer_voucher_id, ['offer_in', 'offer_edit']];
        }

        return [null, null, []];
    }
}
