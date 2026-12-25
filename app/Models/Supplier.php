<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\BelongsToWorkspace;

class Supplier extends Model
{
    use SoftDeletes, BelongsToWorkspace;

    protected $fillable = [
        'number',
        'accounting_account_id',
        'name',
        'phone',
        'email',
        'address',
        'commercial_register',
        'tax_number',
        'notes',
        'payment_days', 'preferred_payment_method', 'iban',
        'building_no', 'street', 'district', 'city', 'postal_code', 'additional_no', 'short_address', 'country',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Supplier $supplier) {
            if (empty($supplier->number)) {
                $supplier->number = (static::withTrashed()->max('number') ?? 0) + 1;
            }
        });

        static::created(function (Supplier $supplier) {
            // مثل العميل: بلا مجموعة 2201 (مساحة بلا شجرة حسابات أو وزن بدون مخزون) لا يُولَّد حساب الآن — يُولَّد عند أول حركة محاسبية.
            $group = \App\Models\AccountingAccount::query()->where('code', '2201');
            if ($supplier->workspace_id) {
                $group->withoutGlobalScopes()->where('workspace_id', $supplier->workspace_id);
            }
            if (! $group->exists()) {
                return;
            }

            app(\App\Services\PartyAccountProvisioningService::class)->supplierAccountId($supplier);
        });
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentComment::class, 'document', 'document_type', 'document_id')->latest();
    }

    public function accountingAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class);
    }
}
