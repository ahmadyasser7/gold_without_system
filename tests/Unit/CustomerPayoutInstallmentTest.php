<?php

namespace Tests\Unit;

use App\Models\CustomerPayout;
use App\Models\CustomerPayoutLine;
use App\Models\CustomerPayoutPayment;
use App\Models\CustomerPayoutPaymentAllocation;
use App\Support\CustomerPayoutAllocation;
use App\Support\OfferItemSettlement;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class CustomerPayoutInstallmentTest extends TestCase
{
    public function test_partial_payment_is_allocated_to_cost_first(): void
    {
        $result = CustomerPayoutAllocation::calculate(400, 1150, 1000, 150);

        $this->assertSame(['cost' => 400.0, 'profit_share' => 0.0, 'total' => 400.0], $result);
    }

    public function test_payment_crossing_cost_balance_allocates_remainder_to_profit_share(): void
    {
        $result = CustomerPayoutAllocation::calculate(200, 200, 50, 150);

        $this->assertSame(['cost' => 50.0, 'profit_share' => 150.0, 'total' => 200.0], $result);
    }

    public function test_allocation_never_exceeds_line_remaining(): void
    {
        $result = CustomerPayoutAllocation::calculate(900, 250, 200, 50);

        $this->assertSame(250.0, $result['total']);
    }

    public function test_payout_reports_paid_remaining_and_completion_from_posted_payments_only(): void
    {
        $payout = new CustomerPayout(['total_amount' => 1000, 'status' => 'posted']);
        $payout->setRelation('payments', new Collection([
            new CustomerPayoutPayment(['amount' => 400, 'status' => 'posted']),
            new CustomerPayoutPayment(['amount' => 100, 'status' => 'draft']),
        ]));

        $this->assertSame(400.0, $payout->paidAmount());
        $this->assertSame(600.0, $payout->remainingAmount());
        $this->assertSame(40.0, $payout->completionPercentage());
        $this->assertSame('partial', $payout->settlementStatus());
    }

    public function test_line_balance_uses_only_allocations_from_posted_payments(): void
    {
        $posted = new CustomerPayoutPayment(['status' => 'posted']);
        $draft = new CustomerPayoutPayment(['status' => 'draft']);
        $postedAllocation = new CustomerPayoutPaymentAllocation(['amount' => 300]);
        $postedAllocation->setRelation('payment', $posted);
        $draftAllocation = new CustomerPayoutPaymentAllocation(['amount' => 200]);
        $draftAllocation->setRelation('payment', $draft);

        $line = new CustomerPayoutLine(['amount' => 1000]);
        $line->setRelation('allocations', new Collection([$postedAllocation, $draftAllocation]));

        $this->assertSame(300.0, $line->paidAmount());
        $this->assertSame(700.0, $line->remainingAmount());
    }

    public function test_legacy_draft_keeps_draft_settlement_status(): void
    {
        $payout = new CustomerPayout(['total_amount' => 1000, 'status' => 'draft']);
        $payout->setRelation('payments', new Collection);

        $this->assertSame('draft', $payout->settlementStatus());
    }

    public function test_offer_item_is_partial_until_the_full_entitlement_is_paid(): void
    {
        $settlement = OfferItemSettlement::calculate(1000, 150, 0, 400);

        $this->assertSame(1150.0, $settlement['total_due']);
        $this->assertSame(400.0, $settlement['paid']);
        $this->assertSame(750.0, $settlement['remaining']);
        $this->assertSame('partial', $settlement['status']);
        $this->assertSame('مسدد جزئيًا', $settlement['status_label']);
    }

    public function test_immediate_cost_and_later_profit_share_are_combined_in_report_balance(): void
    {
        $settlement = OfferItemSettlement::calculate(1000, 150, 1000, 50);

        $this->assertSame(1050.0, $settlement['paid']);
        $this->assertSame(100.0, $settlement['remaining']);
        $this->assertSame('partial', $settlement['status']);
    }

    public function test_offer_item_becomes_paid_only_when_remaining_is_zero(): void
    {
        $settlement = OfferItemSettlement::calculate(1000, 150, 0, 1150);

        $this->assertSame(0.0, $settlement['remaining']);
        $this->assertSame('paid', $settlement['status']);
    }
}
