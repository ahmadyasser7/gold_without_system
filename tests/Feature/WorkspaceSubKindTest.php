<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * نوع المساحة الفرعية: «قطع» (الافتراضي) أو «وزن». يُحدَّد عند الإنشاء ولا يتغير، وفي
 * مساحة الوزن تفتح أسطر المشتريات/سندات العرض على الوزن افتراضيًا (القطع تبقى متاحة).
 */
class WorkspaceSubKindTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create([
            'name' => 'مدير', 'email' => 'sk-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    public function test_existing_and_default_workspaces_are_pieces_kind(): void
    {
        $workspace = Workspace::findOrFail(CurrentWorkspace::id());

        $this->assertSame('pieces', $workspace->sub_kind);
        $this->assertFalse($workspace->isWeightKind());
    }

    public function test_the_kind_is_chosen_at_creation(): void
    {
        $this->actingAs($this->admin())
            ->post(route('workspaces.store'), ['name' => 'فرع الوزن', 'sub_kind' => 'weight', 'chart_setup' => 'default'])
            ->assertSessionHasNoErrors();

        $weight = Workspace::where('name', 'فرع الوزن')->firstOrFail();
        $this->assertSame('sub', $weight->type);
        $this->assertSame('weight', $weight->sub_kind);
        $this->assertTrue($weight->isWeightKind());
    }

    public function test_an_unknown_kind_is_rejected_and_omitting_it_means_pieces(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('workspaces.store'), ['name' => 'نوع خاطئ', 'sub_kind' => 'gold', 'chart_setup' => 'default'])
            ->assertSessionHasErrors('sub_kind');
        $this->assertNull(Workspace::where('name', 'نوع خاطئ')->first());

        $this->actingAs($admin)
            ->post(route('workspaces.store'), ['name' => 'بلا نوع', 'chart_setup' => 'default'])
            ->assertSessionHasNoErrors();
        $this->assertSame('pieces', Workspace::where('name', 'بلا نوع')->firstOrFail()->sub_kind);
    }

    public function test_the_purchase_line_opens_on_weight_only_in_a_weight_workspace(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('purchase-invoices.create'))
            ->assertOk()
            ->assertSee('class="line-type-input"', false)
            ->assertSee('value="serialized" class="line-type-input"', false);

        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));

        $this->actingAs($admin)->get(route('purchase-invoices.create'))
            ->assertOk()
            ->assertSee('value="weight_pool" class="line-type-input"', false);
    }
}
