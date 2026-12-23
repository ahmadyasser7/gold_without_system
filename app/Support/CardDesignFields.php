<?php

namespace App\Support;

use App\Models\JewelryItem;
use App\Models\ProductVariantDefinition;
use Illuminate\Support\Collection;

/**
 * الحقول اللي يقدر مصمم الكرت يسحبها على البطاقة — قائمة ثابتة من حقول القطعة (JewelryItem)
 * + حقول ديناميكية واحد لكل تعريف متغير نشط (variant_definitions)، لأن alalmaiah يمثّل خصائص
 * القطعة المتغيّرة (لون، نقاء، وزن حجر...) كنظام EAV مرن، مو أعمدة ثابتة زي jewellery system.
 */
class CardDesignFields
{
    public const FIXED_FIELDS = [
        'item_code' => 'كود القطعة',
        'model_number' => 'رقم الموديل',
        'extra_number' => 'الرقم الإضافي',
        'name' => 'اسم القطعة',
        'category_name' => 'التصنيف',
        'warehouse_name' => 'المستودع',
        'karat' => 'العيار',
        'weight_g' => 'الوزن (جم)',
        'cost' => 'التكلفة',
        'additional_cost' => 'تكلفة إضافية',
        'sell_price' => 'سعر البيع',
        'card_price' => 'سعر الكرت',
        'condition' => 'الحالة',
        'description' => 'الوصف',
        'party_account_number' => 'رقم حساب العميل/المورد',
        'party_number_with_extra' => 'رقم حساب العميل/المورد / الرقم الإضافي',
    ];

    /**
     * الحقول الوحيدة المسموح ربطها بعنصر باركود/QR — معرّفات فريدة بس، عشان ما تُطبع قيمة
     * غير مناسبة (وصف طويل مثلًا) كباركود.
     */
    public const IDENTIFIER_FIELDS = ['item_code', 'model_number', 'extra_number'];

    private const CONDITION_LABELS = ['new' => 'جديد', 'used' => 'مستعمل'];

    /**
     * @return array<int, array{key:string, label:string}>
     */
    public static function all(Collection $variantDefinitions): array
    {
        $fields = collect(self::FIXED_FIELDS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values();

        $variantFields = $variantDefinitions->map(fn ($def) => [
            'key' => 'variant:'.$def->id,
            'label' => 'متغير: '.$def->name,
        ]);

        return $fields->concat($variantFields)->all();
    }

    /**
     * @return array<string, string>
     */
    public static function valuesFor(JewelryItem $item, ?Collection $variantDefinitions = null): array
    {
        $item->loadMissing(
            'category', 'warehouse', 'variantValues.definition',
            'purchaseInvoiceLine.purchaseInvoice.customer.payableAccountingAccount',
            'purchaseInvoiceLine.purchaseInvoice.customer.accountingAccount',
            'purchaseInvoiceLine.purchaseInvoice.supplier.accountingAccount',
            'offerVoucherLine.offerVoucher.customer.payableAccountingAccount',
            'offerVoucherLine.offerVoucher.customer.accountingAccount',
            'offerVoucherLine.offerVoucher.supplier.accountingAccount',
        );

        $values = [
            'item_code' => (string) $item->item_code,
            'model_number' => (string) $item->model_number,
            'extra_number' => (string) $item->extra_number,
            'name' => (string) $item->name,
            'category_name' => (string) optional($item->category)->name,
            'warehouse_name' => (string) optional($item->warehouse)->name,
            'karat' => (string) $item->karat,
            'weight_g' => $item->weight_g !== null ? number_format((float) $item->weight_g, 3) : '',
            'cost' => $item->cost !== null ? number_format((float) $item->cost, 0) : '',
            'additional_cost' => $item->additional_cost !== null ? number_format((float) $item->additional_cost, 0) : '',
            'sell_price' => $item->sell_price !== null ? number_format((float) $item->sell_price, 0) : '',
            'card_price' => $item->card_price !== null ? number_format((float) $item->card_price, 0) : '',
            'condition' => self::CONDITION_LABELS[$item->condition] ?? (string) $item->condition,
            'description' => (string) $item->description,
            'party_account_number' => self::resolvePartyAccountNumber($item),
            'party_number_with_extra' => self::resolvePartyNumberWithExtra($item),
        ];

        // Zero weights may have no saved value row; they must still print with their prefix.
        $variantDefinitions ??= ProductVariantDefinition::all();
        foreach ($variantDefinitions as $definition) {
            if ($definition->value_type === 'number') {
                $values['variant:'.$definition->id] = '0';
            }
        }

        foreach ($item->variantValues as $variantValue) {
            $key = 'variant:'.$variantValue->variant_definition_id;
            $value = (string) $variantValue->value;
            $values[$key] = $value !== '' ? $value : ($values[$key] ?? '');
        }

        return $values;
    }

    /**
     * رقم حساب مالك القطعة الأصلي (عميل أو مورد) — يتوفر فقط لو القطعة جاية من فاتورة شراء
     * أو سند عرض/أمانة مرتبط بطرف. الحساب نفسه يُنشأ كسولًا (lazy) أول مرة يُحتاج له فعليًا
     * (`PartyAccountProvisioningService`)، فقد يكون غير موجود بعد حتى لو الطرف نفسه معروف.
     */
    private static function resolvePartyAccountNumber(JewelryItem $item): string
    {
        return (string) optional(self::resolvePartyAccount($item))->code;
    }

    /**
     * Combines the customer/supplier chart-of-accounts code and the item's
     * extra number into one printable value. Empty parts are omitted cleanly.
     */
    private static function resolvePartyNumberWithExtra(JewelryItem $item): string
    {
        $partyNumber = (string) optional(self::resolvePartyAccount($item))->code;
        $extraNumber = (string) ($item->extra_number ?? '');

        return collect([$partyNumber, $extraNumber])
            ->filter(fn (string $value) => $value !== '')
            ->implode(' / ');
    }

    private static function resolveParty(JewelryItem $item): mixed
    {
        return optional($item->purchaseInvoiceLine?->purchaseInvoice)->customer
            ?? optional($item->purchaseInvoiceLine?->purchaseInvoice)->supplier
            ?? optional($item->offerVoucherLine?->offerVoucher)->customer
            ?? optional($item->offerVoucherLine?->offerVoucher)->supplier;
    }

    private static function resolvePartyAccount(JewelryItem $item): mixed
    {
        $party = self::resolveParty($item);

        return $party instanceof \App\Models\Customer
            ? ($party->payableAccountingAccount ?? $party->accountingAccount)
            : $party?->accountingAccount;
    }
}
