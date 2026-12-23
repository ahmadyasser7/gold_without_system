<?php

namespace App\Services;

use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Models\DailyClosing;
use App\Models\DailyClosingCashSnapshot;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyClosingService
{
    public function __construct(private FinancialReportService $financialReport) {}

    /**
     * آخر تاريخ إقفال ما زال ساري (غير مفتوح مجددًا) — كل تاريخ بمستواه أو قبله يُعتبر مُقفل.
     */
    public function lastClosedDate(): ?string
    {
        // max() نتيجة استعلام خام بدون تمرير على cast الموديل، وSQLite يخزّن عمود date
        // بصيغة "Y-m-d H:i:s" رغم تعريفه date — لازم تطبيع الناتج عشان تطابق toDateString()
        // بباقي أنحاء الخدمة (خصوصًا مقارنة == بدالة reopen()).
        $max = DailyClosing::whereNull('reopened_at')->max('closing_date');

        return $max ? Carbon::parse($max)->toDateString() : null;
    }

    /**
     * يرمي خطأ تحقق لو التاريخ ضمن شهر مُقفل حاليًا (بغض النظر عن حالة الأشهر الأخرى —
     * كل شهر يُقفل ويُفتح باستقلالية تامة، بطلب صريح من المستخدم) أو بالمستقبل. تُستدعى من
     * نقطتين: تحقق مبكر بالكنترولرات (تجربة استخدام)، وداخل AccountingPostingService::post()
     * (الحارس الفعلي الملزم لكل حركة تمس صندوقًا، بغض النظر عن مصدرها).
     */
    public function assertDateOpen(string $date, string $field = 'date'): void
    {
        $date = Carbon::parse($date)->toDateString();
        $today = now()->toDateString();

        if ($date > $today) {
            throw ValidationException::withMessages([$field => 'لا يمكن اختيار تاريخ مستقبلي.']);
        }

        $monthEnd = Carbon::parse($date)->endOfMonth()->toDateString();
        $isClosed = DailyClosing::whereDate('closing_date', $monthEnd)->whereNull('reopened_at')->exists();

        if ($isClosed) {
            throw ValidationException::withMessages([$field => 'شهر هذا التاريخ مُقفل — لا يمكن إضافة أو تعديل حركة نقدية عليه قبل فتح إقفاله.']);
        }
    }

    /**
     * حسابات الأستاذ المرتبطة بصناديق — تُستخدم لتحديد هل قيد معيّن يحرّك صندوقًا فعليًا.
     *
     * صناديق المعارض (exhibition_id غير فارغ) مستثناة عمدًا: ما فيها قيود GL فعلية قبل إقفال
     * المعرض (فلسفة الترحيل المؤجل)، فإدراج حساب أستاذها هنا كان يخلّي أي قيد يمسّه يُحتسب
     * "يمسّ صندوقًا" رغم عدم وجود حركة نقدية GL فعلية عليه أثناء نشاط المعرض.
     *
     * @return array<int, int>
     */
    public function cashLedgerAccountIds(): array
    {
        return CashAccount::whereNotNull('ledger_account_id')->whereNull('exhibition_id')->pluck('ledger_account_id')->all();
    }

    public function entryTouchesCash(AccountingJournalEntry $entry): bool
    {
        $cashIds = $this->cashLedgerAccountIds();
        if (empty($cashIds)) {
            return false;
        }

        $entry->loadMissing('lines');

        return $entry->lines->contains(fn ($line) => in_array($line->accounting_account_id, $cashIds, true));
    }

    /**
     * رصيد افتتاحي/إجمالي داخل/إجمالي خارج/رصيد متوقع لصندوق بتاريخ معيّن، مبني على
     * FinancialReportService::generalLedger (نفس مصدر الحقيقة المستخدم بباقي التقارير المالية).
     *
     * @return array{opening_balance: float, total_in: float, total_out: float, expected_closing_balance: float}
     */
    public function computeSnapshotFor(CashAccount $account, string $asOfDate): array
    {
        return $this->computeSnapshotForPeriod($account, $asOfDate, $asOfDate);
    }

    /**
     * @return array{opening_balance: float, total_in: float, total_out: float, expected_closing_balance: float}
     */
    public function computeSnapshotForPeriod(CashAccount $account, string $fromDate, string $toDate): array
    {
        if (! $account->ledger_account_id) {
            return ['opening_balance' => 0.0, 'total_in' => 0.0, 'total_out' => 0.0, 'expected_closing_balance' => 0.0];
        }

        $ledger = $this->financialReport->generalLedger($account->ledger_account_id, $fromDate, $toDate);

        return [
            'opening_balance' => (float) $ledger['opening_balance'],
            'total_in' => round((float) collect($ledger['rows'])->sum('debit'), 2),
            'total_out' => round((float) collect($ledger['rows'])->sum('credit'), 2),
            'expected_closing_balance' => (float) $ledger['closing_balance'],
        ];
    }

    /**
     * إقفال شهر كامل. عند إعادة إقفال شهر سبق فتحه نحدّث نفس السجل ونعيد بناء
     * اللقطات، حتى يبقى لكل شهر سجل رقابي واحد بلا تكرار.
     *
     * @param  array<int, float>  $countedBalances  cash_account_id => الرصيد المعدود فعليًا
     */
    public function closeMonth(string $month, array $countedBalances = [], ?string $notes = null): DailyClosing
    {
        [$periodStart, $periodEnd] = $this->monthBounds($month);

        if ($periodStart->greaterThan(now()->startOfMonth())) {
            throw ValidationException::withMessages(['closing_month' => 'لا يمكن إقفال شهر مستقبلي.']);
        }

        return DB::transaction(function () use ($periodStart, $periodEnd, $countedBalances, $notes) {
            $closing = DailyClosing::whereDate('closing_date', $periodEnd->toDateString())->lockForUpdate()->first();

            if ($closing && ! $closing->isReopened()) {
                throw ValidationException::withMessages(['closing_month' => 'هذا الشهر مُقفل بالفعل.']);
            }

            $attributes = [
                'closed_by_employee_id' => current_employee()?->id,
                'closed_at' => now(),
                'reopened_by_employee_id' => null,
                'reopened_at' => null,
                'notes' => $notes,
            ];

            if ($closing) {
                $closing->update($attributes);
                $closing->snapshots()->delete();
            } else {
                $closing = DailyClosing::create(['closing_date' => $periodEnd->toDateString(), ...$attributes]);
            }

            // صناديق المعارض مستثناة من الإقفال الشهري لنفس السبب أعلاه (cashLedgerAccountIds) —
            // لو أُدرجت هنا كانت تولّد "فرق جرد" شهري وهمي لأن رصيدها المحاسبي (GL) يبقى صفرًا
            // تقريبًا قبل إقفال المعرض رغم وجود نقدية تشغيلية فعلية بالصندوق.
            foreach (CashAccount::where('is_active', true)->whereNull('exhibition_id')->get() as $account) {
                $snapshot = $this->computeSnapshotForPeriod(
                    $account,
                    $periodStart->toDateString(),
                    $periodEnd->toDateString(),
                );
                $counted = array_key_exists($account->id, $countedBalances) && $countedBalances[$account->id] !== null
                    ? round((float) $countedBalances[$account->id], 2)
                    : null;

                DailyClosingCashSnapshot::create([
                    'daily_closing_id' => $closing->id,
                    'cash_account_id' => $account->id,
                    'opening_balance' => $snapshot['opening_balance'],
                    'total_in' => $snapshot['total_in'],
                    'total_out' => $snapshot['total_out'],
                    'expected_closing_balance' => $snapshot['expected_closing_balance'],
                    'counted_balance' => $counted,
                    'variance' => $counted !== null ? round($counted - $snapshot['expected_closing_balance'], 2) : null,
                ]);
            }

            return $closing->load('snapshots.cashAccount');
        });
    }

    /**
     * غلاف توافق للنداءات القديمة: صار الإقفال الحالي شهريًا.
     */
    public function closeToday(array $countedBalances = [], ?string $notes = null): DailyClosing
    {
        return $this->closeMonth(now()->format('Y-m'), $countedBalances, $notes);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function monthBounds(string $month): array
    {
        try {
            $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        } catch (\Throwable) {
            throw ValidationException::withMessages(['closing_month' => 'صيغة الشهر غير صحيحة.']);
        }

        return [$start, $start->copy()->endOfMonth()];
    }

    /**
     * فتح إقفال مجددًا — بأي وقت ولأي شهر (بلا تقييد بالترتيب الزمني)، بطلب صريح من
     * المستخدم. يرجع true لو فيه إقفال شهر لاحق ما زال ساري (تنبيه لواجهة المستخدم فقط:
     * لقطاته حُسبت على افتراض إن هذا الشهر نهائي، فقد تحتاج مراجعة/إعادة إقفال بعد التعديل).
     */
    public function reopen(DailyClosing $closing): bool
    {
        if ($closing->isReopened()) {
            throw ValidationException::withMessages(['closing' => 'هذا الإقفال مفتوح بالفعل.']);
        }

        $hasLaterClosing = DailyClosing::whereNull('reopened_at')
            ->where('closing_date', '>', $closing->closing_date)
            ->exists();

        $closing->update([
            'reopened_by_employee_id' => current_employee()?->id,
            'reopened_at' => now(),
        ]);

        return $hasLaterClosing;
    }
}
