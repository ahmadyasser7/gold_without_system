<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\Supplier;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** نافذة إضافة/تعديل المورد (الثيم العصري): العنوان الوطني بحقول مفصّلة بدل حقل عنوان واحد. */
class SupplierNationalAddressTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): void
    {
        $a = Account::create(['name' => 'مدير', 'email' => 'sna-'.str()->uuid().'@example.test', 'password' => 'password']);
        $a->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $a->id, 'is_admin' => true]);
        $this->actingAs($a);
    }

    public function test_supplier_modal_has_split_national_address_and_saves_it(): void
    {
        $this->admin();

        $html = $this->get(route('suppliers.index'))->assertOk()->getContent();
        $this->assertStringContainsString('data-testid="supplier-national-address"', $html);
        foreach (['name="building_no"', 'name="street"', 'name="district"', 'name="city"', 'name="postal_code"', 'name="additional_no"', 'name="short_address"', 'name="country"'] as $field) {
            // مرتين: نافذة الإضافة + نافذة التعديل
            $this->assertSame(2, substr_count($html, $field), $field);
        }
        $this->assertStringNotContainsString('id="edit_party_address"', $html);
        $this->assertStringContainsString('max-w-5xl', $html);
        $this->assertStringContainsString('lg:grid-cols-4', $html);

        $this->post(route('suppliers.store'), [
            'name' => 'مورد الذهب', 'building_no' => '1234', 'street' => 'شارع الملك فهد', 'district' => 'العليا',
            'city' => 'الرياض', 'postal_code' => '12345', 'additional_no' => '5678', 'short_address' => 'RRRD1234', 'country' => 'السعودية',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $s = Supplier::where('name', 'مورد الذهب')->firstOrFail();
        $this->assertSame(['1234', 'شارع الملك فهد', 'العليا', 'الرياض', '12345', '5678', 'RRRD1234'], [$s->building_no, $s->street, $s->district, $s->city, $s->postal_code, $s->additional_no, $s->short_address]);

        $this->get(route('suppliers.edit', $s))->assertOk()->assertSee('value="العليا"', false)->assertSee('value="RRRD1234"', false);

        // زر التعديل بالقائمة يمرّر أعمدة المورد (بدون بادئة address_) لنافذة التعديل
        $this->get(route('suppliers.index'))->assertOk()
            ->assertSee('data-address-district="العليا"', false)
            ->assertSee('data-address-short-address="RRRD1234"', false);

        // مورد قديم بعنوان نصي فقط: يظهر تنبيه العنوان السابق، والتعديل لا يمسح العنوان القديم
        $old = Supplier::create(['name' => 'مورد قديم', 'address' => 'جدة - حي الروضة']);
        $this->get(route('suppliers.edit', $old))->assertOk()->assertSee('العنوان السابق: جدة - حي الروضة');
        $this->put(route('suppliers.update', $old), ['name' => 'مورد قديم', 'city' => 'جدة'])->assertRedirect();
        $this->assertSame('جدة - حي الروضة', $old->fresh()->address);
        $this->assertSame('جدة', $old->fresh()->city);
    }
}
