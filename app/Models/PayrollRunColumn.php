<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRunColumn extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['payroll_run_id', 'name', 'kind', 'accounting_account_id', 'sort'];

    public function isAddition(): bool
    {
        return $this->kind === 'addition';
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'accounting_account_id');
    }

    public function amounts(): HasMany
    {
        return $this->hasMany(PayrollRunLineAmount::class);
    }
}
