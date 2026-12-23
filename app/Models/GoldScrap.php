<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * إتلاف الذهب: تحويل وزن من عيار أقل إلى عيار 24 داخل مساحة «وزن» (راجع GoldScrapController).
 */
class GoldScrap extends Model
{
    use BelongsToWorkspace;

    public const TARGET_KARAT = 24;

    protected $fillable = [
        'scrap_no', 'scrap_date', 'warehouse_id', 'source_category_id', 'target_category_id', 'source_karat',
        'source_weight_g', 'target_weight_g', 'karat_diff_g', 'cost_amount', 'manufacturing_fee', 'fee_payment_type', 'fee_payment_voucher_id', 'fee_supplier_id', 'fee_journal_entry_id', 'notes', 'created_by_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'scrap_date' => 'date',
            'source_weight_g' => 'decimal:3',
            'target_weight_g' => 'decimal:3',
            'karat_diff_g' => 'decimal:3',
            'cost_amount' => 'decimal:2',
            'manufacturing_fee' => 'decimal:2',
        ];
    }

    /** الوزن المكافئ بعيار 24 = الوزن × العيار ÷ 24 (مقرّب لثلاث خانات). */
    public static function pureWeight(float $weightG, int $karat): float
    {
        return round($weightG * $karat / self::TARGET_KARAT, 3);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function sourceCategory(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'source_category_id');
    }

    public function targetCategory(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'target_category_id');
    }

    public function feePaymentVoucher(): BelongsTo
    {
        return $this->belongsTo(PaymentVoucher::class, 'fee_payment_voucher_id');
    }

    public function feeSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'fee_supplier_id');
    }

    public function createdByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('gold_scrap', 'GSC'), now()->year);
        $max = static::where('scrap_no', 'like', $prefix.'%')->max('scrap_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
