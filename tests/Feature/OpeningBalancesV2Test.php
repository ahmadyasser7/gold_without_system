<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\OpeningEntry;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** الرصيد الافتتاحي بواجهة V2. */
class OpeningBalancesV2Test extends TestCase
{
    use RefreshDatabase;

    public function test_index_create_and_import_preview_render_in_v2(): void
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'ob-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);
        $c = Customer::create(['name' => 'عميل افتتاحي', 'phone' => '0511122233']);
        $v2 = fn () => $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');

        $v2()->get(route('opening-balances.index'))->assertOk()->assertSee('gk-root', false)->assertSee('عميل افتتاحي')->assertSee('لا توجد مستندات');
        $v2()->post(route('opening-balances.store'), ['entry_type' => 'customers', 'lines' => [['party_id' => $c->id, 'direction' => 'debit', 'amount' => '150.5']]])->assertRedirect();
        $e = OpeningEntry::firstOrFail();
        $v2()->get(route('opening-balances.index'))->assertOk()->assertSee($e->entry_no)->assertSee('150.50');

        $rows = [['party_id' => $c->id, 'party_display' => 'عميل افتتاحي', 'party_text' => 'x', 'direction' => 'debit', 'direction_text' => 'مدين', 'amount' => 20.0, 'note' => null, 'errors' => []],
            ['party_id' => null, 'party_text' => 'مجهول', 'direction' => null, 'direction_text' => '?', 'amount' => null, 'note' => null, 'errors' => ['الطرف غير موجود']]];
        $v2()->withSession(['opening_balance_import' => ['type' => 'customers', 'rows' => $rows]])->get(route('opening-balances.import-preview'))
            ->assertOk()->assertSee('عميل افتتاحي')->assertSee('الطرف غير موجود');
    }
}
