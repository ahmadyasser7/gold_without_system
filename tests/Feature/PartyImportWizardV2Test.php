<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Supplier;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** معالج الاستيراد V2: رفع ← مطابقة ← معاينة ← اعتماد. */
class PartyImportWizardV2Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'w-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);
        foreach (['1203' => ['asset', 'debit'], '2203' => ['liability', 'credit'], '2201' => ['liability', 'credit']] as $code => [$t, $n]) {
            AccountingAccount::create(['code' => $code, 'name_ar' => 'مجموعة '.$code, 'account_type' => $t, 'normal_balance' => $n, 'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);
        }

        return $account;
    }

    private function csv(array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'imp').'.csv';
        file_put_contents($path, implode("\n", array_map(fn ($r) => implode(',', $r), $rows)));

        return new UploadedFile($path, 'a.csv', 'text/csv', null, true);
    }

    private function v2(Account $a)
    {
        return $this->actingAs($a)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_page_is_v2_only(): void
    {
        $u = $this->admin();
        $this->v2($u)->get(route('customers.import.wizard'))->assertOk()->assertSee('مطابقة الأعمدة');
        $this->v2($u)->get(route('suppliers.import.wizard'))->assertOk();
    }

    public function test_page_404_in_v1(): void
    {
        $this->actingAs($this->admin())->get(route('customers.import.wizard'))->assertNotFound();
    }

    public function test_full_flow_classifies_and_commits_customers(): void
    {
        $u = $this->admin();
        Customer::create(['name' => 'موجود', 'phone' => '0555000111']);

        $res = $this->v2($u)->post(route('customers.import.analyze'), ['excel_file' => $this->csv([
            ['الاسم', 'الجوال', 'الرصيد الافتتاحي'],
            ['عميل جديد', '0500000001', '100'],
            ['مكرر بالنظام', '0555000111', ''],
            ['بلا جوال', '', ''],
            ['عميل ثان', '0500000002', ''],
        ])])->assertOk()->assertJsonStructure(['token', 'headers', 'suggested', 'total']);
        $token = $res->json('token');
        $sug = $res->json('suggested');
        $this->assertContains('name', $sug);
        $mapping = [];
        foreach ($sug as $i => $f) {
            if ($f) {
                $mapping[$i] = $f;
            }
        }

        $prev = $this->v2($u)->post(route('customers.import.preview'), ['token' => $token, 'mapping' => $mapping])->assertOk();
        $this->assertSame(2, $prev->json('ready'));
        $this->assertSame(1, $prev->json('duplicate'));
        $this->assertSame(1, $prev->json('error'));
        $this->assertSame(1, Customer::count());

        $done = $this->v2($u)->post(route('customers.import.commit'), ['token' => $token, 'mapping' => $mapping])->assertOk();
        $this->assertSame(2, $done->json('created'));
        $this->assertSame(3, Customer::count());
        $this->assertTrue(Customer::where('name', 'عميل جديد')->whereNotNull('accounting_account_id')->exists());
        // الجلسة انتهت بعد الاعتماد
        $this->v2($u)->post(route('customers.import.commit'), ['token' => $token, 'mapping' => $mapping])->assertStatus(410);
    }

    public function test_validation_and_supplier_flow(): void
    {
        $u = $this->admin();
        $this->v2($u)->postJson(route('suppliers.import.analyze'), [])->assertStatus(422);
        $res = $this->v2($u)->post(route('suppliers.import.analyze'), ['excel_file' => $this->csv([["الاسم", "الجوال"], ["مورد جديد", "0500"]])])->assertOk();
        $t = $res->json('token');
        $this->v2($u)->postJson(route('suppliers.import.preview'), ['token' => $t, 'mapping' => [0 => 'phone']])->assertStatus(422); // الاسم غير مطابق
        $this->v2($u)->postJson(route('suppliers.import.commit'), ['token' => $t, 'mapping' => [0 => 'name']])->assertOk()->assertJsonPath('created', 1);
        $this->assertTrue(Supplier::where("name", "مورد جديد")->exists());
    }
}
