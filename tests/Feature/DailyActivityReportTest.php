<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\PaymentVoucher;
use App\Models\PurchaseInvoice;
use App\Models\ReceiptVoucher;
use App\Models\SalesInvoice;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyActivityReportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'da-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function seedDay(string $day): void
    {
        SalesInvoice::forceCreate(['invoice_no' => 'SI-T-1', 'walk_in_name' => 'عميل اليوم', 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 100, 'tax' => 15, 'total' => 115, 'posted_at' => $day.' 10:00:00']);
        SalesInvoice::forceCreate(['invoice_no' => 'SI-T-2', 'walk_in_name' => 'ملغاة', 'status' => 'canceled', 'tax_mode' => 'exclusive', 'subtotal' => 999, 'tax' => 0, 'total' => 999, 'posted_at' => $day.' 11:00:00']);
        SalesInvoice::forceCreate(['invoice_no' => 'SI-T-3', 'walk_in_name' => 'يوم آخر', 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 500, 'tax' => 0, 'total' => 500, 'posted_at' => '2020-01-01 10:00:00']);
        PurchaseInvoice::forceCreate(['invoice_no' => 'PI-T-1', 'party_type' => 'customer', 'walk_in_name' => 'بائع', 'invoice_date' => $day, 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 40, 'tax_amount' => 6, 'total' => 46]);
        $cash = \App\Models\CashAccount::forceCreate(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        ReceiptVoucher::forceCreate(['voucher_no' => 'RV-T-1', 'cash_account_id' => $cash->id, 'voucher_date' => $day, 'payer_type' => 'other', 'payer_name' => 'دافع', 'amount' => 70, 'method' => 'cash', 'status' => 'posted']);
        PaymentVoucher::forceCreate(['voucher_no' => 'PV-T-1', 'cash_account_id' => $cash->id, 'voucher_date' => $day, 'payee_type' => 'other', 'payee_name' => 'مستفيد', 'amount' => 20, 'method' => 'transfer', 'status' => 'posted']);
    }

    public function test_report_summarises_only_the_chosen_days_posted_documents(): void
    {
        $day = '2026-12-19';
        $this->seedDay($day);

        $html = $this->actingAs($this->admin())->get(route('reports.daily-activity', ['date' => $day]))->assertOk()->getContent();

        $this->assertStringContainsString('SI-T-1', $html);
        $this->assertStringNotContainsString('SI-T-2', $html);
        $this->assertStringNotContainsString('SI-T-3', $html);
        $this->assertStringContainsString('PI-T-1', $html);
        $this->assertStringContainsString('RV-T-1', $html);
        $this->assertStringContainsString('PV-T-1', $html);
        $this->assertStringContainsString('50.00', $html); // صافي النقد 70 − 20
    }

    public function test_print_and_export_work(): void
    {
        $day = '2026-12-19';
        $this->seedDay($day);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('reports.daily-activity.print', ['date' => $day]))->assertOk()->assertSee('SI-T-1');
        $this->actingAs($admin)->get(route('reports.daily-activity.export', ['date' => $day]))->assertOk();
    }

    public function test_invoices_show_a_payment_column_with_the_split_amounts_for_mixed_payment(): void
    {
        $day = '2026-12-19';
        SalesInvoice::forceCreate(['invoice_no' => 'SI-P-1', 'walk_in_name' => 'نقد', 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 100, 'tax' => 0, 'total' => 100, 'payment_method' => 'cash', 'posted_at' => $day.' 09:00:00']);
        SalesInvoice::forceCreate(['invoice_no' => 'SI-P-2', 'walk_in_name' => 'شبكة', 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 200, 'tax' => 0, 'total' => 200, 'payment_method' => 'card', 'posted_at' => $day.' 09:30:00']);
        SalesInvoice::forceCreate(['invoice_no' => 'SI-P-3', 'walk_in_name' => 'مختلط', 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 800, 'tax' => 0, 'total' => 800, 'payment_method' => 'cash', 'posted_at' => $day.' 10:00:00',
            'payment_allocations' => [['method' => 'cash', 'amount' => 500], ['method' => 'card', 'amount' => 300]]]);

        $html = $this->actingAs($this->admin())->get(route('reports.daily-activity.print', ['date' => $day]))->assertOk()->getContent();
        $this->assertStringContainsString('<th>الدفع</th>', $html);
        $this->assertStringContainsString('مختلط', $html);
        $this->assertStringContainsString('نقدًا 500.00 + شبكة 300.00', $html);
        $this->assertStringContainsString('شبكة', $html);

        $this->actingAs($this->admin())->get(route('reports.daily-activity', ['date' => $day]))->assertOk()->assertSee('نقدًا 500.00 + شبكة 300.00');
        $this->actingAs($this->admin())->get(route('reports.daily-activity.export', ['date' => $day]))->assertOk();
    }

    public function test_invalid_date_falls_back_to_today(): void
    {
        $this->actingAs($this->admin())->get(route('reports.daily-activity', ['date' => 'not-a-date']))->assertOk()->assertSee(now()->toDateString());
    }
}
