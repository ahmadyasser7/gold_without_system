<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\SalesInvoice;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CancelPermissionTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $actions): Account
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'st-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'sales_invoices', 'actions' => $actions]);

        return $account;
    }

    private function draftInvoice(): SalesInvoice
    {
        return SalesInvoice::forceCreate(['invoice_no' => 'SI-C-1', 'walk_in_name' => 'عميل', 'status' => 'draft', 'tax_mode' => 'exclusive', 'subtotal' => 100, 'tax' => 15, 'total' => 115]);
    }

    public function test_cancel_is_its_own_action_and_post_alone_does_not_grant_it(): void
    {
        $invoice = $this->draftInvoice();
        $user = $this->staff(['view', 'edit', 'post']);

        $this->actingAs($user)->patch(route('sales-invoices.cancel', $invoice))->assertForbidden();
        $this->assertSame('draft', $invoice->fresh()->status);

        $html = $this->actingAs($user)->get(route('sales-invoices.show', $invoice))->assertOk()->getContent();
        $this->assertStringNotContainsString(route('sales-invoices.cancel', $invoice), $html);
        $this->assertStringContainsString(route('sales-invoices.edit', $invoice), $html);
    }

    public function test_edit_button_is_hidden_without_the_edit_action(): void
    {
        $invoice = $this->draftInvoice();
        $user = $this->staff(['view', 'cancel']);

        $html = $this->actingAs($user)->get(route('sales-invoices.show', $invoice))->assertOk()->getContent();
        $this->assertStringNotContainsString(route('sales-invoices.edit', $invoice), $html);
        $this->assertStringContainsString(route('sales-invoices.cancel', $invoice), $html);
        $this->actingAs($user)->get(route('sales-invoices.edit', $invoice))->assertForbidden();
    }

    public function test_migration_grants_cancel_to_existing_post_holders_once(): void
    {
        $user = $this->staff(['view', 'post']);
        $row = EmployeePagePermission::first();

        (include base_path('database/migrations/2026_12_19_200000_grant_cancel_permission_to_post_holders.php'))->up();
        $this->assertEqualsCanonicalizing(['view', 'post', 'cancel'], $row->fresh()->actions);

        (include base_path('database/migrations/2026_12_19_200000_grant_cancel_permission_to_post_holders.php'))->up();
        $this->assertCount(3, $row->fresh()->actions);
    }
}
