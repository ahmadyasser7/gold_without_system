<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * أزرار «إضافة قطعة» و«الحفظ» العائمة في سند العرض وفاتورة الشراء: تظهر بعد النزول عن الزر الثابت فلا يصعد المستخدم لكل قطعة.
 */
class FloatingLineActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_offer_voucher_and_purchase_invoice_forms_have_floating_add_and_save(): void
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'fl-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        foreach (['offer-vouchers.create', 'purchase-invoices.create'] as $route) {
            $this->actingAs($account)->get(route($route))
                ->assertOk()
                ->assertSee('id="floating-actions"', false)
                ->assertSee('id="add-line-fab"', false)
                ->assertSee('id="save-fab"', false)
                ->assertSee('id="summary-save-btn"', false);
        }
    }
}
