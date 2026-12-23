<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\CustomerReservation;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Services\CustomerReservationService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * حجز العربون: إضافة دفعة أخرى لنفس الحجز بسند قبض مستقل مرتبط به، تزيد العربون وتنقص المتبقي من السعر.
 */
class CustomerReservationExtraPaymentTest extends TestCase
{
    use RefreshDatabase;

    private CashAccount $cash;

    private CustomerReservation $reservation;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'rp-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $ledger = AccountingAccount::create([
            'code' => '12079991', 'name_ar' => 'صندوق', 'account_type' => 'asset',
            'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        AccountingAccount::create([
            'code' => CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'name_ar' => 'عربون مبيعات مؤقت',
            'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
        ]);
        AccountingAccount::create([
            'code' => '2203', 'name_ar' => 'Customer payables', 'account_type' => 'liability',
            'normal_balance' => 'credit', 'is_group' => true, 'allow_manual_entries' => false, 'level' => 3, 'is_active' => true,
        ]);
        $this->cash = CashAccount::create(['name' => 'صندوق', 'type' => 'cash', 'ledger_account_id' => $ledger->id, 'opening_balance' => 0, 'is_active' => true]);
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'GD', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'المستودع', 'code' => '90', 'type' => 'inventory']);
        $item = JewelryItem::create([
            'item_code' => 'RP-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة', 'cost' => 600, 'sell_price' => 1000, 'status' => 'in_stock', 'condition' => 'new',
        ]);
        $customer = Customer::create(['name' => 'عميل', 'phone' => '0500000000']);

        $this->reservation = app(CustomerReservationService::class)->create([
            'customer_id' => $customer->id, 'jewelry_item_id' => $item->id, 'agreed_price' => 1000, 'deposit_amount' => 250,
            'refundable' => true, 'expires_at' => now()->addDays(3), 'cash_account_id' => $this->cash->id,
            'payment_method' => 'cash', 'notes' => null,
        ]);
    }

    private function pay(float $amount)
    {
        return $this->actingAs($this->admin())->post(route('customer-reservations.payments.store', $this->reservation), [
            'amount' => $amount, 'cash_account_id' => $this->cash->id, 'method' => 'cash',
        ]);
    }

    public function test_extra_payment_creates_independent_posted_voucher_and_reduces_remaining(): void
    {
        $this->assertSame(750.0, $this->reservation->remainingPrice());

        $this->pay(300)->assertSessionHasNoErrors()->assertRedirect();

        $reservation = $this->reservation->fresh(['payments.receiptVoucher']);
        $this->assertSame(550.0, (float) $reservation->deposit_amount);
        $this->assertSame(450.0, $reservation->remainingPrice());
        $this->assertSame(550.0, $reservation->remainingDeposit());

        $voucher = $reservation->payments->first()->receiptVoucher;
        $this->assertSame('posted', $voucher->status);
        $this->assertSame(300.0, (float) $voucher->amount);
        $this->assertSame($reservation->reservation_no, $voucher->reference);
        $this->assertNotEquals($reservation->receipt_voucher_id, $voucher->id);

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('customer-reservations.show', $reservation))->assertOk()
            ->assertSee($voucher->voucher_no)->assertSee('دفعة إضافية')->assertSee('المتبقي على العميل');
        $this->actingAs($admin)->get(route('accounting.receipt-vouchers.print', $voucher))->assertOk();
    }

    public function test_cannot_exceed_remaining_price(): void
    {
        $this->pay(800)->assertSessionHasErrors('amount');

        $this->assertSame(250.0, (float) $this->reservation->fresh()->deposit_amount);
        $this->assertSame(0, $this->reservation->payments()->count());

        $this->pay(750)->assertSessionHasNoErrors();
        $this->assertSame(0.0, $this->reservation->fresh()->remainingPrice());
    }
}
