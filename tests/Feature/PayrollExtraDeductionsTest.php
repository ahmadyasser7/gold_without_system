<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\PayrollRunLine;
use App\Models\Setting;
use App\Services\PayrollPostingService;
use App\Services\PayrollRunService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * مسيّر الرواتب: ثلاثة أعمدة خصم يدوية (سلفة، غرامات تأخير، أخرى) والصافي = الإجمالي − التأمينات − الثلاثة.
 */
class PayrollExtraDeductionsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'pay-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account);
    }

    private function account(string $code, string $name): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code, 'name_ar' => $name, 'account_type' => 'liability', 'normal_balance' => 'credit',
            'is_group' => false, 'is_system' => false, 'allow_manual_entries' => true,
            'level' => 4, 'sort_order' => 0, 'is_active' => true,
        ]);
    }

    private function configureBaseAccounts(): void
    {
        Setting::current()->update([
            'payroll_expense_account_id' => $this->account('52010001', 'مصروف الرواتب')->id,
            'payroll_payable_account_id' => $this->account('22010001', 'رواتب مستحقة')->id,
            'gosi_payable_account_id' => $this->account('22010002', 'تأمينات مستحقة')->id,
            'gosi_company_expense_account_id' => $this->account('52010002', 'مصروف تأمينات')->id,
            'employee_advances_account_id' => $this->account('12010001', 'سلف الموظفين')->id,
        ]);
    }

    private function makeRun(): PayrollRun
    {
        Employee::factory()->create(['name' => 'أحمد', 'base_salary' => 5000, 'housing_allowance' => 1000]);
        Employee::factory()->create(['name' => 'سالم', 'base_salary' => 3000]);

        return app(PayrollRunService::class)->generate('2026-11-01', '2026-11-30');
    }

    private function lineFor(PayrollRun $run, string $name): PayrollRunLine
    {
        return $run->lines()->get()->first(fn ($l) => $l->employee->name === $name);
    }

    private function payload(PayrollRun $run, array $byName): array
    {
        $data = ['advance_deduction' => [], 'late_penalty_deduction' => [], 'other_deduction' => []];
        foreach ($run->lines()->get() as $line) {
            [$a, $l, $o] = $byName[$line->employee->name] ?? [0, 0, 0];
            $data['advance_deduction'][$line->id] = $a;
            $data['late_penalty_deduction'][$line->id] = $l;
            $data['other_deduction'][$line->id] = $o;
        }

        return $data;
    }

    public function test_generated_lines_default_new_deductions_to_zero(): void
    {
        $run = $this->makeRun();

        foreach ($run->lines as $line) {
            $this->assertSame(0.0, (float) $line->late_penalty_deduction);
            $this->assertSame(0.0, (float) $line->other_deduction);
        }
        $this->assertSame(6000.0, (float) $this->lineFor($run, 'أحمد')->net_amount);
    }

    public function test_update_saves_three_deductions_and_recalculates_net(): void
    {
        $run = $this->makeRun();

        $this->admin()->put(route('payroll-runs.update', $run), $this->payload($run, ['أحمد' => [100, 50, 25.5]]))
            ->assertSessionHasNoErrors()->assertSessionHas('status');

        $line = $this->lineFor($run, 'أحمد')->fresh();
        $this->assertSame(100.0, (float) $line->advance_deduction);
        $this->assertSame(50.0, (float) $line->late_penalty_deduction);
        $this->assertSame(25.5, (float) $line->other_deduction);
        $this->assertSame(5824.5, (float) $line->net_amount);
        $this->assertSame(3000.0, (float) $this->lineFor($run, 'سالم')->fresh()->net_amount);
    }

    public function test_negative_amounts_are_rejected(): void
    {
        $run = $this->makeRun();

        $this->admin()->put(route('payroll-runs.update', $run), $this->payload($run, ['أحمد' => [0, -5, 0]]))
            ->assertSessionHasErrors('late_penalty_deduction.'.$this->lineFor($run, 'أحمد')->id);
    }

    public function test_update_rejects_negative_net_naming_the_employee_and_saves_nothing(): void
    {
        $run = $this->makeRun();

        $response = $this->admin()->put(route('payroll-runs.update', $run), $this->payload($run, [
            'أحمد' => [100, 0, 0],
            'سالم' => [1000, 2000, 500],
        ]));

        $response->assertSessionHas('error');
        $this->assertStringContainsString('سالم', session('error'));
        $this->assertSame(0.0, (float) $this->lineFor($run, 'أحمد')->fresh()->advance_deduction);
        $this->assertSame(3000.0, (float) $this->lineFor($run, 'سالم')->fresh()->net_amount);
    }

    public function test_posting_creates_balanced_entry_with_new_credit_lines(): void
    {
        $this->configureBaseAccounts();
        $late = $this->account('42010001', 'إيراد غرامات التأخير');
        $other = $this->account('42010002', 'إيراد خصومات أخرى');
        Setting::current()->update(['late_penalties_account_id' => $late->id, 'other_deductions_account_id' => $other->id]);

        $run = $this->makeRun();
        $this->admin()->put(route('payroll-runs.update', $run), $this->payload($run, [
            'أحمد' => [100, 50, 25],
            'سالم' => [0, 30, 10],
        ]))->assertSessionHasNoErrors();

        $posted = app(PayrollPostingService::class)->post($run->fresh());

        $this->assertSame('posted', $posted->status);
        $entry = $posted->journalEntry->load('lines');
        $this->assertEqualsWithDelta(
            (float) $entry->lines->sum('debit'),
            (float) $entry->lines->sum('credit'),
            0.001
        );
        $this->assertEqualsWithDelta(9000.0, (float) $entry->lines->sum('debit'), 0.001);

        $this->assertEqualsWithDelta(80.0, (float) $entry->lines->firstWhere('accounting_account_id', $late->id)->credit, 0.001);
        $this->assertEqualsWithDelta(35.0, (float) $entry->lines->firstWhere('accounting_account_id', $other->id)->credit, 0.001);
    }

    public function test_posting_without_new_accounts_fails_with_arabic_error_when_amounts_exist(): void
    {
        $this->configureBaseAccounts();
        $run = $this->makeRun();
        $this->admin()->put(route('payroll-runs.update', $run), $this->payload($run, ['أحمد' => [0, 40, 0]]));

        try {
            app(PayrollPostingService::class)->post($run->fresh());
            $this->fail('expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame('حساب "غرامات التأخير" غير مُهيّأ — اضبطه من إعدادات حسابات الرواتب أولًا.', $e->errors()['settings'][0]);
        }
        $this->assertSame('draft', $run->fresh()->status);

        $this->admin()->put(route('payroll-runs.update', $run), $this->payload($run, ['أحمد' => [0, 0, 15]]));
        try {
            app(PayrollPostingService::class)->post($run->fresh());
            $this->fail('expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('الخصومات الأخرى', $e->errors()['settings'][0]);
        }
    }

    public function test_posting_with_zero_new_deductions_needs_no_new_accounts(): void
    {
        $this->configureBaseAccounts();
        $run = $this->makeRun();

        $posted = app(PayrollPostingService::class)->post($run);

        $this->assertSame('posted', $posted->status);
        $entry = $posted->journalEntry->load('lines');
        $this->assertEqualsWithDelta((float) $entry->lines->sum('debit'), (float) $entry->lines->sum('credit'), 0.001);
    }

    public function test_posting_rejects_a_line_with_negative_net_naming_the_employee(): void
    {
        $this->configureBaseAccounts();
        $run = $this->makeRun();
        $line = $this->lineFor($run, 'سالم');
        // تجاوز واجهة الحفظ (بيانات قديمة/تعديل مباشر): الترحيل نفسه يحمي القيد من عدم التوازن.
        $line->update(['other_deduction' => 9000, 'net_amount' => -6000]);

        try {
            app(PayrollPostingService::class)->post($run->fresh());
            $this->fail('expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('سالم', $e->errors()['run'][0]);
        }
        $this->assertSame('draft', $run->fresh()->status);
        $this->assertNull($run->fresh()->journal_entry_id);
    }

    public function test_show_renders_all_three_columns_and_inputs_in_draft(): void
    {
        $run = $this->makeRun();

        $this->admin()->get(route('payroll-runs.show', $run))->assertOk()
            ->assertSee('خصم سلفة')->assertSee('خصم غرامات تأخير')->assertSee('خصومات أخرى')
            ->assertSee('name="other_deduction['.$this->lineFor($run, 'أحمد')->id.']"', false)
            ->assertSee('name="late_penalty_deduction['.$this->lineFor($run, 'أحمد')->id.']"', false);
    }

    public function test_show_marks_negative_net_red_and_posted_run_is_read_only(): void
    {
        $this->configureBaseAccounts();
        $run = $this->makeRun();
        $this->lineFor($run, 'سالم')->update(['other_deduction' => 4000, 'net_amount' => -1000]);

        $this->admin()->get(route('payroll-runs.show', $run))->assertOk()->assertSee('text-red-600', false);

        $this->lineFor($run, 'سالم')->update(['other_deduction' => 0, 'net_amount' => 3000]);
        app(PayrollPostingService::class)->post($run->fresh());

        $this->admin()->get(route('payroll-runs.show', $run))->assertOk()
            ->assertDontSee('name="late_penalty_deduction[', false)->assertDontSee('name="other_deduction[', false);

        $this->admin()->put(route('payroll-runs.update', $run), $this->payload($run, ['أحمد' => [0, 99, 0]]))
            ->assertSessionHas('error');
        $this->assertSame(0.0, (float) $this->lineFor($run, 'أحمد')->fresh()->late_penalty_deduction);
    }

    public function test_settings_save_the_two_new_accounts(): void
    {
        $late = $this->account('42010001', 'غرامات');
        $other = $this->account('42010002', 'أخرى');

        $this->admin()->get(route('settings.payroll-accounts'))->assertOk()
            ->assertSee('حساب غرامات التأخير')->assertSee('حساب الخصومات الأخرى');

        $this->admin()->put(route('settings.payroll-accounts.update'), [
            'late_penalties_account_id' => $late->id,
            'other_deductions_account_id' => $other->id,
        ])->assertSessionHasNoErrors();

        $setting = Setting::current()->fresh();
        $this->assertSame($late->id, $setting->late_penalties_account_id);
        $this->assertSame($other->id, $setting->other_deductions_account_id);

        $this->admin()->put(route('settings.payroll-accounts.update'), ['late_penalties_account_id' => 999999])
            ->assertSessionHasErrors('late_penalties_account_id');
    }
}
