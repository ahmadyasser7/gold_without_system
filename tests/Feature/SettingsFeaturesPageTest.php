<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\ProductVariantDefinition;
use App\Support\CurrentWorkspace;
use App\Support\DocumentEditFeatures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * تبويب/صفحة «المميزات» في الإعدادات: خاص بالمالك والأدمن فقط (عرضًا وحفظًا)، والحفظ يغيّر مفاتيح مساحة العمل.
 */
class SettingsFeaturesPageTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsMember(bool $admin): static
    {
        $account = Account::create(['name' => 'عضو', 'email' => 'feat-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => $admin]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        // صلاحية الإعدادات العامة وحدها: ما يعطي الموظف العادي أي طريق لصفحة المميزات.
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'settings_general', 'actions' => ['view', 'edit']]);

        return $this->actingAs($account);
    }

    public function test_a_regular_employee_cannot_open_or_save_the_features_page_and_does_not_see_the_link(): void
    {
        $this->actingAsMember(false)->get(route('settings.features'))->assertForbidden();
        $this->actingAsMember(false)->put(route('settings.features.update'), ['purchase_posted_edit' => '0'])->assertForbidden();
        $this->assertTrue(DocumentEditFeatures::all()['purchase_posted_edit']);

        $html = $this->actingAsMember(false)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringNotContainsString(route('settings.features'), $html);
    }

    public function test_an_admin_sees_the_link_and_the_page_with_every_feature(): void
    {
        $html = $this->actingAsMember(true)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString(route('settings.features'), $html);

        $page = $this->actingAsMember(true)->get(route('settings.features'))->assertOk();
        foreach (DocumentEditFeatures::FEATURES as $def) {
            $page->assertSee($def[3]);
        }
        $page->assertSee('تثبيت المتغيرات الديناميكية');
    }

    public function test_saving_persists_the_toggles_and_the_pinned_variants_and_keeps_absent_keys(): void
    {
        $definition = ProductVariantDefinition::create(['name' => 'ألماس 1', 'is_active' => true, 'sort_order' => 1]);

        $this->actingAsMember(true)->put(route('settings.features.update'), [
            'purchase_posted_edit' => '0',
            'name_equals_code' => '1',
            'pinned_variants_present' => '1',
            'pinned_variant_ids' => [$definition->id],
        ])->assertRedirect(route('settings.features'));

        $features = DocumentEditFeatures::all();
        $this->assertFalse($features['purchase_posted_edit']);
        $this->assertTrue($features['name_equals_code']);
        $this->assertTrue($features['offer_posted_edit'], 'keys absent from the request keep their value');
        $this->assertSame([$definition->id], DocumentEditFeatures::pinnedVariantIds());

        // صفحة قديمة بلا حقل التثبيت لا تمسحه.
        $this->actingAsMember(true)->put(route('settings.features.update'), ['offer_posted_edit' => '0']);
        $this->assertSame([$definition->id], DocumentEditFeatures::pinnedVariantIds());
        $this->assertFalse(DocumentEditFeatures::all()['purchase_posted_edit']);
    }
}
