<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Validation\ValidationException;

class Exhibition extends Model
{
    use BelongsToWorkspace;

    private const LINKED_ACCOUNT_EXPECTATIONS = [
        'revenue_account_id' => ['type' => 'revenue', 'normal_balance' => 'credit'],
        'cost_of_sales_account_id' => ['type' => 'cost_of_sales', 'normal_balance' => 'debit'],
        'external_supplier_payable_account_id' => ['type' => 'liability', 'normal_balance' => 'credit'],
        'customer_receivable_account_id' => ['type' => 'asset', 'normal_balance' => 'debit'],
    ];

    protected static function booted(): void
    {
        static::saving(function (Exhibition $exhibition) {
            foreach (self::LINKED_ACCOUNT_EXPECTATIONS as $field => $expected) {
                if ($exhibition->{$field}) {
                    $exhibition->validateLinkedAccount($field, $expected['type'], $expected['normal_balance']);
                }
            }
        });
    }

    private function validateLinkedAccount(string $field, string $expectedType, string $expectedNormalBalance): void
    {
        $account = AccountingAccount::find($this->{$field});

        if (! $account || ! $account->canAcceptPostings()) {
            throw ValidationException::withMessages([$field => 'الحساب المختار غير صالح للترحيل عليه.']);
        }

        if ($account->account_type !== $expectedType || $account->normal_balance !== $expectedNormalBalance) {
            throw ValidationException::withMessages([$field => 'الحساب المختار لا يطابق نوع/طبيعة الحقل المطلوب.']);
        }
    }

    public const STATUS_LABELS = [
        'draft' => 'إعداد',
        'active' => 'نشط',
        'closed' => 'مُقفل',
        'archived' => 'مؤرشف',
    ];

    private const CITY_CODES = [
        'الرياض' => 'RYD',
        'جدة' => 'JED',
        'الدمام' => 'DMM',
        'الخبر' => 'KHO',
        'مكة المكرمة' => 'MKH',
        'مكة' => 'MKH',
        'المدينة المنورة' => 'MED',
        'المدينة' => 'MED',
        'الطائف' => 'TAF',
        'تبوك' => 'TBK',
        'أبها' => 'ABH',
        'بريدة' => 'QAS',
        'حائل' => 'HAI',
        'جازان' => 'JAZ',
        'نجران' => 'NJR',
    ];

    protected $fillable = [
        'code', 'name', 'location', 'city', 'organizer_name',
        'start_date', 'end_date', 'status', 'created_by_employee_id', 'closed_at',
        'revenue_account_id', 'cost_of_sales_account_id', 'external_supplier_payable_account_id',
        'customer_receivable_account_id', 'sale_template_id', 'return_template_id',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(ExhibitionProduct::class);
    }

    public function transferVouchers(): HasMany
    {
        return $this->hasMany(ExhibitionTransferVoucher::class);
    }

    public function suppliers(): HasMany
    {
        return $this->hasMany(ExhibitionSupplier::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(ExhibitionCustomer::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(ExhibitionSale::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ExhibitionExpense::class);
    }

    public function letters(): HasMany
    {
        return $this->hasMany(ExhibitionLetter::class);
    }

    public function costCenter(): HasOne
    {
        return $this->hasOne(AccountingCostCenter::class);
    }

    public function cashAccount(): HasOne
    {
        return $this->hasOne(CashAccount::class);
    }

    public function closingReport(): HasOne
    {
        return $this->hasOne(ExhibitionClosingReport::class);
    }

    public function revenueAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'revenue_account_id');
    }

    public function costOfSalesAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'cost_of_sales_account_id');
    }

    public function externalSupplierPayableAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'external_supplier_payable_account_id');
    }

    public function customerReceivableAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'customer_receivable_account_id');
    }

    public function saleTemplate(): BelongsTo
    {
        return $this->belongsTo(PrintTemplate::class, 'sale_template_id');
    }

    public function relativeStatusLabel(): string
    {
        $now = now();

        if ($this->status === 'active') {
            $daysLeft = (int) ceil($now->diffInSeconds($this->end_date->copy()->endOfDay(), false) / 86400);

            return $daysLeft <= 0 ? 'آخر يوم' : "متبقٍ {$daysLeft} يوم";
        }

        if ($this->status === 'draft') {
            $daysUntil = (int) ceil($now->diffInSeconds($this->start_date->copy()->startOfDay(), false) / 86400);

            return $daysUntil <= 0 ? 'موعد البدء تجاوز اليوم' : "يبدأ خلال {$daysUntil} يوم";
        }

        // status يُضبط يدويًا وقد لا يطابق تاريخ الانتهاء الفعلي (إقفال مبكر مثلاً) — abs() يمنع ظهور رقم سالب.
        $daysSince = abs((int) floor($this->end_date->copy()->endOfDay()->diffInSeconds($now, false) / 86400));

        if ($this->status === 'closed') {
            return "أُقفل قبل {$daysSince} يوم";
        }

        $monthsSince = max(1, (int) round($daysSince / 30));

        return "انتهى قبل {$monthsSince} شهر تقريبًا";
    }

    public function returnTemplate(): BelongsTo
    {
        return $this->belongsTo(PrintTemplate::class, 'return_template_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public static function nextCode(?string $city): string
    {
        $prefix = Setting::documentPrefix('exhibition', 'EXH');
        $cityCode = self::CITY_CODES[trim((string) $city)] ?? 'GEN';
        $year = now()->format('y');
        $count = static::where('code', 'like', "{$prefix}-{$cityCode}-{$year}-%")->count();

        return sprintf('%s-%s-%s-%04d', $prefix, $cityCode, $year, $count + 1);
    }
}
