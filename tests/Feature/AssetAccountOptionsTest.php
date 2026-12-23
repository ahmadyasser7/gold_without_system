<?php

namespace Tests\Feature;

use App\Http\Controllers\AssetController;
use App\Services\AssetAccountProvisioningService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssetAccountOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_form_lists_nested_fixed_asset_accounts_and_excludes_current_and_depreciation_accounts(): void
    {
        $workspaceId = CurrentWorkspace::id();
        $assets = $this->account($workspaceId, null, '1', 'الأصول', true, 1);
        $fixedAssets = $this->account($workspaceId, $assets, '11', 'الأصول الثابتة', true, 2);
        $fixedAssetGroup = $this->account($workspaceId, $fixedAssets, '1101', 'الأصول غير المتداولة', true, 3);
        $furniture = $this->account($workspaceId, $fixedAssetGroup, '11010001', 'الأثاث', false, 4);
        $depreciationGroup = $this->account($workspaceId, $fixedAssets, '1102', 'مجمع الاهلاك', true, 3);
        $depreciation = $this->account($workspaceId, $depreciationGroup, '11020001', 'مجمع اهلاك الأثاث', false, 4);
        $expenses = $this->account($workspaceId, null, '5', 'المصروفات', true, 1, 'expense');
        $depreciationExpenses = $this->account($workspaceId, $expenses, '52', 'الإهلاكات', true, 2, 'expense');
        $furnitureExpense = $this->account($workspaceId, $depreciationExpenses, '52010003', 'اهلاك الأثاث', false, 4, 'expense');
        $currentAssets = $this->account($workspaceId, $assets, '12', 'الأصول المتداولة', true, 2);
        $cash = $this->account($workspaceId, $currentAssets, '12070001', 'الصندوق الرئيسي', false, 3);

        $view = app(AssetController::class)->index(Request::create('/assets'));
        $accountIds = $view->getData()['accounts']->pluck('id')->all();

        $this->assertSame([$furniture], $accountIds);
        $this->assertNotContains($depreciation, $accountIds);
        $this->assertNotContains($cash, $accountIds);
        $this->assertSame([$depreciation], $view->getData()['accumulatedDepreciationAccounts']->pluck('id')->all());
        $this->assertSame([$furnitureExpense], $view->getData()['depreciationExpenseAccounts']->pluck('id')->all());
    }

    public function test_asset_create_numbers_are_displayed_and_normalized_as_english_digits(): void
    {
        $controller = app(AssetController::class);
        $method = new \ReflectionMethod($controller, 'englishNumber');

        $this->assertSame('1234.50', $method->invoke($controller, '١٬٢٣٤٫٥٠'));
        $this->assertSame('250.75', $method->invoke($controller, '۲۵۰٫۷۵'));

        $view = file_get_contents(resource_path('views/assets/index.blade.php'));
        $this->assertSame(8, substr_count($view, ' data-english-number '));
        $this->assertStringContainsString('name="cost" value="{{ old(\'cost\') }}" inputmode="decimal"', $view);
        $this->assertStringContainsString('name="residual_value"', $view);
        $this->assertStringContainsString('lang="en" dir="ltr"', $view);
    }

    public function test_asset_accounts_can_be_created_quickly_under_the_correct_groups(): void
    {
        $workspaceId = CurrentWorkspace::id();
        $assets = $this->account($workspaceId, null, '1', 'الأصول', true, 1);
        $fixedAssets = $this->account($workspaceId, $assets, '11', 'الأصول الثابتة غير المتداولة', true, 2);
        $accumulated = $this->account($workspaceId, $fixedAssets, '1102', 'مجمع الإهلاك', true, 3);
        $expenses = $this->account($workspaceId, null, '5', 'المصروفات', true, 1, 'expense');
        $depreciationExpenses = $this->account($workspaceId, $expenses, '52', 'مصروفات الإهلاك', true, 2, 'expense');

        $service = app(AssetAccountProvisioningService::class);
        $assetAccount = $service->createAccount('asset', $fixedAssets, 'أثاث جديد');
        $accumulatedAccount = $service->createAccount('accumulated', $accumulated, 'مجمع إهلاك أثاث جديد');
        $expenseAccount = $service->createAccount('expense', $depreciationExpenses, 'مصروف إهلاك أثاث جديد');

        $this->assertSame('debit', $assetAccount->normal_balance);
        $this->assertSame('credit', $accumulatedAccount->normal_balance);
        $this->assertSame('expense', $expenseAccount->account_type);
        $this->assertTrue($service->parentOptions('asset')->contains('id', $fixedAssets));
        $this->assertTrue($service->parentOptions('accumulated')->contains('id', $accumulated));
    }

    private function account(int $workspaceId, ?int $parentId, string $code, string $name, bool $isGroup, int $level, string $type = 'asset'): int
    {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $workspaceId,
            'parent_id' => $parentId,
            'code' => $code,
            'name_ar' => $name,
            'account_type' => $type,
            'normal_balance' => 'debit',
            'is_group' => $isGroup,
            'is_system' => false,
            'allow_manual_entries' => ! $isGroup,
            'level' => $level,
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
