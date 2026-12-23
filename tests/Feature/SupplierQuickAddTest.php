<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\Employee;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierQuickAddTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // إنشاء المورد يفتح له حساب فرعي تحت مجموعة 2201
        AccountingAccount::create([
            'code' => '2201', 'name_ar' => 'الموردون', 'account_type' => 'liability', 'normal_balance' => 'credit',
            'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_supplier_store_answers_json_for_the_party_quick_add_modal(): void
    {
        $response = $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->postJson(route('suppliers.store'), ['name' => 'مورد الإضافة السريعة', 'phone' => '0551234567']);

        $supplier = Supplier::where('name', 'مورد الإضافة السريعة')->firstOrFail();

        $response->assertCreated()->assertExactJson([
            'id' => $supplier->id,
            'name' => 'مورد الإضافة السريعة',
            'number' => $supplier->number,
        ]);
        $this->assertNotEmpty($supplier->number);
    }

    public function test_supplier_store_still_redirects_for_the_regular_form(): void
    {
        $this->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->post(route('suppliers.store'), ['name' => 'مورد عادي'])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', ['name' => 'مورد عادي']);
    }
}
