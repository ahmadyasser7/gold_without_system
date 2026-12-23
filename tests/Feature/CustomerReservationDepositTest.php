<?php

namespace Tests\Feature;

use App\Http\Controllers\CustomerReservationController;
use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\CommissionEntry;
use App\Models\Customer;
use App\Models\CustomerReservation;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\ReceiptVoucher;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\Warehouse;
use App\Services\CustomerReservationService;
use App\Services\FinancialReportService;
use App\Services\PartyLedgerService;
use App\Services\SalesDocumentPostingService;
use App\Support\CurrentWorkspace;
use App\Support\DepositAccountOptions;
use App\Support\PrintDocumentTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerReservationDepositTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposit_reserves_item_and_full_refund_releases_it_with_posted_vouchers(): void
    {
        $cashLedger = AccountingAccount::create([
            'code' => '12079991', 'name_ar' => 'صندوق اختبار العربون', 'account_type' => 'asset',
            'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        AccountingAccount::create([
            'code' => CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'name_ar' => 'عربون مبيعات مؤقت',
            'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
        ]);
        AccountingAccount::create([
            'code' => '2203', 'name_ar' => 'Customer payables', 'account_type' => 'liability',
            'normal_balance' => 'credit', 'is_group' => true, 'allow_manual_entries' => false,
            'level' => 3, 'is_active' => true,
        ]);
        $cash = CashAccount::create([
            'name' => 'صندوق العربون', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0, 'is_active' => true,
        ]);
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'GD', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'المستودع', 'code' => '90', 'type' => 'inventory']);
        $item = JewelryItem::create([
            'item_code' => 'DEP-ITEM-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة حجز', 'cost' => 600, 'sell_price' => 1000, 'status' => 'in_stock', 'condition' => 'new',
        ]);
        $customer = Customer::create(['name' => 'عميل عربون مسجل', 'phone' => '0500000000']);

        $service = app(CustomerReservationService::class);
        $reservation = $service->create([
            'customer_id' => $customer->id, 'walk_in_name' => null, 'walk_in_phone' => null,
            'jewelry_item_id' => $item->id, 'agreed_price' => 1000, 'deposit_amount' => 250,
            'refundable' => true, 'expires_at' => now()->addDays(3), 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'notes' => null,
        ]);

        $this->assertSame('reserved', $item->fresh()->status);
        $this->assertSame('posted', $reservation->receiptVoucher->status);
        $this->assertSame(250.0, (float) $reservation->receiptVoucher->journalEntry->lines->sum('debit'));
        $this->assertSame(250.0, (float) $reservation->receiptVoucher->journalEntry->lines->sum('credit'));
        $this->assertNotNull($customer->fresh()->payable_accounting_account_id);
        $this->assertCount(0, app(PartyLedgerService::class)->customerEntries($customer->id));
        $this->assertFalse(app(FinancialReportService::class)->partyBalances()
            ->contains(fn ($row) => $row['party_type'] === 'customer' && (int) $row['party_id'] === (int) $customer->id));

        $printHtml = app(CustomerReservationController::class)->print($reservation->fresh())->render();
        $this->assertStringContainsString('حجز عربون', $printHtml);
        $this->assertStringContainsString($reservation->reservation_no, $printHtml);
        $this->assertStringContainsString('مبلغ العربون', $printHtml);

        $reservation = $service->refund($reservation, [
            'amount' => 250, 'cash_account_id' => $cash->id, 'method' => 'cash', 'reason' => 'طلب العميل',
        ]);

        $this->assertSame('refunded', $reservation->status);
        $this->assertSame('in_stock', $item->fresh()->status);
        $this->assertSame('posted', $reservation->refunds->first()->paymentVoucher->status);
        $this->assertSame(0.0, $reservation->remainingDeposit());
        $this->assertDatabaseCount('customer_reservation_refunds', 1);

        $secondCashLedger = AccountingAccount::create([
            'code' => '12079993', 'name_ar' => 'صندوق اختبار العربون المختلط', 'account_type' => 'asset',
            'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        $secondCash = CashAccount::create([
            'name' => 'بنك العربون المختلط', 'type' => 'bank', 'ledger_account_id' => $secondCashLedger->id,
            'opening_balance' => 0, 'is_active' => true,
        ]);
        $splitReservation = $service->create([
            'customer_id' => null, 'walk_in_name' => 'عميل دفع مختلط', 'walk_in_phone' => null,
            'jewelry_item_id' => $item->id, 'agreed_price' => 1000, 'deposit_amount' => 300,
            'refundable' => true, 'expires_at' => now()->addDays(2), 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'notes' => null,
            'payment_allocations' => [
                ['method' => 'cash', 'cash_account_id' => $cash->id, 'card_type_id' => null, 'amount' => 100],
                ['method' => 'transfer', 'cash_account_id' => $secondCash->id, 'card_type_id' => null, 'amount' => 200],
            ],
        ]);

        $this->assertCount(2, $splitReservation->payment_allocations);
        $this->assertSame(300.0, (float) collect($splitReservation->payment_allocations)->sum('amount'));
        $splitVouchers = ReceiptVoucher::whereIn('id', collect($splitReservation->payment_allocations)->pluck('receipt_voucher_id'))->get();
        $this->assertCount(2, $splitVouchers);
        $this->assertSame(300.0, (float) $splitVouchers->sum('amount'));
        $this->assertTrue($splitVouchers->every(fn ($voucher) => $voucher->status === 'posted'));
        $splitPrintHtml = app(CustomerReservationController::class)->print($splitReservation->fresh())->render();
        $this->assertStringContainsString('طريقة الدفع: مختلط', $splitPrintHtml);
        $this->assertStringContainsString('تفصيل الدفع:', $splitPrintHtml);
    }

    public function test_deposit_is_applied_as_liability_debit_when_sales_invoice_is_posted(): void
    {
        $cashLedger = $this->account('12079992', 'صندوق', 'asset', 'debit');
        $depositAccount = $this->account(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت', 'liability', 'credit');
        $this->account('22090001', 'ضريبة القيمة المضافة', 'liability', 'credit');
        $inventory = $this->account('13019992', 'مخزون', 'asset', 'debit');
        $revenue = $this->account('41019992', 'إيرادات', 'revenue', 'credit');
        $costOfSales = $this->account('51019992', 'تكلفة مبيعات', 'cost_of_sales', 'debit');
        $cash = CashAccount::create(['name' => 'صندوق البيع', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true]);
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'GS', 'is_active' => true]);
        $warehouse = Warehouse::create([
            'name' => 'مستودع البيع', 'code' => '91', 'type' => 'inventory',
            'inventory_account_id' => $inventory->id, 'revenue_account_id' => $revenue->id,
            'cost_of_sales_account_id' => $costOfSales->id,
        ]);
        $item = JewelryItem::create([
            'item_code' => 'DEP-SALE-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة بيع', 'cost' => 100, 'sell_price' => 1000, 'status' => 'in_stock', 'condition' => 'new',
        ]);
        $reservation = app(CustomerReservationService::class)->create([
            'customer_id' => null, 'walk_in_name' => 'عميل البيع', 'walk_in_phone' => null,
            'jewelry_item_id' => $item->id, 'agreed_price' => 1000, 'deposit_amount' => 250,
            'refundable' => true, 'expires_at' => now()->addDays(2), 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'notes' => null,
        ]);
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-2026-DEP001', 'walk_in_name' => 'عميل البيع', 'channel' => 'system',
            'source_type' => 'direct', 'customer_reservation_id' => $reservation->id,
            'status' => 'draft', 'tax_mode' => 'none', 'subtotal' => 1000, 'tax' => 0, 'total' => 1000,
            'deposit_applied' => 250, 'payment_method' => 'cash', 'cash_account_id' => $cash->id,
        ]);
        $invoice->lines()->create([
            'jewelry_item_id' => $item->id, 'item_condition' => 'new', 'qty' => 1,
            'unit_price' => 1000, 'line_total' => 1000, 'line_tax' => 0,
        ]);

        $invoice = app(SalesDocumentPostingService::class)->postSalesInvoice($invoice);
        $entryLines = $invoice->journalEntry->lines;

        $this->assertSame('posted', $invoice->status);
        $this->assertSame('purchased', $reservation->fresh()->status);
        $this->assertSame('sold', $item->fresh()->status);
        $this->assertSame(250.0, (float) $entryLines->where('accounting_account_id', $depositAccount->id)->sum('debit'));
        $this->assertSame(750.0, (float) $entryLines->where('accounting_account_id', $cashLedger->id)->sum('debit'));
        $this->assertSame((float) $entryLines->sum('debit'), (float) $entryLines->sum('credit'));
    }

    public function test_full_sales_return_can_reopen_the_same_reservation_and_deposit_account(): void
    {
        $cashLedger = $this->account('12079982', 'صندوق المرتجع', 'asset', 'debit');
        $depositAccount = $this->account(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت', 'liability', 'credit');
        $this->account('22090001', 'ضريبة القيمة المضافة', 'liability', 'credit');
        $this->account('41010002', 'مردودات المبيعات', 'revenue', 'debit');
        $inventory = $this->account('13019982', 'مخزون المرتجع', 'asset', 'debit');
        $revenue = $this->account('41019982', 'إيرادات المرتجع', 'revenue', 'credit');
        $costOfSales = $this->account('51019982', 'تكلفة مبيعات المرتجع', 'cost_of_sales', 'debit');
        $cash = CashAccount::create([
            'name' => 'صندوق المرتجع', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 2000, 'is_active' => true,
        ]);
        $category = ProductCategory::create(['name' => 'ذهب مرتجع', 'code_prefix' => 'GR', 'is_active' => true]);
        $warehouse = Warehouse::create([
            'name' => 'مستودع المرتجع', 'code' => '82', 'type' => 'inventory',
            'inventory_account_id' => $inventory->id, 'revenue_account_id' => $revenue->id,
            'cost_of_sales_account_id' => $costOfSales->id,
        ]);
        $item = JewelryItem::create([
            'item_code' => 'DEP-RETURN-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة مرتجعة', 'cost' => 100, 'sell_price' => 1000, 'status' => 'in_stock', 'condition' => 'new',
        ]);
        $reservation = app(CustomerReservationService::class)->create([
            'customer_id' => null, 'walk_in_name' => 'عميل مرتجع العربون', 'walk_in_phone' => null,
            'jewelry_item_id' => $item->id, 'agreed_price' => 1000, 'deposit_amount' => 250,
            'refundable' => true, 'expires_at' => now()->addDays(2), 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'notes' => null,
        ]);
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-2026-DEP-RETURN', 'walk_in_name' => 'عميل مرتجع العربون', 'channel' => 'system',
            'source_type' => 'direct', 'customer_reservation_id' => $reservation->id,
            'status' => 'draft', 'tax_mode' => 'none', 'subtotal' => 1000, 'tax' => 0, 'total' => 1000,
            'deposit_applied' => 250, 'payment_method' => 'cash', 'cash_account_id' => $cash->id,
        ]);
        $invoiceLine = $invoice->lines()->create([
            'jewelry_item_id' => $item->id, 'item_condition' => 'new', 'qty' => 1,
            'unit_price' => 1000, 'line_total' => 1000, 'line_tax' => 0,
        ]);
        $invoice = app(SalesDocumentPostingService::class)->postSalesInvoice($invoice);
        $commission = CommissionEntry::create([
            'employee_id' => Employee::factory()->create()->id,
            'sales_invoice_id' => $invoice->id,
            'method' => 'invoice_percent',
            'amount' => 100,
            'details' => ['invoice_total' => 1000, 'percent' => 10],
        ]);

        $return = SalesReturn::create([
            'return_no' => 'SR-2026-DEP-RETURN',
            'sales_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'settlement_type' => 'reopen_reservation',
            'cash_account_id' => $cash->id,
            'status' => 'draft',
        ]);
        $return->lines()->create([
            'sales_invoice_line_id' => $invoiceLine->id,
            'jewelry_item_id' => $item->id,
        ]);

        $return = app(SalesDocumentPostingService::class)->postSalesReturn($return);
        $returnLines = $return->journalEntry->lines;

        $this->assertSame('posted', $return->status);
        $this->assertSame(250.0, (float) $return->deposit_reopened);
        $this->assertSame(100.0, (float) $return->commission_reversed);
        $this->assertSame(100.0, (float) $commission->fresh()->reversed_amount);
        $this->assertSame(0.0, $commission->fresh()->netAmount());
        $this->assertSame(250.0, (float) $returnLines->where('accounting_account_id', $depositAccount->id)->sum('credit'));
        $this->assertSame(0.0, (float) $returnLines->where('accounting_account_id', $cashLedger->id)->sum('credit'));
        $this->assertSame((float) $returnLines->sum('debit'), (float) $returnLines->sum('credit'));
        $this->assertNotNull($return->paymentVoucher);
        $this->assertSame('posted', $return->paymentVoucher->status);
        $this->assertSame(750.0, (float) $return->paymentVoucher->amount);
        $this->assertSame(750.0, (float) $return->paymentVoucher->journalEntry->lines->where('accounting_account_id', $cashLedger->id)->sum('credit'));
        $this->assertSame('active', $reservation->fresh()->status);
        $this->assertSame(0.0, (float) $reservation->fresh()->deposit_applied);
        $this->assertSame(250.0, $reservation->fresh()->remainingDeposit());
        $this->assertSame('reserved', $item->fresh()->status);
    }

    public function test_reservation_form_reuses_sales_customer_and_item_picker_and_has_print_customization_type(): void
    {
        $account = Account::create([
            'name' => 'مدير اختبار حجوزات العربون',
            'email' => 'reservation-form-'.str()->uuid().'@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        $response = $this->withViewErrors([])
            ->withoutMiddleware()
            ->actingAs($account)
            ->get(route('customer-reservations.create'));

        $response->assertOk()
            ->assertSee('reservation_customer_search', false)
            ->assertSee('data-sale-item-picker', false)
            ->assertSee('data-max-items="1"', false)
            ->assertSee('data-reservation-payment-mode="single"', false)
            ->assertSee('data-reservation-payment-mode="split"', false)
            ->assertSee('دفع مختلط')
            ->assertSee('نفس البحث السريع المستخدم في فاتورة البيع')
            ->assertDontSee('name="refundable"', false)
            ->assertDontSee('العربون قابل للاسترداد');

        $this->assertTrue(PrintDocumentTypes::isValid('customer_reservation'));
        $this->assertSame('invoices', PrintDocumentTypes::family('customer_reservation'));
        $this->assertSame('حجز عربون', PrintDocumentTypes::defaultPrintTitle('customer_reservation'));
    }

    public function test_sales_invoice_picker_loads_and_locks_the_reserved_item_and_displays_the_remaining_amount(): void
    {
        $account = Account::create([
            'name' => 'مدير اختبار اختيار العربون',
            'email' => 'reservation-picker-'.str()->uuid().'@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        $cashLedger = $this->account('12079994', 'صندوق اختيار العربون', 'asset', 'debit');
        $this->account(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت', 'liability', 'credit');
        $cash = CashAccount::create([
            'name' => 'صندوق اختيار العربون', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0, 'is_active' => true,
        ]);
        $category = ProductCategory::create(['name' => 'ألماس', 'code_prefix' => 'DM', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مستودع اختيار العربون', 'code' => '92', 'type' => 'inventory']);
        $item = JewelryItem::create([
            'item_code' => 'DEP-PICK-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة محجوزة للاختيار', 'cost' => 600, 'sell_price' => 1200,
            'status' => 'in_stock', 'condition' => 'new',
        ]);
        $reservation = app(CustomerReservationService::class)->create([
            'customer_id' => null, 'walk_in_name' => 'عميل نافذة العربون', 'walk_in_phone' => '0500000001',
            'jewelry_item_id' => $item->id, 'agreed_price' => 1200, 'deposit_amount' => 300,
            'refundable' => true, 'expires_at' => now()->addDays(3), 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'notes' => null,
        ]);

        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->get(route('sales-invoices.create'))
            ->assertOk()
            ->assertSee('data-open-reservation-picker', false)
            ->assertSee('reservationPickerModal', false)
            ->assertSee($reservation->reservation_no);

        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->get(route('sales-invoices.create', ['customer_reservation' => $reservation->id]))
            ->assertOk()
            ->assertSee('data-locked-item-ids', false)
            ->assertSee($item->item_code)
            ->assertSee('العربون المخصوم')
            ->assertSee('المتبقي للدفع');
    }

    public function test_reservation_posts_to_the_deposit_account_chosen_in_the_form(): void
    {
        $cashLedger = $this->account('12077701', 'صندوق اختيار حساب العربون', 'asset', 'debit');
        $defaultDeposit = $this->account(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت', 'liability', 'credit');
        $warehouseDeposit = $this->depositAccount('22047701', 'عربون مبيعات الجواهر');
        $chosenDeposit = $this->depositAccount('22047702', 'عربون مبيعات الألماس');
        $cash = CashAccount::create([
            'name' => 'صندوق اختيار حساب العربون', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0, 'is_active' => true,
        ]);
        $category = ProductCategory::create(['name' => 'ألماس', 'code_prefix' => 'CH', 'is_active' => true]);
        $warehouse = Warehouse::create([
            'name' => 'مستودع اختيار حساب العربون', 'code' => 'CH1', 'type' => 'inventory',
            'deposit_account_id' => $warehouseDeposit->id,
        ]);
        $item = JewelryItem::create([
            'item_code' => 'DEP-CHOICE-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة اختيار الحساب', 'cost' => 300, 'sell_price' => 900,
            'status' => 'in_stock', 'condition' => 'new',
        ]);

        $reservation = app(CustomerReservationService::class)->create([
            'customer_id' => null, 'walk_in_name' => 'عميل اختيار الحساب', 'walk_in_phone' => null,
            'jewelry_item_id' => $item->id, 'agreed_price' => 900, 'deposit_amount' => 200,
            'refundable' => true, 'expires_at' => now()->addDays(2), 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'deposit_account_id' => $chosenDeposit->id, 'notes' => null,
        ]);

        // الاختيار الصريح يتقدّم على افتراضي المستودع وعلى الافتراضي العام
        $this->assertSame($chosenDeposit->id, (int) $reservation->deposit_account_id);
        $this->assertSame($chosenDeposit->id, (int) $reservation->receiptVoucher->counter_account_id);
        $entryLines = $reservation->receiptVoucher->journalEntry->lines;
        $this->assertSame(200.0, (float) $entryLines->where('accounting_account_id', $chosenDeposit->id)->sum('credit'));
        $this->assertSame(0.0, (float) $entryLines->where('accounting_account_id', $warehouseDeposit->id)->sum('credit'));
        $this->assertSame(0.0, (float) $entryLines->where('accounting_account_id', $defaultDeposit->id)->sum('credit'));
    }

    public function test_chosen_deposit_account_must_be_a_postable_liability_account(): void
    {
        $cashLedger = $this->account('12077702', 'صندوق رفض الحساب', 'asset', 'debit');
        $this->account(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت', 'liability', 'credit');
        $revenue = $this->account('41077701', 'إيراد غير صالح للعربون', 'revenue', 'credit');
        $cash = CashAccount::create([
            'name' => 'صندوق رفض الحساب', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0, 'is_active' => true,
        ]);
        $category = ProductCategory::create(['name' => 'لؤلؤ', 'code_prefix' => 'PR', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مستودع رفض الحساب', 'code' => 'CH2', 'type' => 'inventory']);
        $item = JewelryItem::create([
            'item_code' => 'DEP-CHOICE-2', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة رفض الحساب', 'cost' => 100, 'sell_price' => 400,
            'status' => 'in_stock', 'condition' => 'new',
        ]);

        $this->expectException(ValidationException::class);

        app(CustomerReservationService::class)->create([
            'customer_id' => null, 'walk_in_name' => 'عميل رفض الحساب', 'walk_in_phone' => null,
            'jewelry_item_id' => $item->id, 'agreed_price' => 400, 'deposit_amount' => 50,
            'refundable' => true, 'expires_at' => now()->addDays(2), 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'deposit_account_id' => $revenue->id, 'notes' => null,
        ]);
    }

    public function test_create_form_offers_the_deposit_posting_account_preselected_with_the_default(): void
    {
        $defaultDeposit = $this->account(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت', 'liability', 'credit');
        $secondDeposit = $this->depositAccount('22047703', 'عربون مبيعات الجواهر');
        $account = Account::create([
            'name' => 'مدير اختبار حساب ترحيل العربون',
            'email' => 'reservation-deposit-account-'.str()->uuid().'@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->get(route('customer-reservations.create'))
            ->assertOk()
            ->assertSee('name="deposit_account_id"', false)
            ->assertSee('حساب ترحيل العربون')
            ->assertSee('value="'.$defaultDeposit->id.'" data-ss-field', false)
            // خيارات <x-search-select> تُحقن كـJSON بـdata-options، فالعربي فيها مُهرَّب \uXXXX
            ->assertSee(trim(json_encode('22047703 — عربون مبيعات الجواهر'), '"'), false);
    }

    public function test_store_request_honours_the_chosen_deposit_posting_account_and_rejects_an_invalid_one(): void
    {
        $cashLedger = $this->account('12077703', 'صندوق حفظ الحجز', 'asset', 'debit');
        $this->account(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت', 'liability', 'credit');
        $chosenDeposit = $this->depositAccount('22047704', 'عربون مبيعات الجواهر');
        $revenue = $this->account('41077702', 'إيراد غير صالح للعربون', 'revenue', 'credit');
        $cash = CashAccount::create([
            'name' => 'صندوق حفظ الحجز', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0, 'is_active' => true,
        ]);
        $category = ProductCategory::create(['name' => 'زمرد', 'code_prefix' => 'EM', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مستودع حفظ الحجز', 'code' => 'CH3', 'type' => 'inventory']);
        $item = JewelryItem::create([
            'item_code' => 'DEP-STORE-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة حفظ الحجز', 'cost' => 500, 'sell_price' => 1500,
            'status' => 'in_stock', 'condition' => 'new',
        ]);
        $account = Account::create([
            'name' => 'مدير حفظ الحجز',
            'email' => 'reservation-store-'.str()->uuid().'@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        $payload = [
            'customer_type' => 'walk_in', 'walk_in_name' => 'عميل حفظ الحجز',
            'lines' => [['jewelry_item_id' => $item->id, 'unit_price' => 1500]],
            'deposit_amount' => 400, 'expires_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'payment_mode' => 'single', 'payment_method' => 'cash', 'cash_account_id' => $cash->id,
            'deposit_account_id' => $chosenDeposit->id,
        ];

        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->post(route('customer-reservations.store'), $payload)
            ->assertRedirect();

        $reservation = CustomerReservation::latest('id')->first();
        $this->assertSame($chosenDeposit->id, (int) $reservation->deposit_account_id);
        $this->assertSame($chosenDeposit->id, (int) $reservation->receiptVoucher->counter_account_id);

        // حساب خارج التزامات الترحيل يُرفض بالتحقق قبل ما يوصل للخدمة
        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->post(route('customer-reservations.store'), [...$payload, 'deposit_account_id' => $revenue->id])
            ->assertSessionHasErrors('deposit_account_id');
        $this->assertSame(1, CustomerReservation::count());
    }

    public function test_party_liability_accounts_are_not_offered_as_deposit_posting_accounts(): void
    {
        $this->depositAccount(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت');
        // حساب مورد مستقل — التزام دائن قابل للترحيل لكنه خارج مجموعة «إيراد مقدم»
        $supplierAccount = $this->account('22017701', 'مورد اختبار العربون', 'liability', 'credit');
        $account = Account::create([
            'name' => 'مدير نطاق حسابات العربون',
            'email' => 'reservation-deposit-scope-'.str()->uuid().'@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        $this->assertFalse(DepositAccountOptions::ids()->contains($supplierAccount->id));

        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->get(route('customer-reservations.create'))
            ->assertOk()
            ->assertDontSee(trim(json_encode('22017701 — مورد اختبار العربون'), '"'), false);
    }

    public function test_blank_unit_price_falls_back_to_the_item_sell_price(): void
    {
        $cashLedger = $this->account('12077704', 'صندوق سعر اختياري', 'asset', 'debit');
        $this->depositAccount(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت');
        $cash = CashAccount::create([
            'name' => 'صندوق سعر اختياري', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0, 'is_active' => true,
        ]);
        $category = ProductCategory::create(['name' => 'ياقوت', 'code_prefix' => 'RB', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مستودع سعر اختياري', 'code' => 'CH4', 'type' => 'inventory']);
        $item = JewelryItem::create([
            'item_code' => 'DEP-PRICE-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة سعر اختياري', 'cost' => 400, 'sell_price' => 1200,
            'status' => 'in_stock', 'condition' => 'new',
        ]);
        $account = Account::create([
            'name' => 'مدير سعر اختياري',
            'email' => 'reservation-price-'.str()->uuid().'@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        // سعر الوحدة فاضي — يُؤخذ سعر البيع من بطاقة القطعة بدل ما يُرفض الطلب
        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->post(route('customer-reservations.store'), [
                'customer_type' => 'walk_in', 'walk_in_name' => 'عميل سعر اختياري',
                'lines' => [['jewelry_item_id' => $item->id, 'unit_price' => '']],
                'deposit_amount' => 300, 'expires_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'payment_mode' => 'single', 'payment_method' => 'cash', 'cash_account_id' => $cash->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $reservation = CustomerReservation::latest('id')->first();
        $this->assertSame(1200.0, (float) $reservation->agreed_price);
        $this->assertSame(300.0, (float) $reservation->deposit_amount);
    }

    /**
     * حساب عربون تحت مجموعة «إيراد مقدم» (2204) — القائمة المعروضة بالنموذج مقصورة
     * على أوراق هذه المجموعة، فالحساب المعزول ما يظهر بالخيارات.
     */
    private function depositAccount(string $code, string $name): AccountingAccount
    {
        $group = AccountingAccount::firstOrCreate(
            ['code' => DepositAccountOptions::ROOT_CODE],
            ['name_ar' => 'ايراد مقدم', 'account_type' => 'liability', 'normal_balance' => 'credit',
                'is_group' => true, 'is_active' => true]
        );

        $account = $this->account($code, $name, 'liability', 'credit');
        $account->update(['parent_id' => $group->id]);

        return $account->fresh();
    }

    private function account(string $code, string $name, string $type, string $normal): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code, 'name_ar' => $name, 'account_type' => $type,
            'normal_balance' => $normal, 'is_group' => false, 'is_active' => true,
        ]);
    }
}
