<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CardDesign;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** طباعة الباركود بواجهة V2: الإطار الجديد مع نفس عناصر الاختيار والتصميم. */
class PrintCardsV2Test extends TestCase
{
    use RefreshDatabase;

    private function v2(): static
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'pc-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_page_without_design_shows_warning_in_v2_frame(): void
    {
        $this->v2()->get(route('print-cards.index'))->assertOk()->assertSee('cmp-sub pcv', false)->assertSee('ما فيه أي تصميم بطاقة مفعّل بعد')->assertDontSee('data-lucide="printer"', false);
    }

    public function test_page_with_design_renders_picker_and_buttons(): void
    {
        CardDesign::create(['name' => 'ملصق', 'width_mm' => 50, 'height_mm' => 25, 'is_active' => true, 'is_default' => true, 'elements' => []]);
        $this->v2()->get(route('print-cards.index'))->assertOk()->assertSee('id="itemSearchInput"', false)->assertSee('id="designSelect"', false)->assertSee('id="clearListBtn"', false)->assertSee('id="docList"', false)->assertSee('class="pc-grid"', false)->assertSee('class="pc-top"', false);
    }
}
