<?php

namespace App\Services;

use App\Models\PayrollRun;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollPostingService
{
    public function __construct(private AccountingPostingService $posting) {}

    public function post(PayrollRun $run): PayrollRun
    {
        if ($run->status !== 'draft') {
            throw ValidationException::withMessages(['run' => 'هذا المسيّر مُرحّل بالفعل.']);
        }

        $run->load("columns", "lines.extraAmounts.column");
        $lines = $run->lines;
        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['run' => 'المسيّر ما فيه أي سطر رواتب.']);
        }

        // صافي سالب = الخصومات أكبر من الإجمالي: القيد ما يتوازن (الأسطر <= 0 تُتجاوز بالدائن) فنرفض بوضوح.
        foreach ($lines as $line) {
            [$xa, $xd] = $line->extraTotals();
            $net = round((float) $line->gross_amount - (float) $line->gosi_employee_amount
                - (float) $line->advance_deduction - (float) $line->late_penalty_deduction - (float) $line->other_deduction + $xa - $xd, 2);
            if ($net < 0 || (float) $line->net_amount < 0) {
                throw ValidationException::withMessages(['run' => 'لا يمكن الترحيل: خصومات الموظف "'.$line->employee->label().'" أكبر من إجمالي راتبه فيصير الصافي سالبًا — صحّح الخصومات أولًا.']);
            }
        }

        $setting = Setting::current();

        $totalGross = (float) $lines->sum('gross_amount');
        $totalGosiCompany = (float) $lines->sum('gosi_company_amount');
        $totalGosiTotal = (float) $lines->sum('gosi_employee_amount') + $totalGosiCompany;
        $totalAdvances = (float) $lines->sum('advance_deduction');
        $totalLatePenalties = (float) $lines->sum('late_penalty_deduction');
        $totalOtherDeductions = (float) $lines->sum('other_deduction');

        $entryLines = [];

        $entryLines[] = [
            'accounting_account_id' => $this->requireAccount($setting->payroll_expense_account_id, 'مصروف الرواتب والبدلات'),
            'debit' => $totalGross,
            'description' => 'إجمالي رواتب وبدلات وعمولات المسيّر',
        ];

        if ($totalGosiCompany > 0) {
            $entryLines[] = [
                'accounting_account_id' => $this->requireAccount($setting->gosi_company_expense_account_id, 'مصروف حصة الشركة بالتأمينات'),
                'debit' => $totalGosiCompany,
                'description' => 'حصة الشركة بالتأمينات الاجتماعية',
            ];
        }

        foreach ($lines as $line) {
            if ((float) $line->net_amount <= 0) {
                continue;
            }

            $entryLines[] = [
                'accounting_account_id' => $this->requireAccount($setting->payroll_payable_account_id, 'رواتب مستحقة'),
                'credit' => (float) $line->net_amount,
                'party_type' => 'employee',
                'party_id' => $line->employee_id,
                'description' => 'صافي راتب '.$line->employee->label(),
            ];
        }

        if ($totalGosiTotal > 0) {
            $entryLines[] = [
                'accounting_account_id' => $this->requireAccount($setting->gosi_payable_account_id, 'تأمينات اجتماعية مستحقة'),
                'credit' => $totalGosiTotal,
                'description' => 'إجمالي التأمينات الاجتماعية المستحقة (حصة الموظفين وحصة الشركة)',
            ];
        }

        if ($totalAdvances > 0) {
            // سطر لكل موظف عليه خصم سلفة، موسوم به، حتى ينزل رصيد سلفته ويظهر الخصم في كشف حسابه.
            $advancesAccountId = $this->requireAccount($setting->employee_advances_account_id, 'سلف وعهد الموظفين');
            foreach ($lines as $line) {
                $advance = (float) $line->advance_deduction;
                if ($advance <= 0) {
                    continue;
                }

                $entryLines[] = [
                    'accounting_account_id' => $advancesAccountId,
                    'credit' => $advance,
                    'party_type' => 'employee',
                    'party_id' => $line->employee_id,
                    'description' => 'سلفة مخصومة من راتب '.$line->employee->label(),
                ];
            }
        }

        if ($totalLatePenalties > 0) {
            $entryLines[] = [
                'accounting_account_id' => $this->requireAccount($setting->late_penalties_account_id, 'غرامات التأخير'),
                'credit' => $totalLatePenalties,
                'description' => 'غرامات تأخير مخصومة من الرواتب',
            ];
        }

        if ($totalOtherDeductions > 0) {
            $entryLines[] = [
                'accounting_account_id' => $this->requireAccount($setting->other_deductions_account_id, 'الخصومات الأخرى'),
                'credit' => $totalOtherDeductions,
                'description' => 'خصومات أخرى مخصومة من الرواتب',
            ];
        }

        // الأعمدة المخصّصة: الإضافة مدين على حسابها، والخصم دائن على حسابها (مجمّعة لكل عمود).
        foreach ($run->columns as $col) {
            $tot = round((float) $col->amounts()->sum("amount"), 2);
            if ($tot <= 0) { continue; }
            $entryLines[] = $col->isAddition()
                ? ["accounting_account_id" => $col->accounting_account_id, "debit" => $tot, "description" => "إضافة للرواتب: ".$col->name]
                : ["accounting_account_id" => $col->accounting_account_id, "credit" => $tot, "description" => "خصم من الرواتب: ".$col->name];
        }

        return DB::transaction(function () use ($run, $entryLines) {
            $entry = $this->posting->createDraft(
                'مسيّر رواتب '.$run->period_start->format('Y-m-d').' إلى '.$run->period_end->format('Y-m-d'),
                $entryLines,
                entryDate: now()->toDateString(),
                sourceType: 'payroll_run',
                sourceId: $run->id,
            );
            $this->posting->post($entry);

            $run->update([
                'journal_entry_id' => $entry->id,
                'status' => 'posted',
                'posted_by_employee_id' => current_employee()?->id,
                'posted_at' => now(),
            ]);

            return $run->fresh('lines');
        });
    }

    private function requireAccount(?int $accountId, string $label): int
    {
        if (! $accountId) {
            throw ValidationException::withMessages(['settings' => 'حساب "'.$label.'" غير مُهيّأ — اضبطه من إعدادات حسابات الرواتب أولًا.']);
        }

        return $accountId;
    }
}
