<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\DailyClosing;
use App\Services\DailyClosingService;
use App\Services\FinancialReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class MonthlyClosingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_month_can_be_closed_reopened_and_closed_again_using_the_same_record(): void
    {
        Carbon::setTestNow('2026-09-08 12:00:00');

        $ledger = AccountingAccount::create([
            'code' => '12079998',
            'name_ar' => 'صندوق اختبار الإقفال الشهري',
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_group' => false,
            'is_active' => true,
        ]);
        $cashAccount = CashAccount::create([
            'name' => 'صندوق الإقفال الشهري',
            'type' => 'cash',
            'ledger_account_id' => $ledger->id,
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $report = Mockery::mock(FinancialReportService::class);
        $report->shouldReceive('generalLedger')
            ->twice()
            ->with($ledger->id, '2026-08-01', '2026-08-31')
            ->andReturn([
                'opening_balance' => 1000,
                'rows' => collect([
                    ['debit' => 500, 'credit' => 0],
                    ['debit' => 0, 'credit' => 200],
                ]),
                'closing_balance' => 1300,
            ]);
        $service = new DailyClosingService($report);

        $closing = $service->closeMonth('2026-08', [$cashAccount->id => 1290], 'الإقفال الأول');

        $this->assertSame('2026-08-31', $closing->closing_date->toDateString());
        $this->assertSame(1000.0, (float) $closing->snapshots->first()->opening_balance);
        $this->assertSame(500.0, (float) $closing->snapshots->first()->total_in);
        $this->assertSame(200.0, (float) $closing->snapshots->first()->total_out);
        $this->assertSame(-10.0, (float) $closing->snapshots->first()->variance);

        try {
            $service->assertDateOpen('2026-08-15');
            $this->fail('A date in the closed month should be rejected.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $service->reopen($closing);
        $service->assertDateOpen('2026-08-15');

        Carbon::setTestNow('2026-09-08 13:00:00');
        $reclosed = $service->closeMonth('2026-08', [$cashAccount->id => 1300], 'الإقفال المعدّل');

        $this->assertSame($closing->id, $reclosed->id);
        $this->assertFalse($reclosed->isReopened());
        $this->assertSame('الإقفال المعدّل', $reclosed->notes);
        $this->assertSame(0.0, (float) $reclosed->snapshots->first()->variance);
        $this->assertSame(1, DailyClosing::count());
        $this->assertDatabaseCount('daily_closing_cash_snapshots', 1);
    }

    public function test_a_month_can_be_reopened_independently_while_a_later_month_stays_closed(): void
    {
        Carbon::setTestNow('2026-09-08 12:00:00');

        $ledger = AccountingAccount::create([
            'code' => '12079997',
            'name_ar' => 'صندوق اختبار الإقفال المستقل',
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_group' => false,
            'is_active' => true,
        ]);
        $cashAccount = CashAccount::create([
            'name' => 'صندوق الإقفال المستقل',
            'type' => 'cash',
            'ledger_account_id' => $ledger->id,
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $report = Mockery::mock(FinancialReportService::class);
        $report->shouldReceive('generalLedger')
            ->with($ledger->id, '2026-08-01', '2026-08-31')
            ->andReturn(['opening_balance' => 0, 'rows' => collect(), 'closing_balance' => 0]);
        $report->shouldReceive('generalLedger')
            ->with($ledger->id, '2026-09-01', '2026-09-30')
            ->andReturn(['opening_balance' => 0, 'rows' => collect(), 'closing_balance' => 0]);
        $service = new DailyClosingService($report);

        $august = $service->closeMonth('2026-08');
        $service->closeMonth('2026-09');

        // كلا الشهرين مُقفلان — أي تاريخ فيهما مرفوض.
        foreach (['2026-08-15', '2026-09-05'] as $date) {
            try {
                $service->assertDateOpen($date);
                $this->fail("Date {$date} in a closed month should be rejected.");
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }

        $hasLaterClosing = $service->reopen($august);

        // فتح أغسطس فقط — يفتح تعديل حركاته، وسبتمبر يضل مقفول باستقلالية تامة.
        $this->assertTrue($hasLaterClosing);
        $service->assertDateOpen('2026-08-15');
        try {
            $service->assertDateOpen('2026-09-05');
            $this->fail('September should remain closed independently of August being reopened.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
    }
}
