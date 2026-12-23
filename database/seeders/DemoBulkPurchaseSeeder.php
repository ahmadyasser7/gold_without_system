<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\OfferVoucher;
use App\Models\ProductCategory;
use App\Models\ProductVariantDefinition;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\PurchaseDocumentPostingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoBulkPurchaseSeeder extends Seeder
{
    private const ITEM_NAMES_BY_CATEGORY = [
        'خواتم' => ['خاتم سوليتير', 'خاتم زفاف', 'خاتم فاخر', 'خاتم كلاسيك', 'خاتم عصري'],
        'حلقان' => ['حلق دائري', 'حلق متدلي', 'حلق ماسي', 'حلق لؤلؤ', 'حلق كلاسيك'],
        'اساور' => ['سوار ذهبي', 'سوار فاخر', 'سوار تينس', 'سوار مرصع', 'سوار كلاسيك'],
        'تعاليق' => ['تعليقة قلب', 'تعليقة نجمة', 'تعليقة فراشة', 'تعليقة دائرية', 'تعليقة فاخرة'],
        'اطقم' => ['طقم عروس', 'طقم فاخر', 'طقم كلاسيك', 'طقم سهرة', 'طقم يومي'],
    ];

    public function run(): void
    {
        $supplier = Supplier::first();
        $customer = Customer::first();
        $warehouse = Warehouse::first();
        $categories = ProductCategory::where('is_active', true)->get();
        $variantDefinitions = ProductVariantDefinition::where('is_active', true)->get();

        if (! $supplier || ! $customer || ! $warehouse || $categories->isEmpty()) {
            $this->command->error('السيدر يحتاج مورد واحد + عميل واحد + مستودع واحد + تصنيف واحد على الأقل موجودين مسبقًا بقاعدة البيانات.');

            return;
        }

        $postingService = app(PurchaseDocumentPostingService::class);

        $invoice = $this->createPurchaseInvoice($supplier, $warehouse, $categories, $variantDefinitions, 50);
        $postingService->postPurchaseInvoice($invoice->refresh());
        $this->command->info("تم إنشاء وترحيل فاتورة الشراء {$invoice->invoice_no} بـ 50 قطعة.");

        $voucher = $this->createOfferVoucher($customer, $warehouse, $categories, $variantDefinitions, 20);
        $postingService->postOfferVoucher($voucher->refresh());
        $this->command->info("تم إنشاء وترحيل سند العرض {$voucher->voucher_no} بـ 20 قطعة.");
    }

    private function createPurchaseInvoice(Supplier $supplier, Warehouse $warehouse, $categories, $variantDefinitions, int $count): PurchaseInvoice
    {
        return DB::transaction(function () use ($supplier, $warehouse, $categories, $variantDefinitions, $count) {
            $lines = collect(range(1, $count))->map(fn () => $this->randomLineData($categories, $variantDefinitions));

            $rawSum = round($lines->sum('cost'), 2);
            $tax = round($rawSum * 0.15, 2);
            $total = round($rawSum + $tax, 2);

            $invoice = PurchaseInvoice::create([
                'invoice_no' => PurchaseInvoice::nextNumber(),
                'party_type' => 'supplier',
                'supplier_id' => $supplier->id,
                'invoice_date' => now()->toDateString(),
                'payment_timing' => 'deferred',
                'tax_mode' => 'vat_15',
                'subtotal' => $rawSum,
                'tax_amount' => $tax,
                'total' => $total,
                'notes' => 'بيانات تجريبية (DemoBulkPurchaseSeeder)',
            ]);

            $this->attachLines($invoice, $warehouse, $lines);

            return $invoice;
        });
    }

    private function createOfferVoucher(Customer $customer, Warehouse $warehouse, $categories, $variantDefinitions, int $count): OfferVoucher
    {
        return DB::transaction(function () use ($customer, $warehouse, $categories, $variantDefinitions, $count) {
            $lines = collect(range(1, $count))->map(fn () => $this->randomLineData($categories, $variantDefinitions));

            $subtotal = round($lines->sum('cost'), 2);

            $voucher = OfferVoucher::create([
                'voucher_no' => OfferVoucher::nextNumber(),
                'party_type' => 'customer',
                'customer_id' => $customer->id,
                'voucher_date' => now()->toDateString(),
                'payment_timing' => 'deferred',
                'subtotal' => $subtotal,
                'notes' => 'بيانات تجريبية (DemoBulkPurchaseSeeder)',
            ]);

            $this->attachLines($voucher, $warehouse, $lines);

            return $voucher;
        });
    }

    private function attachLines(PurchaseInvoice|OfferVoucher $document, Warehouse $warehouse, $lines): void
    {
        foreach ($lines as $lineData) {
            $line = $document->lines()->create([
                'category_id' => $lineData['category_id'],
                'name' => $lineData['name'],
                'extra_number' => $lineData['extra_number'],
                'model_number' => $lineData['model_number'],
                'warehouse_id' => $warehouse->id,
                'karat' => $lineData['karat'],
                'weight_g' => $lineData['weight_g'],
                'cost' => $lineData['cost'],
                'additional_cost' => $lineData['additional_cost'],
                'sell_price' => $lineData['sell_price'],
                'card_price' => $lineData['card_price'],
                'condition' => 'new',
            ]);

            foreach ($lineData['variants'] as $variant) {
                $line->variantValues()->create($variant);
            }
        }
    }

    private function randomLineData($categories, $variantDefinitions): array
    {
        $category = $categories->random();
        $names = self::ITEM_NAMES_BY_CATEGORY[$category->name] ?? ['قطعة تجريبية'];

        $cost = fake()->randomFloat(2, 400, 3500);
        $additionalCost = fake()->randomFloat(2, 0, 150);
        $sellPrice = round($cost * fake()->randomFloat(2, 1.2, 1.6), 2);
        $cardPrice = round($sellPrice * fake()->randomFloat(2, 0.9, 1.0), 2);

        $variants = [];
        if ($variantDefinitions->isNotEmpty() && fake()->boolean(40)) {
            foreach ($variantDefinitions->random(min(2, $variantDefinitions->count())) as $vd) {
                $variants[] = [
                    'variant_definition_id' => $vd->id,
                    'value' => fake()->randomFloat(2, 0.1, 2),
                ];
            }
        }

        return [
            'category_id' => $category->id,
            'name' => fake()->randomElement($names),
            'extra_number' => 'EX-'.fake()->numberBetween(1000, 9999),
            'model_number' => 'MD-'.fake()->numberBetween(100, 999),
            'karat' => fake()->randomElement(['18', '21', '22', '24']),
            'weight_g' => fake()->randomFloat(3, 1.5, 20),
            'cost' => $cost,
            'additional_cost' => $additionalCost,
            'sell_price' => $sellPrice,
            'card_price' => $cardPrice,
            'variants' => $variants,
        ];
    }
}
