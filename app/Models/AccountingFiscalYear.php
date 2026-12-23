<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class AccountingFiscalYear extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['name', 'starts_on', 'ends_on', 'status', 'closed_by_employee_id', 'closed_at'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function periods(): HasMany
    {
        return $this->hasMany(AccountingPeriod::class, 'fiscal_year_id');
    }

    /**
     * يضمن وجود سنة مالية بالتقويم الميلادي + 12 فترة شهرية للتاريخ المُعطى.
     */
    public static function ensureForDate(\DateTimeInterface $date): AccountingFiscalYear
    {
        $year = (int) $date->format('Y');

        $fiscalYear = static::firstOrCreate(
            ['name' => (string) $year],
            ['starts_on' => "{$year}-01-01", 'ends_on' => "{$year}-12-31", 'status' => 'open']
        );

        if ($fiscalYear->periods()->count() === 0) {
            for ($month = 1; $month <= 12; $month++) {
                $start = \Carbon\Carbon::create($year, $month, 1);
                $fiscalYear->periods()->create([
                    'name' => $start->translatedFormat('F Y'),
                    'starts_on' => $start->toDateString(),
                    'ends_on' => $start->copy()->endOfMonth()->toDateString(),
                    'status' => 'open',
                ]);
            }
        }

        return $fiscalYear;
    }
}
