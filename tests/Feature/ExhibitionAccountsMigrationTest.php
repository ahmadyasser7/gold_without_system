<?php

namespace Tests\Feature;

use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExhibitionAccountsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_the_missing_accounts_without_touching_existing_ones_and_is_idempotent(): void
    {
        $ws = CurrentWorkspace::id();
        $expenses = $this->account($ws, null, '61', 'المصروفات الأخرى');
        $this->account($ws, null, '2205', 'دائنون متنوعون');
        $this->account($ws, null, '4101', 'المبيعات');
        // حساب موجود بنفس الكود: لا يُلمس ولا يتكرر
        $existing = $this->account($ws, $expenses, '41010006', 'اسم مخصص من المستخدم');

        $migration = require base_path('database/migrations/2026_10_19_100000_add_exhibition_accounts_to_existing_charts.php');
        $migration->up();
        $migration->up();

        $codes = DB::table('accounting_accounts')->where('workspace_id', $ws)->pluck('code')->all();
        $this->assertContains('6120', $codes);
        $this->assertContains('612013', $codes);
        $this->assertContains('22050016', $codes);
        // 4103 غير موجود: لا يُنشأ حساب تكلفة المعارض بلا أب
        $this->assertNotContains('41030002', $codes);
        $this->assertSame(1, DB::table('accounting_accounts')->where('code', '41010006')->count());
        $this->assertSame('اسم مخصص من المستخدم', DB::table('accounting_accounts')->where('id', $existing)->value('name_ar'));
        $this->assertSame(1, DB::table('accounting_accounts')->where('code', '6120')->count());
        $this->assertSame(
            DB::table('accounting_accounts')->where('code', '6120')->value('id'),
            DB::table('accounting_accounts')->where('code', '612001')->value('parent_id'),
        );
    }

    private function account(int $ws, ?int $parent, string $code, string $name): int
    {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $ws, 'parent_id' => $parent, 'code' => $code, 'name_ar' => $name, 'account_type' => 'liability',
            'normal_balance' => 'credit', 'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 2,
            'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
