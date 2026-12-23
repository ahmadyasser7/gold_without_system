<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Warehouse;
use App\Services\CustomerReservationService;
use App\Services\SalesDocumentPostingService;
use App\Support\CurrentWorkspace;
use App\Support\DepositAccountOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WarehouseDepositAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_reservation_posts_to_the_warehouse_deposit_account_through_refund_and_sale(): void
    {
        $cashLedger = $this->account('12088801', 'صندوق عربون المستودع', 'asset', 'debit');
        $defaultDeposit = $this->account(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت', 'liability', 'credit');
        $warehouseDeposit = $this->depositAccount('22048801', 'عربون مستودع الذهب');
        $this->account('22090001', 'ضريبة القيمة المضافة', 'liability', 'credit');
        $inventory = $this->account('13088801', 'مخزون الذهب', 'asset', 'debit');
        $revenue = $this->account('41088801', 'إيرادات الذهب', 'revenue', 'credit');
        $costOfSales = $this->account('51088801', 'تكلفة مبيعات الذهب', 'cost_of_sales', 'debit');

        $cash = CashAccount::create([
            'name' => 'صندوق عربون المستودع', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0, 'is_active' => true,
        ]);
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'WD', 'is_active' => true]);
        $warehouse = Warehouse::create([
            'name' => 'مستودع بحساب عربون خاص', 'code' => 'WD1', 'type' => 'inventory',
            'inventory_account_id' => $inventory->id, 'revenue_account_id' => $revenue->id,
            'cost_of_sales_account_id' => $costOfSales->id, 'deposit_account_id' => $warehouseDeposit->id,
        ]);
        $item = JewelryItem::create([
            'item_code' => 'WD-ITEM-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة مستودع العربون', 'cost' => 400, 'sell_price' => 1000,
            'status' => 'in_stock', 'condition' => 'new',
        ]);

        $service = app(CustomerReservationService::class);
        $reservation = $service->create([
            'customer_id' => null, 'walk_in_name' => 'عميل عربون المستودع', 'walk_in_phone' => null,
            'jewelry_item_id' => $item->id, 'agreed_price' => 1000, 'deposit_amount' => 400,
            'refundable' => true, 'expires_at' => now()->addDays(3), 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'notes' => null,
        ]);

        // الترحيل يمشي على حساب المستودع لا الافتراضي، واللقطة محفوظة على الحجز
        $this->assertSame($warehouseDeposit->id, (int) $reservation->deposit_account_id);
        $this->assertSame($warehouseDeposit->id, (int) $reservation->receiptVoucher->counter_account_id);
        $depositEntryLines = $reservation->receiptVoucher->journalEntry->lines;
        $this->assertSame(400.0, (float) $depositEntryLines->where('accounting_account_id', $warehouseDeposit->id)->sum('credit'));
        $this->assertSame(0.0, (float) $depositEntryLines->where('accounting_account_id', $defaultDeposit->id)->sum('credit'));

        // الاسترداد الجزئي يرجع على نفس حساب المستودع
        $reservation = $service->refund($reservation, [
            'amount' => 100, 'cash_account_id' => $cash->id, 'method' => 'cash', 'reason' => null,
        ]);
        $refundVoucher = $reservation->refunds->first()->paymentVoucher;
        $this->assertSame($warehouseDeposit->id, (int) $refundVoucher->counter_account_id);
        $this->assertSame(100.0, (float) $refundVoucher->journalEntry->lines
            ->where('accounting_account_id', $warehouseDeposit->id)->sum('debit'));

        // تطبيق العربون بفاتورة البيع يقفل نفس الحساب
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-2026-WD001', 'walk_in_name' => 'عميل عربون المستودع', 'channel' => 'system',
            'source_type' => 'direct', 'customer_reservation_id' => $reservation->id,
            'status' => 'draft', 'tax_mode' => 'none', 'subtotal' => 1000, 'tax' => 0, 'total' => 1000,
            'deposit_applied' => 300, 'payment_method' => 'cash', 'cash_account_id' => $cash->id,
        ]);
        $invoice->lines()->create([
            'jewelry_item_id' => $item->id, 'item_condition' => 'new', 'qty' => 1,
            'unit_price' => 1000, 'line_total' => 1000, 'line_tax' => 0,
        ]);
        $invoice = app(SalesDocumentPostingService::class)->postSalesInvoice($invoice);
        $saleLines = $invoice->journalEntry->lines;

        $this->assertSame(300.0, (float) $saleLines->where('accounting_account_id', $warehouseDeposit->id)->sum('debit'));
        $this->assertSame(0.0, (float) $saleLines->where('accounting_account_id', $defaultDeposit->id)->sum('debit'));
        $this->assertSame((float) $saleLines->sum('debit'), (float) $saleLines->sum('credit'));
    }

    public function test_warehouse_without_deposit_account_falls_back_to_the_default_deposit_account(): void
    {
        $cashLedger = $this->account('12088802', 'صندوق الافتراضي', 'asset', 'debit');
        $defaultDeposit = $this->account(CustomerReservationService::DEPOSIT_ACCOUNT_CODE, 'عربون مبيعات مؤقت', 'liability', 'credit');
        $cash = CashAccount::create([
            'name' => 'صندوق الافتراضي', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0, 'is_active' => true,
        ]);
        $category = ProductCategory::create(['name' => 'فضة', 'code_prefix' => 'WS', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مستودع بدون حساب عربون', 'code' => 'WD2', 'type' => 'inventory']);
        $item = JewelryItem::create([
            'item_code' => 'WD-ITEM-2', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة بدون حساب عربون', 'cost' => 200, 'sell_price' => 500,
            'status' => 'in_stock', 'condition' => 'new',
        ]);

        $reservation = app(CustomerReservationService::class)->create([
            'customer_id' => null, 'walk_in_name' => 'عميل الافتراضي', 'walk_in_phone' => null,
            'jewelry_item_id' => $item->id, 'agreed_price' => 500, 'deposit_amount' => 100,
            'refundable' => true, 'expires_at' => now()->addDays(2), 'cash_account_id' => $cash->id,
            'payment_method' => 'cash', 'notes' => null,
        ]);

        $this->assertSame($defaultDeposit->id, (int) $reservation->deposit_account_id);
        $this->assertSame($defaultDeposit->id, (int) $reservation->receiptVoucher->counter_account_id);
    }

    public function test_deposit_account_must_be_a_postable_liability_account(): void
    {
        $revenue = $this->account('41088802', 'إيراد غير صالح للعربون', 'revenue', 'credit');

        $this->expectException(ValidationException::class);

        Warehouse::create([
            'name' => 'مستودع بحساب خاطئ', 'code' => 'WD3', 'type' => 'inventory',
            'deposit_account_id' => $revenue->id,
        ]);
    }

    public function test_warehouses_page_exposes_the_deposit_account_field(): void
    {
        $this->depositAccount('22048802', 'عربون مستودع للعرض');
        $account = Account::create([
            'name' => 'مدير اختبار حساب العربون',
            'email' => 'warehouse-deposit-'.str()->uuid().'@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        $this->withViewErrors([])->withoutMiddleware()->actingAs($account)
            ->get(route('warehouses.index'))
            ->assertOk()
            ->assertSee('name="deposit_account_id"', false)
            ->assertSee('حساب العربون المُرحّل')
            // خيارات <x-search-select> تُحقن كـJSON بـdata-options، فالعربي فيها مُهرَّب \uXXXX
            ->assertSee(trim(json_encode('22048802 — عربون مستودع للعرض'), '"'), false);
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
