<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\Workspace;
use App\Http\Middleware\ResolveApiWorkspace;
use App\Support\CurrentEmployee;
use App\Support\CurrentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WorkspaceAccessIsolationTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['sqlite', 'central'];

    public function test_non_admin_employee_without_page_grants_is_denied_catalogued_pages(): void
    {
        [$account, $workspace] = $this->accountWithEmployee(isAdmin: false);

        $this->actingAs($account)
            ->withSession(['current_workspace_id' => $workspace->id])
            ->get(route('customers.index'))
            ->assertForbidden();
    }

    public function test_employee_creation_does_not_link_an_existing_account_to_current_workspace(): void
    {
        [$adminAccount, $workspace] = $this->accountWithEmployee(isAdmin: true);
        $existing = Account::create([
            'name' => 'Existing Account',
            'email' => 'existing@example.test',
            'password' => 'password123',
        ]);

        $this->actingAs($adminAccount)
            ->withSession(['current_workspace_id' => $workspace->id])
            ->from(route('employees.create'))
            ->post(route('employees.store'), [
                'name' => 'Existing Employee',
                'email' => $existing->email,
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'is_active' => '1',
            ])
            ->assertRedirect(route('employees.create'))
            ->assertSessionHasErrors('email');

        $this->assertFalse(
            $existing->workspaces()->where('workspaces.id', $workspace->id)->exists()
        );
    }

    public function test_store_api_middleware_sets_workspace_from_active_employee_token(): void
    {
        [$account, $workspace] = $this->accountWithEmployee(isAdmin: true);
        $employee = Employee::where('account_id', $account->id)->firstOrFail();

        CurrentWorkspace::set(null);
        CurrentEmployee::set(null);

        $request = Request::create('/api/store/catalog', 'GET');
        $request->setUserResolver(fn () => $employee);

        $response = (new ResolveApiWorkspace())->handle($request, fn () => response('ok'));

        $this->assertSame('ok', $response->getContent());
        $this->assertSame($workspace->id, CurrentWorkspace::id());
        $this->assertSame($employee->id, CurrentEmployee::get()?->id);
    }

    private function accountWithEmployee(bool $isAdmin): array
    {
        $this->ensureWorkspaceTables();

        $workspaceData = [
            'name' => 'Security Workspace '.uniqid(),
            'slug' => 'security-workspace-'.uniqid(),
            'is_active' => true,
        ];

        if (Schema::connection('central')->hasColumn('workspaces', 'type')) {
            $workspaceData['type'] = 'sub';
        }

        $workspace = Workspace::create($workspaceData);

        CurrentWorkspace::set($workspace);

        $account = Account::create([
            'name' => 'Security Account '.uniqid(),
            'email' => 'security_'.uniqid().'@example.test',
            'password' => 'password123',
        ]);

        $workspace->accounts()->attach($account->id, ['is_owner' => $isAdmin]);

        Employee::create([
            'account_id' => $account->id,
            'name' => $account->name,
            'email' => $account->email,
            'password' => Hash::make('password123'),
            'is_active' => true,
            'is_admin' => $isAdmin,
        ]);

        return [$account, $workspace];
    }

    private function ensureWorkspaceTables(): void
    {
        if (! Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id');
                $table->unsignedBigInteger('account_id')->nullable();
                $table->string('name');
                $table->string('email');
                $table->string('password');
                $table->boolean('is_active')->default(true);
                $table->boolean('is_admin')->default(false);
                $table->unsignedBigInteger('role_id')->nullable();
                $table->decimal('base_salary', 12, 2)->default(0);
                $table->decimal('housing_allowance', 12, 2)->default(0);
                $table->decimal('transport_allowance', 12, 2)->default(0);
                $table->decimal('meal_allowance', 12, 2)->default(0);
                $table->decimal('phone_allowance', 12, 2)->default(0);
                $table->boolean('gosi_enabled')->default(false);
                $table->decimal('gosi_employee_percent', 5, 2)->nullable();
                $table->decimal('gosi_company_percent', 5, 2)->nullable();
                $table->boolean('medical_insurance_enabled')->default(false);
                $table->decimal('medical_insurance_monthly_cost', 12, 2)->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('employee_page_permissions')) {
            Schema::create('employee_page_permissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id');
                $table->unsignedBigInteger('employee_id');
                $table->string('page_key');
                $table->json('actions');
                $table->timestamps();
                $table->unique(['employee_id', 'page_key']);
            });
        }
    }
}
