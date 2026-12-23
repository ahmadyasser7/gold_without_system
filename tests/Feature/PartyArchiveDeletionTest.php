<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckPagePermission;
use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\ResolveWorkspace;
use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartyArchiveDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            ResolveWorkspace::class,
            EnsureSubscriptionActive::class,
            CheckPagePermission::class,
        ]);
        $this->createPartyGroup('1203', 'كشف العملاء', 'asset', 'debit');
        $this->createPartyGroup('2203', 'دائنون', 'liability', 'credit');
        $this->createPartyGroup('2201', 'الموردين', 'liability', 'credit');
    }

    public function test_archived_supplier_can_be_restored(): void
    {
        $supplier = Supplier::create($this->supplierData());

        $this->actingAs(Employee::factory()->create())
            ->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.index'));

        $this->assertSoftDeleted($supplier);

        $this->actingAs(Employee::factory()->create())
            ->patch(route('suppliers.restore', $supplier->id))
            ->assertRedirect(route('suppliers.index', ['status' => 'archived']));

        $this->assertNotSoftDeleted($supplier);
    }

    public function test_unused_archived_supplier_and_its_account_can_be_deleted_permanently(): void
    {
        $supplier = Supplier::create($this->supplierData());
        $accountId = $supplier->accounting_account_id;
        $supplier->delete();

        $this->actingAs(Employee::factory()->create())
            ->delete(route('suppliers.force-destroy', $supplier->id))
            ->assertRedirect(route('suppliers.index', ['status' => 'archived']));

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseMissing('accounting_accounts', ['id' => $accountId]);
    }

    public function test_permanent_delete_is_blocked_when_the_account_is_still_used(): void
    {
        $customer = Customer::create($this->customerData());
        $supplier = Supplier::create($this->supplierData());
        $supplierAccountId = $supplier->accounting_account_id;

        $customer->forceFill(['accounting_account_id' => $supplierAccountId])->saveQuietly();
        $supplier->delete();

        $this->actingAs(Employee::factory()->create())
            ->from(route('suppliers.index', ['status' => 'archived']))
            ->delete(route('suppliers.force-destroy', $supplier->id))
            ->assertSessionHasErrors('party');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseHas('accounting_accounts', ['id' => $supplierAccountId]);
    }

    public function test_cleanup_command_removes_unused_suppliers_and_account_1210_branch(): void
    {
        $supplier = Supplier::create($this->supplierData());
        $supplierAccountId = $supplier->accounting_account_id;
        $root = $this->createPartyGroup('1210', 'إجمالي مخزن المبيعات 000', 'asset', 'debit');
        $child = AccountingAccount::create([
            'parent_id' => $root->id,
            'code' => '12100001',
            'name_ar' => 'ح/مخزون الأمانات',
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_group' => false,
            'is_system' => false,
            'allow_manual_entries' => true,
            'level' => 4,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->artisan('maintenance:cleanup-unused-suppliers', ['--execute' => true])->assertSuccessful();

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseMissing('accounting_accounts', ['id' => $supplierAccountId]);
        $this->assertDatabaseMissing('accounting_accounts', ['id' => $root->id]);
        $this->assertDatabaseMissing('accounting_accounts', ['id' => $child->id]);
    }

    public function test_full_supplier_purge_requires_execute_and_removes_supplier_accounts(): void
    {
        $supplier = Supplier::create($this->supplierData());
        $accountId = $supplier->accounting_account_id;

        $this->artisan('suppliers:purge-all', ['--workspace' => $supplier->workspace_id])->assertSuccessful();
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);

        $this->artisan('suppliers:purge-all', [
            '--workspace' => $supplier->workspace_id,
            '--execute' => true,
        ])->assertSuccessful();

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseMissing('accounting_accounts', ['id' => $accountId]);
    }

    private function createPartyGroup(string $code, string $name, string $type, string $balance): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code,
            'name_ar' => $name,
            'account_type' => $type,
            'normal_balance' => $balance,
            'is_group' => true,
            'is_system' => false,
            'allow_manual_entries' => false,
            'level' => 3,
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function supplierData(): array
    {
        return [
            'name' => 'مورد للحذف',
            'phone' => '0500000001',
            'email' => null,
            'address' => 'الرياض',
            'commercial_register' => null,
            'tax_number' => null,
            'notes' => null,
        ];
    }

    private function customerData(): array
    {
        return [
            'name' => 'عميل مرتبط',
            'phone' => '0500000002',
            'email' => null,
            'address' => 'الرياض',
            'commercial_register' => null,
            'tax_number' => null,
            'notes' => null,
        ];
    }
}
