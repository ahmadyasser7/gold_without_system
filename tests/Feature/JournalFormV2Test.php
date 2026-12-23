<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** نموذج القيد اليدوي بواجهة V2: الإنشاء، الحفظ والترحيل، الحفظ التلقائي، التعديل (مسودة ومرحَّل). */
class JournalFormV2Test extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    private AccountingAccount $a1;

    private AccountingAccount $a2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = Account::create(['name' => 'مدير', 'email' => 'jf-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $this->account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->account->id, 'is_admin' => true]);
        $now = now();
        $fy = DB::table('accounting_fiscal_years')->insertGetId(['workspace_id' => CurrentWorkspace::id(), 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('accounting_periods')->insert(['workspace_id' => CurrentWorkspace::id(), 'fiscal_year_id' => $fy, 'name' => 'ديسمبر', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        $this->a1 = AccountingAccount::create(['code' => '52001', 'name_ar' => 'مصروفات دعاية', 'account_type' => 'expense', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true, 'allow_manual_entries' => true]);
        $this->a2 = AccountingAccount::create(['code' => '11101', 'name_ar' => 'الصندوق الرئيسي', 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true, 'allow_manual_entries' => true]);
    }

    private function v2()
    {
        return $this->actingAs($this->account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function payload(array $o = []): array
    {
        return $o + ['entry_date' => '2026-12-12', 'description' => 'مصروفات دعاية', 'lines' => [
            ['accounting_account_id' => $this->a1->id, 'description' => 'إعلان', 'debit' => 1200, 'credit' => null],
            ['accounting_account_id' => $this->a2->id, 'description' => null, 'debit' => null, 'credit' => 1200],
        ]];
    }

    public function test_create_page_renders_v2_form_with_accounts(): void
    {
        $this->v2()->get(route('accounting.journal-entries.create'))->assertOk()
            ->assertSee('id="jf"', false)->assertSee('قيد يدوي جديد')->assertSee('"c":"52001"', false)->assertSee('id="bPost"', false)->assertSee('id="dlgImp"', false);
    }

    public function test_store_as_draft_and_as_posted(): void
    {
        $this->v2()->post(route('accounting.journal-entries.store'), $this->payload())->assertRedirect();
        $this->assertSame('draft', AccountingJournalEntry::latest('id')->first()->status);

        $this->v2()->post(route('accounting.journal-entries.store'), $this->payload(['then_post' => 1, 'description' => 'مرحّل مباشرة']))->assertRedirect();
        $e = AccountingJournalEntry::where('description', 'مرحّل مباشرة')->first();
        $this->assertSame('posted', $e->status);
        $this->assertEquals(1200, $e->lines->sum('debit'));
    }

    public function test_autosave_creates_then_updates_draft(): void
    {
        $r = $this->v2()->postJson(route('accounting.journal-entries.autosave'), ['entry_date' => '2026-12-12', 'description' => 'مسودة تلقائية', 'lines' => $this->payload()['lines']])->assertOk()->assertJson(['saved' => true]);
        $id = $r->json('entry_id');
        $this->v2()->postJson(route('accounting.journal-entries.autosave'), ['autosave_entry_id' => $id, 'entry_date' => '2026-12-13', 'description' => 'بعد التعديل', 'lines' => $this->payload()['lines']])->assertOk();
        $this->assertSame('بعد التعديل', AccountingJournalEntry::find($id)->description);
        $this->assertSame(1, AccountingJournalEntry::count());
    }

    public function test_edit_draft_and_post_from_edit(): void
    {
        $this->v2()->post(route('accounting.journal-entries.store'), $this->payload())->assertRedirect();
        $e = AccountingJournalEntry::latest('id')->first();

        $html = $this->v2()->get(route('accounting.journal-entries.edit', $e))->assertOk()->assertSee('تعديل القيد '.$e->entry_no)->getContent();
        $this->assertStringNotContainsString('name="correction_reason"', $html);

        $lines = $e->lines->map(fn ($l) => ['line_id' => $l->id, 'accounting_account_id' => $l->accounting_account_id, 'description' => $l->description, 'debit' => (float) $l->debit ?: null, 'credit' => (float) $l->credit ?: null])->all();
        $lines[0]['debit'] = 1500;
        $lines[1]['credit'] = 1500;
        $this->v2()->put(route('accounting.journal-entries.update', $e), ['entry_date' => '2026-12-12', 'description' => 'معدّل', 'lines' => $lines, 'then_post' => 1])->assertRedirect();
        $e->refresh();
        $this->assertSame('posted', $e->status);
        $this->assertEquals(1500, $e->lines->sum('debit'));
    }

    public function test_edit_posted_requires_reason_field(): void
    {
        $this->v2()->post(route('accounting.journal-entries.store'), $this->payload(['then_post' => 1]))->assertRedirect();
        $e = AccountingJournalEntry::latest('id')->first();
        $this->v2()->get(route('accounting.journal-entries.edit', $e))->assertOk()->assertSee('name="correction_reason"', false)->assertDontSee('id="bPost"', false);
    }

    public function test_show_page_states(): void
    {
        $this->v2()->post(route('accounting.journal-entries.store'), $this->payload())->assertRedirect();
        $e = AccountingJournalEntry::latest('id')->first();
        $html = $this->v2()->get(route('accounting.journal-entries.show', $e))->assertOk()->assertSee('id="bPost"', false)->assertSee('id="dlgCancel"', false)->assertSee('1,200.00')->getContent();
        $this->assertStringContainsString('id="bEdit"', $html);

        $this->v2()->patch(route('accounting.journal-entries.post', $e));
        $this->v2()->get(route('accounting.journal-entries.show', $e))->assertOk()->assertSee('id="bRev"', false)->assertDontSee('id="bPost"', false)->assertDontSee('id="dlgCancel"', false);
    }
}
