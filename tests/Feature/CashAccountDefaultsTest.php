<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\Setting;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** علامات «افتراضي للنقد/الشبكة/التحويل» عند إنشاء الصندوق وتعديله، المتزامنة مع افتراضيات المبيعات. */
class CashAccountDefaultsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = Account::create(['name' => 'مدير', 'email' => 'cd-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $admin->id, 'is_admin' => true]);
        $admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($admin);
    }

    public function test_checking_the_flag_sets_the_sales_default_and_moves_it_from_the_previous_box(): void
    {
        $this->post(route('accounting.cash-accounts.store'), ['name' => 'نقد 1', 'type' => 'cash', 'default_for_cash' => 1])->assertSessionHasNoErrors();
        $this->post(route('accounting.cash-accounts.store'), ['name' => 'شبكات', 'type' => 'bank', 'default_for_card' => 1])->assertSessionHasNoErrors();
        $first = CashAccount::where('name', 'نقد 1')->firstOrFail();
        $card = CashAccount::where('name', 'شبكات')->firstOrFail();
        $this->assertSame($first->id, (int) Setting::current()->default_cash_account_id);
        $this->assertSame($card->id, (int) Setting::current()->default_card_account_id);

        $this->post(route('accounting.cash-accounts.store'), ['name' => 'نقد 2', 'type' => 'cash', 'default_for_cash' => 1])->assertSessionHasNoErrors();
        $second = CashAccount::where('name', 'نقد 2')->firstOrFail();
        $this->assertSame($second->id, (int) Setting::current()->default_cash_account_id);

        // إزالة العلامة بالتعديل تُلغي الافتراضي.
        $this->put(route('accounting.cash-accounts.update', $second), ['name' => 'نقد 2', 'type' => 'cash'])->assertSessionHasNoErrors();
        $this->assertNull(Setting::current()->default_cash_account_id);
        // الافتراضيات الأخرى لا تتأثر.
        $this->assertSame($card->id, (int) Setting::current()->default_card_account_id);
    }

    public function test_a_cash_box_cannot_be_the_card_default_and_the_edit_page_and_list_show_the_flags(): void
    {
        $this->post(route('accounting.cash-accounts.store'), ['name' => 'صندوق', 'type' => 'cash', 'default_for_card' => 1, 'default_for_transfer' => 1])->assertSessionHasNoErrors();
        $this->assertNull(Setting::current()->default_card_account_id);
        $this->assertNull(Setting::current()->default_transfer_account_id);

        $box = CashAccount::where('name', 'صندوق')->firstOrFail();
        $this->put(route('accounting.cash-accounts.update', $box), ['name' => 'صندوق', 'type' => 'cash', 'default_for_cash' => 1])->assertSessionHasNoErrors();

        $edit = $this->get(route('accounting.cash-accounts.edit', $box))->assertOk()->getContent();
        $this->assertTrue(str_contains($edit, 'افتراضي للدفع نقدًا') && preg_match('/name="default_for_cash"[^>]*checked/', $edit) === 1);
        $this->assertTrue(str_contains($this->get(route('accounting.cash-accounts.index'))->assertOk()->getContent(), 'افتراضي النقد'));
    }
}
