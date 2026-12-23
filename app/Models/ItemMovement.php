<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class ItemMovement extends Model
{
    use BelongsToWorkspace;

    public const TYPE_LABELS = [
        'purchase_in' => ['شراء — دخول للمخزون', 'in'],
        'purchase_edit' => ['تصحيح فاتورة شراء — تحديث التكلفة/المستودع', 'adjust'],
        'offer_in' => ['سند عرض — دخول للمخزون', 'in'],
        'offer_edit' => ['تصحيح سند عرض — تحديث التكلفة/المستودع', 'adjust'],
        'purchase_return' => ['مرتجع شراء — خروج من المخزون', 'out'],
        'offer_return' => ['مرتجع سند عرض — خروج من المخزون', 'return'],
        'offer_return_correction' => ['تصحيح مرتجع سند عرض — رجوع للمخزون', 'in'],
        'payout' => ['تسديد استحقاق الدفع', 'adjust'],
        'missing' => ['جرد — قطعة مفقودة', 'out'],
        'restored' => ['إرجاع من مفقودة لمتوفرة', 'in'],
        'reserved' => ['حجز بسند أمانة', 'adjust'],
        'released' => ['إلغاء حجز — رجوع لمتوفرة', 'in'],
        'sale_out' => ['بيع — خروج من المخزون', 'out'],
        'sales_return' => ['مرتجع بيع — رجوع للمخزون', 'in'],
        'to_exhibition' => ['نقل لمعرض', 'out'],
        'from_exhibition' => ['رجوع من معرض للمخزون', 'in'],
        'exhibition_sale_out' => ['بيع بمعرض — خروج من المخزون', 'out'],
        'exhibition_return_in' => ['مرتجع بمعرض — رجوع للمخزون الرئيسي', 'in'],
        'store_reserved' => ['حجز من المتجر الإلكتروني', 'adjust'],
        'store_released' => ['تحرير حجز المتجر — رجوع لمتوفرة', 'in'],
    ];

    protected $fillable = [
        'jewelry_item_id', 'movement_type', 'ref_type', 'ref_id', 'ref_no',
        'party_name', 'amount', 'note', 'created_by_employee_id', 'moved_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'moved_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class, 'jewelry_item_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function label(): string
    {
        return self::TYPE_LABELS[$this->movement_type][0] ?? $this->movement_type;
    }

    public function category(): string
    {
        return self::TYPE_LABELS[$this->movement_type][1] ?? 'adjust';
    }

    public function documentUrl(): ?string
    {
        if (! $this->ref_type || ! $this->ref_id) {
            return null;
        }

        return match ($this->ref_type) {
            'purchase_invoice' => route('purchase-invoices.show', $this->ref_id),
            'offer_voucher' => route('offer-vouchers.show', $this->ref_id),
            'purchase_return' => route('purchase-returns.show', $this->ref_id),
            'offer_return' => route('offer-returns.show', $this->ref_id),
            'customer_payout' => route('customer-payouts.show', $this->ref_id),
            'payment_voucher' => route('accounting.payment-vouchers.show', $this->ref_id),
            'stocktake' => route('stocktakes.show', $this->ref_id),
            'quotation' => route('quotations.show', $this->ref_id),
            'quotation_return' => route('quotations.show', $this->ref_id),
            'sales_invoice' => route('sales-invoices.show', $this->ref_id),
            'sales_return' => route('sales-returns.show', $this->ref_id),
            'exhibition' => route('exhibitions.show', $this->ref_id),
            'exhibition_sale' => route('exhibition-sales.show', $this->ref_id),
            'exhibition_return' => route('exhibition-returns.show', $this->ref_id),
            'store_reservation' => route('ecommerce.index', ['tab' => 'reservations', 'reservation' => $this->ref_id]),
            default => null,
        };
    }
}
