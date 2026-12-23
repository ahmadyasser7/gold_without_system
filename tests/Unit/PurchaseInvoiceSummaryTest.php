<?php

namespace Tests\Unit;

use Tests\TestCase;

class PurchaseInvoiceSummaryTest extends TestCase
{
    public function test_purchase_summary_tracks_item_and_additional_cost_totals_live(): void
    {
        $view = file_get_contents(resource_path('views/purchases/_summary-sidebar.blade.php'));

        $this->assertStringContainsString('id="summary-items-amount"', $view);
        $this->assertStringContainsString('id="summary-additional-cost"', $view);
        $this->assertStringContainsString('id="summary-landed-cost"', $view);
        $this->assertStringContainsString("card.querySelector('.line-additional-cost')", $view);
        $this->assertStringContainsString("linesContainer.addEventListener('lines:changed', recalc)", $view);
        $this->assertStringContainsString("document.addEventListener('DOMContentLoaded', initPurchaseSummary", $view);
        $this->assertStringContainsString("linesContainer.dataset.summaryBound", $view);
    }
}
