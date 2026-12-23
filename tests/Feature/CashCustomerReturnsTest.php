<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\PurchaseReturn;
use App\Models\ReceiptVoucher;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use App\Models\Warehouse;
use App\Services\CashDocumentPostingService;
use App\Services\SalesDocumentPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CashCustomerReturnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_customer_purchase_can_be_returned_from_its_source_invoice(): void
    {
        [$invoice, $line] = $this->cashPurchaseInvoice();
        View::share('errors', new ViewErrorBag);
        $this->signIn();

        $this->withoutMiddleware()
            ->get(route('purchase-returns.create', ['invoice_id' => $invoice->id]))
            ->assertOk()
            ->assertSee($invoice->walk_in_name)
            ->assertSee($invoice->walk_in_phone)
            ->assertSee($invoice->invoice_no);

        $this->getJson(route('purchase-returns.returnable-items', ['invoice_id' => $invoice->id]))
            ->assertOk()
            ->assertJsonPath('invoices_count', 1)
            ->assertJsonPath('items.0.line_id', $line->id);

        $response = $this->post(route('purchase-returns.store'), [
            'source_invoice_id' => $invoice->id,
            'party_id' => '',
            'return_date' => now()->toDateString(),
            'line_ids' => [$line->id],
            'reasons' => [$line->id => 'عدم مطابقة الوصف'],
        ]);

        $return = PurchaseReturn::latest('id')->firstOrFail();
        $response->assertRedirect(route('purchase-returns.show', $return));
        $this->assertSame($invoice->id, $return->purchase_invoice_id);
        $this->assertSame('draft', $return->status);
        $this->assertSame($line->id, $return->lines()->firstOrFail()->purchase_invoice_line_id);
    }

    public function test_cash_customer_sales_can_be_returned_from_its_source_invoice(): void
    {
        [$invoice, $line] = $this->cashSalesInvoice();
        View::share('errors', new ViewErrorBag);
        $this->signIn();

        $this->withoutMiddleware()
            ->get(route('sales-returns.create', ['invoice_id' => $invoice->id]))
            ->assertOk()
            ->assertSee($invoice->walk_in_name)
            ->assertSee($invoice->walk_in_phone)
            ->assertSee($invoice->invoice_no);

        $this->getJson(route('sales-returns.returnable-items', ['invoice_id' => $invoice->id]))
            ->assertOk()
            ->assertJsonPath('invoices_count', 1)
            ->assertJsonPath('items.0.line_id', $line->id);

        $response = $this->post(route('sales-returns.store'), [
            'source_invoice_id' => $invoice->id,
            'party_id' => '',
            'return_date' => now()->toDateString(),
            'settlement_type' => 'cash_refund',
            'cash_account_id' => $invoice->cash_account_id,
            'line_ids' => [$line->id],
            'reasons' => [$line->id => 'طلب العميل'],
        ]);

        $return = SalesReturn::latest('id')->firstOrFail();
        $response->assertRedirect(route('sales-returns.show', $return));
        $this->assertSame($invoice->id, $return->sales_invoice_id);
        $this->assertSame('draft', $return->status);
        $this->assertSame($line->id, $return->lines()->firstOrFail()->sales_invoice_line_id);
    }

    public function test_cash_sales_return_posts_an_automatic_payment_voucher_for_the_refund(): void
    {
        $liabilityGroup = AccountingAccount::create([
            'code' => '22', 'name_ar' => 'التزامات', 'account_type' => 'liability',
            'normal_balance' => 'credit', 'is_group' => true, 'is_active' => true,
        ]);
        $fundingAccount = AccountingAccount::create([
            'code' => '41019998', 'name_ar' => 'تمويل اختبار', 'account_type' => 'revenue',
            'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
        ]);
        $cashLedger = AccountingAccount::create([
            'code' => '12079998', 'name_ar' => 'صندوق مرتجع نقدي', 'account_type' => 'asset',
            'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        $returnsAccount = AccountingAccount::create([
            'code' => '41010002', 'name_ar' => 'مردودات المبيعات', 'account_type' => 'revenue',
            'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        $this->assertSame($liabilityGroup->id, AccountingAccount::where('code', '22')->first()->id);
        AccountingAccount::create([
            'code' => '22090001', 'name_ar' => 'ضريبة القيمة المضافة', 'account_type' => 'liability',
            'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
        ]);
        $inventory = AccountingAccount::create([
            'code' => '13019998', 'name_ar' => 'مخزون', 'account_type' => 'asset',
            'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        $costOfSales = AccountingAccount::create([
            'code' => '51019998', 'name_ar' => 'تكلفة مبيعات', 'account_type' => 'cost_of_sales',
            'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        $cash = CashAccount::create([
            'name' => 'صندوق رد المرتجع', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0, 'is_active' => true,
        ]);
        $this->fundCash($cash, $fundingAccount, 3000);

        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'RT', 'is_active' => true]);
        $warehouse = Warehouse::create([
            'name' => 'مخزن المرتجع النقدي', 'code' => 'RT1', 'type' => 'inventory',
            'inventory_account_id' => $inventory->id, 'cost_of_sales_account_id' => $costOfSales->id,
        ]);
        $item = JewelryItem::create([
            'item_code' => 'SALE-REFUND-PV', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة مرتجع نقدي', 'cost' => 700, 'sell_price' => 2000,
            'status' => 'sold', 'condition' => 'new',
        ]);
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-REFUND-PV', 'walk_in_name' => 'عميل نقدي',
            'status' => 'posted', 'tax_mode' => 'none', 'subtotal' => 2000, 'total' => 2000,
            'payment_method' => 'cash', 'cash_account_id' => $cash->id, 'posted_at' => now(),
        ]);
        $line = SalesInvoiceLine::create([
            'sales_invoice_id' => $invoice->id, 'jewelry_item_id' => $item->id,
            'unit_price' => 2000, 'line_total' => 2000, 'line_tax' => 0,
        ]);
        $return = SalesReturn::create([
            'return_no' => 'SR-REFUND-PV', 'sales_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(), 'settlement_type' => 'cash_refund',
            'cash_account_id' => $cash->id, 'status' => 'draft',
        ]);
        $return->lines()->create(['sales_invoice_line_id' => $line->id, 'jewelry_item_id' => $item->id]);

        $posted = app(SalesDocumentPostingService::class)->postSalesReturn($return);
        $voucher = $posted->paymentVoucher;
        $returnEntryLines = $posted->journalEntry->lines;
        $voucherEntryLines = $voucher->journalEntry->lines;

        $this->assertSame('posted', $posted->status);
        $this->assertNotNull($voucher);
        $this->assertSame('posted', $voucher->status);
        $this->assertSame($posted->return_no, $voucher->reference);
        $this->assertSame(2000.0, (float) $voucher->amount);
        $this->assertSame(0.0, (float) $returnEntryLines->where('accounting_account_id', $cashLedger->id)->sum('credit'));
        $this->assertSame(2000.0, (float) $returnEntryLines->where('accounting_account_id', $returnsAccount->id)->sum('debit'));
        $this->assertSame(2000.0, (float) $voucherEntryLines->where('accounting_account_id', $cashLedger->id)->sum('credit'));
        $this->assertSame(2000.0, (float) $voucherEntryLines->where('accounting_account_id', $voucher->counter_account_id)->sum('debit'));

        $receipt = app(CashDocumentPostingService::class)->returnPayment($voucher->fresh());
        $receiptEntryLines = $receipt->journalEntry->lines;

        $this->assertSame('posted', $receipt->status);
        $this->assertSame($voucher->id, (int) $posted->paymentVoucher->fresh()->id);
        $this->assertSame($receipt->id, (int) $voucher->fresh()->return_receipt_voucher_id);
        $this->assertNotNull($voucher->fresh()->returned_at);
        $this->assertSame($voucher->voucher_no, $receipt->reference);
        $this->assertSame(2000.0, (float) $receiptEntryLines->where('accounting_account_id', $cashLedger->id)->sum('debit'));
        $this->assertSame(2000.0, (float) $receiptEntryLines->where('accounting_account_id', $voucher->counter_account_id)->sum('credit'));

        try {
            app(CashDocumentPostingService::class)->returnPayment($voucher->fresh());
            $this->fail('The payment voucher should not be returned twice.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('voucher', $e->errors());
        }
    }

    public function test_a_return_cannot_mix_a_line_from_another_invoice(): void
    {
        [$invoice] = $this->cashPurchaseInvoice('PI-CASH-1', 'PUR-ITEM-1');
        [, $foreignLine] = $this->cashPurchaseInvoice('PI-CASH-2', 'PUR-ITEM-2');
        $this->signIn();

        $this->withoutMiddleware()
            ->post(route('purchase-returns.store'), [
                'source_invoice_id' => $invoice->id,
                'return_date' => now()->toDateString(),
                'line_ids' => [$foreignLine->id],
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('purchase_returns', 0);
    }

    public function test_a_registered_customer_still_uses_the_same_source_invoice_flow(): void
    {
        [$invoice, $line] = $this->cashSalesInvoice();
        $customer = Customer::withoutEvents(function () {
            $customer = new Customer;
            $customer->forceFill([
                'workspace_id' => CurrentWorkspace::id(),
                'number' => 7001,
                'name' => 'محمد المسجل',
                'phone' => '0561234567',
                'address' => 'الرياض',
                'commercial_register' => '1010000000',
                'tax_number' => '310000000000003',
            ])->save();

            return $customer;
        });
        $invoice->update([
            'customer_id' => $customer->id,
            'walk_in_name' => null,
            'walk_in_phone' => null,
        ]);
        $this->signIn();

        $response = $this->withoutMiddleware()->post(route('sales-returns.store'), [
            'source_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'settlement_type' => 'cash_refund',
            'cash_account_id' => $invoice->cash_account_id,
            'line_ids' => [$line->id],
        ]);

        $return = SalesReturn::latest('id')->firstOrFail();
        $response->assertRedirect(route('sales-returns.show', $return));
        $this->assertSame($invoice->id, $return->sales_invoice_id);
        $this->assertSame('محمد المسجل', $return->salesInvoice->partyName());
    }

    public function test_validation_error_keeps_selected_cash_customer_items_for_the_next_render(): void
    {
        [$invoice, $line] = $this->cashSalesInvoice();
        View::share('errors', new ViewErrorBag);
        $this->signIn();
        $createUrl = route('sales-returns.create', ['invoice_id' => $invoice->id]);

        $response = $this->withoutMiddleware()
            ->from($createUrl)
            ->post(route('sales-returns.store'), [
                'source_invoice_id' => $invoice->id,
                'party_id' => '',
                'return_date' => '',
                'line_ids' => [$line->id],
                'reasons' => [$line->id => 'سبب محفوظ'],
            ]);

        $response->assertRedirect($createUrl);
        $response->assertSessionHasErrors('return_date');
        $response->assertSessionDoesntHaveErrors('party_id');
        $response->assertSessionHasInput('line_ids', [$line->id]);
        $response->assertSessionHasInput('reasons', [$line->id => 'سبب محفوظ']);
    }

    private function cashPurchaseInvoice(string $invoiceNo = 'PI-CASH-100', string $itemCode = 'PUR-CASH-ITEM'): array
    {
        [$category, $warehouse, $cashAccount] = $this->dependencies();
        $invoice = PurchaseInvoice::create([
            'invoice_no' => $invoiceNo,
            'party_type' => 'customer',
            'walk_in_name' => 'أحمد النقدي',
            'walk_in_phone' => '0501234567',
            'invoice_date' => now()->toDateString(),
            'payment_timing' => 'immediate',
            'cash_account_id' => $cashAccount->id,
            'tax_mode' => 'no_tax',
            'subtotal' => 5000,
            'total' => 5000,
            'status' => 'posted',
            'posted_at' => now(),
        ]);
        $item = $this->item($category, $warehouse, $itemCode, 'in_stock');
        $line = PurchaseInvoiceLine::create([
            'purchase_invoice_id' => $invoice->id,
            'jewelry_item_id' => $item->id,
            'category_id' => $category->id,
            'warehouse_id' => $warehouse->id,
            'name' => 'خاتم اختبار',
            'cost' => 5000,
        ]);
        $item->update(['purchase_invoice_line_id' => $line->id]);

        return [$invoice, $line];
    }

    private function cashSalesInvoice(): array
    {
        [$category, $warehouse, $cashAccount] = $this->dependencies();
        $item = $this->item($category, $warehouse, 'SALE-CASH-ITEM', 'sold');
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-CASH-100',
            'walk_in_name' => 'خالد النقدي',
            'walk_in_phone' => '0551234567',
            'status' => 'posted',
            'tax_mode' => 'none',
            'subtotal' => 8000,
            'total' => 8000,
            'payment_method' => 'cash',
            'cash_account_id' => $cashAccount->id,
            'posted_at' => now(),
        ]);
        $line = SalesInvoiceLine::create([
            'sales_invoice_id' => $invoice->id,
            'jewelry_item_id' => $item->id,
            'unit_price' => 8000,
            'line_total' => 8000,
            'line_tax' => 0,
        ]);

        return [$invoice, $line];
    }

    private function dependencies(): array
    {
        $suffix = str()->lower(str()->random(8));
        $category = ProductCategory::create(['name' => 'ذهب '.$suffix, 'code_prefix' => 'G'.$suffix, 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مخزن '.$suffix, 'code' => 'W'.$suffix, 'type' => 'inventory']);
        $cashAccount = CashAccount::create(['name' => 'صندوق '.$suffix, 'type' => 'cash', 'opening_balance' => 50000, 'is_active' => true]);

        return [$category, $warehouse, $cashAccount];
    }

    private function signIn(): void
    {
        $account = Account::create([
            'name' => 'مدير الاختبار',
            'email' => 'cash-return-'.str()->uuid().'@example.test',
            'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($account);
    }

    private function fundCash(CashAccount $cash, AccountingAccount $counter, float $amount): void
    {
        $receipt = ReceiptVoucher::create([
            'voucher_no' => 'RV-FUND-'.$cash->id,
            'cash_account_id' => $cash->id,
            'counter_account_id' => $counter->id,
            'voucher_date' => now()->toDateString(),
            'payer_type' => 'other',
            'payer_name' => 'تمويل الاختبار',
            'amount' => $amount,
            'method' => 'cash',
            'status' => 'draft',
        ]);

        app(CashDocumentPostingService::class)->postReceipt($receipt);
    }

    private function item(ProductCategory $category, Warehouse $warehouse, string $code, string $status): JewelryItem
    {
        return JewelryItem::create([
            'item_code' => $code,
            'category_id' => $category->id,
            'warehouse_id' => $warehouse->id,
            'name' => 'قطعة اختبار',
            'cost' => 5000,
            'sell_price' => 8000,
            'status' => $status,
        ]);
    }
}
