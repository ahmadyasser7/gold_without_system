<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class DailyClosingCashSnapshot extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'daily_closing_id', 'cash_account_id', 'opening_balance', 'total_in',
        'total_out', 'expected_closing_balance', 'counted_balance', 'variance',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'total_in' => 'decimal:2',
            'total_out' => 'decimal:2',
            'expected_closing_balance' => 'decimal:2',
            'counted_balance' => 'decimal:2',
            'variance' => 'decimal:2',
        ];
    }

    public function dailyClosing(): BelongsTo
    {
        return $this->belongsTo(DailyClosing::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }
}
