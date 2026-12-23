<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetDepreciation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetDepreciationService
{
    public function __construct(private AccountingPostingService $posting) {}

    public function createDraft(Asset $asset, string $depreciationDate, ?string $notes = null): AssetDepreciation
    {
        return DB::transaction(function () use ($asset, $depreciationDate, $notes) {
            $asset = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();
            $date = Carbon::parse($depreciationDate)->startOfDay();

            if ($date->lt($asset->purchase_date)) {
                throw ValidationException::withMessages([
                    'depreciation_date' => 'تاريخ الإهلاك لا يمكن أن يسبق تاريخ شراء الأصل.',
                ]);
            }

            $this->ensureAccountsConfigured($asset);

            if ($asset->depreciations()->where('period_year', $date->year)->exists()) {
                throw ValidationException::withMessages([
                    'depreciation_date' => 'يوجد سجل إهلاك لهذا الأصل عن سنة '.$date->year.' بالفعل.',
                ]);
            }

            $amount = $asset->nextDepreciationAmount();
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'depreciation' => 'اكتمل إهلاك الأصل ووصل إلى القيمة المتبقية المحددة.',
                ]);
            }

            $depreciation = $asset->depreciations()->create([
                'depreciation_date' => $date->toDateString(),
                'period_year' => $date->year,
                'amount' => $amount,
                'status' => 'draft',
                'notes' => $notes,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            $entry = $this->posting->createDraft(
                'إهلاك أصل: '.$asset->name.' عن سنة '.$date->year,
                [
                    [
                        'accounting_account_id' => $asset->depreciation_expense_account_id,
                        'debit' => $amount,
                        'description' => 'مصروف إهلاك '.$asset->name,
                    ],
                    [
                        'accounting_account_id' => $asset->accumulated_depreciation_account_id,
                        'credit' => $amount,
                        'description' => 'مجمع إهلاك '.$asset->name,
                    ],
                ],
                entryDate: $date->toDateString(),
                sourceType: 'asset_depreciation',
                sourceId: $depreciation->id,
            );

            $depreciation->update(['journal_entry_id' => $entry->id]);
            $asset->movements()->create([
                'movement_date' => $date->toDateString(),
                'movement_type' => 'depreciation_draft',
                'amount' => $amount,
                'journal_entry_ids' => [$entry->id],
                'reason' => $notes ?: 'إنشاء مسودة الإهلاك السنوي',
                'created_by_employee_id' => current_employee()?->id,
            ]);

            return $depreciation->fresh(['journalEntry.lines']);
        });
    }

    public function post(AssetDepreciation $depreciation): AssetDepreciation
    {
        return DB::transaction(function () use ($depreciation) {
            $depreciation = AssetDepreciation::with(['asset', 'journalEntry'])
                ->whereKey($depreciation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($depreciation->status !== 'draft') {
                throw ValidationException::withMessages(['depreciation' => 'تم ترحيل سجل الإهلاك مسبقًا.']);
            }

            if (! $depreciation->journalEntry) {
                throw ValidationException::withMessages(['depreciation' => 'قيد مسودة الإهلاك غير موجود.']);
            }

            $remaining = $depreciation->asset->remainingDepreciableAmount();
            if ((float) $depreciation->amount > $remaining + 0.01) {
                throw ValidationException::withMessages([
                    'depreciation' => 'مبلغ الإهلاك يتجاوز الرصيد المتبقي القابل للإهلاك.',
                ]);
            }

            $this->posting->post($depreciation->journalEntry);

            $depreciation->update([
                'status' => 'posted',
                'posted_by_employee_id' => current_employee()?->id,
                'posted_at' => now(),
            ]);

            $depreciation->asset->movements()->create([
                'movement_date' => $depreciation->depreciation_date,
                'movement_type' => 'depreciation_posted',
                'amount' => $depreciation->amount,
                'journal_entry_ids' => [$depreciation->journal_entry_id],
                'reason' => $depreciation->notes ?: 'ترحيل الإهلاك السنوي عن سنة '.$depreciation->period_year,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            return $depreciation->fresh(['journalEntry', 'postedBy']);
        });
    }

    public function refreshDrafts(Asset $asset): void
    {
        $drafts = $asset->depreciations()->where('status', 'draft')->reorder('period_year')->get();
        if ($drafts->isEmpty()) {
            return;
        }

        $remaining = $asset->remainingDepreciableAmount();
        $annual = $asset->annualDepreciationAmount();

        foreach ($drafts as $draft) {
            $amount = round(min($annual, $remaining), 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'depreciation' => 'الإعدادات الجديدة لا تترك مبلغًا قابلًا للإهلاك لمسودة سنة '.$draft->period_year.'.',
                ]);
            }

            $entry = $draft->journalEntry;
            if (! $entry || $entry->status !== 'draft') {
                throw ValidationException::withMessages(['depreciation' => 'تعذر تحديث إحدى مسودات الإهلاك المرتبطة بالأصل.']);
            }

            $draft->update(['amount' => $amount]);
            $entry->lines()->delete();
            $entry->lines()->createMany([
                [
                    'accounting_account_id' => $asset->depreciation_expense_account_id,
                    'line_no' => 1,
                    'description' => 'مصروف إهلاك '.$asset->name,
                    'debit' => $amount,
                    'credit' => 0,
                ],
                [
                    'accounting_account_id' => $asset->accumulated_depreciation_account_id,
                    'line_no' => 2,
                    'description' => 'مجمع إهلاك '.$asset->name,
                    'debit' => 0,
                    'credit' => $amount,
                ],
            ]);
            $remaining = round($remaining - $amount, 2);
        }
    }

    private function ensureAccountsConfigured(Asset $asset): void
    {
        if (! $asset->accumulated_depreciation_account_id || ! $asset->depreciation_expense_account_id) {
            throw ValidationException::withMessages([
                'depreciation' => 'اربط حساب مجمع الإهلاك وحساب مصروف الإهلاك بالأصل أولًا.',
            ]);
        }

        if (! $asset->accumulatedDepreciationAccount?->canAcceptPostings()
            || ! $asset->depreciationExpenseAccount?->canAcceptPostings()) {
            throw ValidationException::withMessages([
                'depreciation' => 'أحد حسابات الإهلاك غير نشط أو لا يقبل الترحيل المباشر.',
            ]);
        }
    }
}
