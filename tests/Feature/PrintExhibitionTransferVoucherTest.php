<?php

namespace Tests\Feature;

use App\Http\Controllers\PrintTemplateController;
use App\Models\Exhibition;
use App\Models\ExhibitionProduct;
use App\Models\ExhibitionTransferVoucher;
use App\Models\ExhibitionTransferVoucherItem;
use App\Models\LineImage;
use App\Models\ProductCategory;
use App\Models\Setting;
use Tests\TestCase;

class PrintExhibitionTransferVoucherTest extends TestCase
{
    private function sample(bool $return = false): array
    {
        $exhibition = new Exhibition(['name' => 'معرض تجريبي', 'code' => 'EXH-T-0001']);
        $voucher = new ExhibitionTransferVoucher([
            'voucher_type' => $return ? 'return' : 'transfer',
            'source_kind' => 'inventory',
            'voucher_no' => 'EXH-T-0001-TV-0001',
            'notes' => 'ملاحظة السند',
        ]);
        $voucher->voucher_date = now();

        $make = function (string $code, bool $withImage) {
            $product = new ExhibitionProduct([
                'item_code' => $code, 'name' => 'خاتم '.$code, 'karat' => '21', 'weight_g' => 8,
                'cost_price' => 500, 'quantity' => 1, 'source_type' => 'inventory',
            ]);
            $product->setRelation('category', new ProductCategory(['name' => 'خواتم']));
            $product->setRelation('variantValues', collect());
            $product->setRelation('exhibitionSupplier', null);
            $product->setRelation('images', $withImage ? collect([new LineImage(['path' => 'items/photo.jpg'])]) : collect());
            $line = new ExhibitionTransferVoucherItem(['exhibition_price' => 900, 'declared_value' => 600]);
            $line->setRelation('exhibitionProduct', $product);

            return $line;
        };

        return [
            'voucher' => $voucher,
            'exhibition' => $exhibition,
            'lines' => collect([$make('A-1', true), $make('A-2', false)]),
            'setting' => new Setting(['company_name' => 'شركة الاختبار']),
        ];
    }

    public function test_plain_voucher_renders_the_ten_column_table_with_footer_totals(): void
    {
        $config = PrintTemplateController::defaultConfigFor('exhibition_transfer_voucher');
        $this->assertSame('A4', $config['page_size']);

        $html = view('print.exhibition-transfer-voucher', $this->sample() + ['config' => $config, 'title' => 'سند نقل قطع للمعرض'])->render();

        $this->assertStringContainsString('class="tv"', $html);
        $this->assertStringContainsString('EXH-T-0001-TV-0001', $html);
        $this->assertStringContainsString('سعر البيع (ريال)', $html);
        $this->assertStringContainsString('الذهب الصافي (جم)', $html);
        $this->assertStringNotContainsString('class="cards"', $html);
        $this->assertStringContainsString('صفحة 1 من 1', $html);
        $this->assertStringContainsString('بلد المنشأ', $html);
        $this->assertSame(1, substr_count($html, 'class="foot"'));
    }

    public function test_illustrated_voucher_renders_photo_cards_with_placeholder_for_missing_images(): void
    {
        $config = PrintTemplateController::defaultConfigFor('exhibition_transfer_voucher_illustrated');

        $html = view('print.exhibition-transfer-voucher-illustrated', $this->sample() + ['config' => $config, 'title' => 'سند نقل قطع للمعرض'])->render();

        $this->assertStringContainsString('class="cards"', $html);
        $this->assertStringContainsString('/storage/items/photo.jpg', $html);
        $this->assertStringNotContainsString('class="tv"', $html);
        $this->assertSame(2, substr_count($html, '<article class="card">'));
    }

    public function test_return_voucher_renders_without_signatures(): void
    {
        $config = PrintTemplateController::defaultConfigFor('exhibition_transfer_voucher');

        $html = view('print.exhibition-transfer-voucher', $this->sample(true) + ['config' => $config, 'title' => 'سند إرجاع قطع للمخزون'])->render();

        $this->assertStringContainsString('سند إرجاع قطع للمخزون', $html);
        $this->assertStringNotContainsString('المستلم (المخزن)', $html);
    }

    public function test_voucher_print_types_are_registered_in_the_template_system(): void
    {
        foreach (['exhibition_transfer_voucher', 'exhibition_transfer_voucher_illustrated'] as $type) {
            $this->assertTrue(\App\Support\PrintDocumentTypes::isValid($type));
            // التصميم ثابت (بلا تخصيص قوالب) فالنوعان معرّفان لكن غير مفعّلين بنظام القوالب
            $this->assertFalse(\App\Support\PrintDocumentTypes::isActive($type));
            $this->assertSame('invoices', \App\Support\PrintDocumentTypes::family($type));
            $this->assertArrayHasKey('tv_show_price', PrintTemplateController::defaultConfig());
        }
    }
}
