<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExhibitionCustomer extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['exhibition_id', 'customer_id', 'name', 'phone', 'notes'];

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    /**
     * ربط اختياري بعميل حقيقي بالنظام — لو موجود، تُرحَّل مبيعات المعرض لهذا العميل
     * على حسابه الحقيقي (ذمم مدينة)، بدل حساب "عملاء المعارض" العام بالمعرض.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(ExhibitionSale::class);
    }
}
