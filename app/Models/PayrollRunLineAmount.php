<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollRunLineAmount extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['payroll_run_line_id', 'payroll_run_column_id', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(PayrollRunColumn::class, 'payroll_run_column_id');
    }
}
