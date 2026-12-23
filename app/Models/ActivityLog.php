<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    use BelongsToWorkspace;

    const UPDATED_AT = null;

    protected $fillable = [
        'employee_id', 'action', 'subject_type', 'subject_id', 'description', 'properties', 'ip_address',
    ];

    public const ACTION_LABELS = [
        'created' => 'إنشاء',
        'updated' => 'تعديل',
        'deleted' => 'حذف',
        'login' => 'تسجيل دخول',
        'logout' => 'تسجيل خروج',
        'excel_import' => 'استيراد إكسل',
        'journal_correction' => 'تصحيح قيد',
        'journal_cancellation' => 'إلغاء قيد',
        'document_entry_rebuild' => 'إعادة بناء قيد المستند',
        'purchase_invoice_correction' => 'تصحيح فاتورة شراء مرحّلة',
        'offer_voucher_correction' => 'تصحيح سند عرض مرحّل',
        'purchase_return_correction' => 'تصحيح مرتجع شراء مرحّل',
        'offer_return_correction' => 'تصحيح مرتجع سند عرض مرحّل',
        'document_edit' => 'تعديل المستند (أسطر وحجز)',
    ];

    public const MODEL_LABELS = [
        Customer::class => 'عميل',
        Supplier::class => 'مورد',
        JewelryItem::class => 'قطعة',
        ProductCategory::class => 'تصنيف',
        Warehouse::class => 'مستودع',
        Employee::class => 'موظف',
        PurchaseInvoice::class => 'فاتورة شراء',
        PurchaseReturn::class => 'مرتجع شراء',
        OfferVoucher::class => 'سند عرض',
        OfferReturn::class => 'مرتجع سند عرض',
        Quotation::class => 'سند أمانة',
        QuotationReturn::class => 'مرتجع سند أمانة',
        PriceQuote::class => 'عرض سعر',
        PriceQuoteReturn::class => 'مرتجع عرض سعر',
        SalesInvoice::class => 'فاتورة بيع',
        SalesReturn::class => 'مرتجع بيع',
        Exhibition::class => 'معرض',
        ExhibitionSupplier::class => 'مورد معرض',
        ExhibitionSale::class => 'بيع معرض',
        ExhibitionReturn::class => 'مرتجع معرض',
        ExhibitionExpense::class => 'مصروف معرض',
        ExhibitionExpensePayment::class => 'دفعة مصروف معرض',
        ExhibitionProductReturnGroup::class => 'مرتجع جماعي (معرض)',
        ExhibitionClosingReport::class => 'تقرير إقفال معرض',
        AccountingJournalEntry::class => 'قيد محاسبي',
        AccountingAccount::class => 'حساب محاسبي',
        AccountingCostCenter::class => 'مركز تكلفة',
        CashAccount::class => 'صندوق',
        CashTransfer::class => 'تحويل بين الصناديق',
        ReceiptVoucher::class => 'سند قبض',
        PaymentVoucher::class => 'سند صرف',
        CustomerPayout::class => 'سند صرف عميل',
        CustomerPayoutPayment::class => 'دفعة سند صرف عميل',
        OpeningEntry::class => 'قيد افتتاحي',
        Stocktake::class => 'جرد',
        ProductVariantDefinition::class => 'تعريف متغير',
        VariantPrice::class => 'سعر متغير',
        PrintTemplate::class => 'قالب طباعة',
        Setting::class => 'إعدادات النظام',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }

    public function subjectLabel(): ?string
    {
        return $this->subject_type ? (self::MODEL_LABELS[$this->subject_type] ?? class_basename($this->subject_type)) : null;
    }
}
