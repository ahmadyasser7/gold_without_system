<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** عقد إيجار فرع مؤجَّر — تسجيل فقط (لا قيود محاسبية). */
class ShopLease extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /** سقف أشهر الجدول لمنع عقود خاطئة التاريخ من توليد مئات الصفوف. */
    public const MAX_MONTHS = 120;

    protected $fillable = ['shop_branch_id', 'tenant_name', 'tenant_phone', 'monthly_rent', 'start_date', 'end_date', 'due_day', 'notes'];

    protected function casts(): array
    {
        return [
            'monthly_rent' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(ShopBranch::class, 'shop_branch_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ShopLeasePayment::class)->orderBy('due_date');
    }

    public function isActive(): bool
    {
        return $this->start_date->lte(today()) && $this->end_date->gte(today());
    }

    /**
     * يُنشئ دفعات الأشهر الناقصة (دفعة لكل شهر من البداية حتى النهاية، في يوم الاستحقاق)
     * ويحذف غير المسددة خارج المدة الجديدة، ويحدّث مبلغ غير المسددة. المسددة لا تُمس.
     */
    public function syncPayments(): void
    {
        $due = [];
        $cursor = Carbon::parse($this->start_date)->startOfMonth();
        $end = Carbon::parse($this->end_date);

        for ($i = 0; $i < self::MAX_MONTHS && $cursor->lte($end); $i++, $cursor->addMonthNoOverflow()) {
            $day = min((int) $this->due_day, $cursor->daysInMonth);
            $due[] = $cursor->copy()->day($day)->toDateString();
        }

        $existing = $this->payments()->get()->keyBy(fn ($p) => $p->due_date->toDateString());

        foreach ($existing as $date => $payment) {
            if (! in_array($date, $due, true) && ! $payment->paid_at) {
                $payment->delete();
            } elseif (! $payment->paid_at) {
                $payment->update(['amount' => $this->monthly_rent]);
            }
        }

        foreach ($due as $date) {
            if (! $existing->has($date)) {
                $this->payments()->create(['due_date' => $date, 'amount' => $this->monthly_rent]);
            }
        }
    }
}
