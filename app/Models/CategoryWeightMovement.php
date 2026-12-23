<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * سجل تدقيقي لحركات رصيد الوزن المجمّع — نظير ItemMovement لكن على مستوى
 * (تصنيف×مستودع) بدل قطعة مفردة. المرحلة 1 فقط: الجدول والموديل بدون أي منطق
 * إنشاء حركات فعلي (يُضاف بمراحل الشراء/البيع اللاحقة).
 */
class CategoryWeightMovement extends Model
{
    use BelongsToWorkspace;

    /**
     * نظير ItemMovement::TYPE_LABELS — نفس أنواع الحركة الفعلية المُستخدَمة بمراحل
     * الشراء/البيع/المرتجعات (راجع PurchaseDocumentPostingService وSalesDocumentPostingService).
     * القيمة الثانية تحدد لون العرض (in = زيادة أخضر، out = نقصان أحمر).
     */
    public const TYPE_LABELS = [
        'opening_in' => ['رصيد افتتاحي — دخول للرصيد', 'in'],
        'purchase_in' => ['شراء — دخول للرصيد', 'in'],
        'offer_in' => ['سند عرض — استلام أمانة', 'in'],
        'sale_out' => ['بيع — خروج من الرصيد', 'out'],
        'sales_return_in' => ['مرتجع بيع — رجوع للرصيد', 'in'],
        'purchase_return_out' => ['مرتجع شراء — خروج من الرصيد', 'out'],
        'offer_return_out' => ['مرتجع سند عرض — خروج من الرصيد', 'out'],
        'offer_return_correction_in' => ['تصحيح مرتجع سند عرض — رجوع للرصيد', 'in'],
        'scrap_out' => ['إتلاف ذهب — تحويل إلى عيار 24 (خروج)', 'out'],
        'scrap_in' => ['إتلاف ذهب — دخول من عيار أقل', 'in'],
    ];

    protected $fillable = [
        'product_category_id', 'warehouse_id', 'movement_type', 'ref_type', 'ref_id', 'ref_no',
        'party_name', 'weight_g', 'cost_amount', 'created_by_employee_id', 'moved_at',
    ];

    protected function casts(): array
    {
        return [
            'weight_g' => 'decimal:3',
            'cost_amount' => 'decimal:2',
            'moved_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function createdByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function label(): string
    {
        return self::TYPE_LABELS[$this->movement_type][0] ?? $this->movement_type;
    }

    public function direction(): string
    {
        return self::TYPE_LABELS[$this->movement_type][1] ?? 'adjust';
    }

    /**
     * نظير ItemMovement::documentUrl() — نفس قيم ref_type الفعلية المُستخدَمة عند إنشاء
     * حركات الوزن بـPurchaseDocumentPostingService/SalesDocumentPostingService (تحقّقت
     * منها بفحص الكود مباشرة، لا تخمين): purchase_invoice, purchase_return, offer_voucher,
     * offer_return, sales_invoice, sales_return.
     */
    public function documentUrl(): ?string
    {
        if (! $this->ref_type || ! $this->ref_id) {
            return null;
        }

        return match ($this->ref_type) {
            'purchase_invoice' => route('purchase-invoices.show', $this->ref_id),
            'purchase_return' => route('purchase-returns.show', $this->ref_id),
            'offer_voucher' => route('offer-vouchers.show', $this->ref_id),
            'offer_return' => route('offer-returns.show', $this->ref_id),
            'sales_invoice' => route('sales-invoices.show', $this->ref_id),
            'sales_return' => route('sales-returns.show', $this->ref_id),
            'gold_scrap' => route('gold-scraps.show', $this->ref_id),
            default => null,
        };
    }
}
