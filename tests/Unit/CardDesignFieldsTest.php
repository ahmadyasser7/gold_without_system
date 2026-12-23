<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\CardDesign;
use App\Models\AccountingAccount;
use App\Models\JewelryItem;
use App\Models\ItemVariantValue;
use App\Models\ProductVariantDefinition;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Support\CardDesignFields;
use App\Services\ZplLabelGenerator;
use Illuminate\Support\Collection;
use Tests\TestCase;

class CardDesignFieldsTest extends TestCase
{
    public function test_card_amounts_have_no_halalas_while_weight_keeps_its_precision(): void
    {
        $item = new JewelryItem(['cost' => 1200.25, 'additional_cost' => 0, 'sell_price' => 13200, 'card_price' => 14800.75, 'weight_g' => 3.950]);
        foreach (['category', 'warehouse', 'purchaseInvoiceLine', 'offerVoucherLine'] as $relation) {
            $item->setRelation($relation, null);
        }
        $item->setRelation('variantValues', collect());
        $values = CardDesignFields::valuesFor($item, collect());
        $this->assertSame('1,200', $values['cost']);
        $this->assertSame('0', $values['additional_cost']);
        $this->assertSame('13,200', $values['sell_price']);
        $this->assertSame('14,801', $values['card_price']);
        $this->assertSame('3.950', $values['weight_g']);
        $this->assertSame('14800.75', $item->card_price);
        $item->card_price = null;
        $this->assertSame('', CardDesignFields::valuesFor($item, collect())['card_price']);
    }

    public function test_party_account_code_and_extra_number_are_combined_in_one_card_field(): void
    {
        $customer = new Customer(['number' => '4711']);
        $customer->setRelation('accountingAccount', new AccountingAccount(['code' => '12030117']));

        $invoice = new PurchaseInvoice;
        $invoice->setRelation('customer', $customer);
        $invoice->setRelation('supplier', null);

        $line = new PurchaseInvoiceLine;
        $line->setRelation('purchaseInvoice', $invoice);

        $item = new JewelryItem(['extra_number' => 'EX-902']);
        $item->setRelation('category', null);
        $item->setRelation('warehouse', null);
        $item->setRelation('variantValues', new Collection);
        $item->setRelation('purchaseInvoiceLine', $line);
        $item->setRelation('offerVoucherLine', null);

        $values = CardDesignFields::valuesFor($item, new Collection);

        $this->assertSame('12030117 / EX-902', $values['party_number_with_extra']);
        $this->assertContains(
            ['key' => 'party_number_with_extra', 'label' => 'رقم حساب العميل/المورد / الرقم الإضافي'],
            CardDesignFields::all(new Collection),
        );
    }

    public function test_combined_field_omits_empty_parts_without_a_stray_separator(): void
    {
        $item = new JewelryItem(['extra_number' => 'EX-100']);
        $item->setRelation('category', null);
        $item->setRelation('warehouse', null);
        $item->setRelation('variantValues', new Collection);
        $item->setRelation('purchaseInvoiceLine', null);
        $item->setRelation('offerVoucherLine', null);

        $this->assertSame('EX-100', CardDesignFields::valuesFor($item, new Collection)['party_number_with_extra']);
    }

    public function test_numeric_card_variants_print_zero_when_missing_or_empty_and_preserve_values(): void
    {
        $definitions = collect([
            (new ProductVariantDefinition(['name' => 'الألماس', 'value_type' => 'number']))->forceFill(['id' => 1]),
            (new ProductVariantDefinition(['name' => 'الحجر الملون', 'value_type' => 'number']))->forceFill(['id' => 2]),
            (new ProductVariantDefinition(['name' => 'اللون', 'value_type' => 'text']))->forceFill(['id' => 3]),
        ]);
        $item = new JewelryItem;
        foreach (['category', 'warehouse', 'purchaseInvoiceLine', 'offerVoucherLine'] as $relation) {
            $item->setRelation($relation, null);
        }
        foreach ([[], [1 => '0', 2 => '0.000'], [1 => null, 2 => ''], [1 => '0.010', 2 => '1.250']] as $saved) {
            $item->setRelation('variantValues', collect($saved)->map(fn ($value, $id) =>
                (new ItemVariantValue(['variant_definition_id' => $id, 'value' => $value]))->setRelation('definition', $definitions[$id - 1])
            ));
            $values = CardDesignFields::valuesFor($item, $definitions);
            $this->assertSame(isset($saved[1]) && $saved[1] !== '' ? $saved[1] : '0', $values['variant:1']);
            $this->assertSame(isset($saved[2]) && $saved[2] !== '' ? $saved[2] : '0', $values['variant:2']);
            $this->assertArrayNotHasKey('variant:3', $values);

            $design = new CardDesign(['name' => 'Test', 'width_mm' => 80, 'height_mm' => 15]);
            $elements = collect([1 => 'D:', 2 => 'C:'])->map(fn ($prefix, $id) => [
                'type' => 'dynamic_text', 'x' => 0, 'y' => $id * 3, 'width' => 15, 'height' => 3,
                'props' => ['field_key' => 'variant:'.$id, 'prefix' => $prefix, 'hide_if_empty' => true],
            ])->values();
            $html = view('print.card-tags', [
                'design' => $design, 'items' => collect([$item]), 'elements' => $elements,
                'itemFieldValues' => [$item->id => $values], 'codeImages' => [],
            ])->render();
            $zpl = app(ZplLabelGenerator::class)->generateForItem($design, $elements->all(), $values, 203);
            foreach (['D:'.$values['variant:1'], 'C:'.$values['variant:2']] as $text) {
                $this->assertStringContainsString($text, $html);
                $this->assertStringContainsString($text, $zpl);
            }
        }
    }
}
