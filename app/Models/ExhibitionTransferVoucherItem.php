<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExhibitionTransferVoucherItem extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['exhibition_transfer_voucher_id', 'exhibition_product_id', 'exhibition_price', 'declared_value'];

    protected function casts(): array
    {
        return [
            'exhibition_price' => 'decimal:2',
            'declared_value' => 'decimal:2',
        ];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(ExhibitionTransferVoucher::class, 'exhibition_transfer_voucher_id');
    }

    public function exhibitionProduct(): BelongsTo
    {
        return $this->belongsTo(ExhibitionProduct::class);
    }
}
