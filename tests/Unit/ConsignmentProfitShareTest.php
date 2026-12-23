<?php

namespace Tests\Unit;

use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\OfferVoucherLine;
use App\Models\SalesInvoiceLine;
use App\Support\ConsignmentProfitShare;
use PHPUnit\Framework\TestCase;

class ConsignmentProfitShareTest extends TestCase
{
    public function test_deferred_payout_includes_cost_and_profit_share(): void
    {
        $item = $this->item(cost: 1000, percent: 30, paymentTiming: 'deferred');

        $result = ConsignmentProfitShare::calculate($item, 1500);

        $this->assertSame(1000.0, $result['cost']);
        $this->assertSame(500.0, $result['profit']);
        $this->assertSame(150.0, $result['share']);
        $this->assertSame(1150.0, $result['total_due']);
    }

    public function test_immediate_payout_only_includes_profit_share(): void
    {
        $item = $this->item(cost: 1000, percent: 30, paymentTiming: 'immediate');

        $result = ConsignmentProfitShare::calculate($item, 1500);

        $this->assertSame(0.0, $result['cost']);
        $this->assertSame(150.0, $result['share']);
        $this->assertSame(150.0, $result['total_due']);
    }

    public function test_loss_never_creates_a_negative_profit_share(): void
    {
        $item = $this->item(cost: 1000, percent: 50, paymentTiming: 'deferred');

        $result = ConsignmentProfitShare::calculate($item, 800);

        $this->assertSame(0.0, $result['profit']);
        $this->assertSame(0.0, $result['share']);
        $this->assertSame(1000.0, $result['total_due']);
    }

    public function test_disabled_profit_sharing_creates_no_customer_share(): void
    {
        $item = $this->item(cost: 1000, percent: null, paymentTiming: 'deferred');

        $result = ConsignmentProfitShare::calculate($item, 1500);

        $this->assertNull($result['percent']);
        $this->assertSame(0.0, $result['share']);
        $this->assertSame(1000.0, $result['total_due']);
    }

    public function test_inclusive_tax_is_removed_from_the_profit_sharing_sale_amount(): void
    {
        $line = new SalesInvoiceLine([
            'line_total' => 1150,
            'line_tax' => 150,
        ]);

        $this->assertSame(1000.0, ConsignmentProfitShare::netSaleAmount($line, 'inclusive'));
        $this->assertSame(1150.0, ConsignmentProfitShare::netSaleAmount($line, 'exclusive'));
    }

    private function item(float $cost, ?float $percent, string $paymentTiming): JewelryItem
    {
        $voucher = new OfferVoucher(['payment_timing' => $paymentTiming]);
        $line = new OfferVoucherLine(['profit_share_percent' => $percent]);
        $line->setRelation('offerVoucher', $voucher);

        $item = new JewelryItem(['cost' => $cost]);
        $item->setRelation('offerVoucherLine', $line);

        return $item;
    }
}
