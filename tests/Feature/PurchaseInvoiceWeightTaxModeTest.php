<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * فاتورة الشراء: طريقة الضريبة الافتراضية «بدون ضريبة» في مساحات «الوزن»، و«+ ضريبة 15%» في غيرها.
 */
class PurchaseInvoiceWeightTaxModeTest extends TestCase
{
    use RefreshDatabase;

    private function createPageHtml(): string
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'pt-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account)->get(route('purchase-invoices.create'))->assertOk()->getContent();
    }

    public function test_a_pieces_workspace_keeps_the_vat_default(): void
    {
        $this->assertMatchesRegularExpression('#id="summary-tax-mode" value="vat_15"#', $this->createPageHtml());
    }

    public function test_a_weight_workspace_defaults_to_no_tax(): void
    {
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));

        $html = $this->createPageHtml();

        $this->assertMatchesRegularExpression('#id="summary-tax-mode" value="no_tax"#', $html);
        $this->assertDoesNotMatchRegularExpression('#id="summary-tax-mode" value="vat_15"#', $html);
    }
}
