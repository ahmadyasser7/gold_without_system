<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\CardType;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardFeesAndPaymentDefaultsTest extends TestCase
{
    use RefreshDatabase;

    private function cardType(array $attrs): CardType
    {
        $account = AccountingAccount::create([
            'code' => '5108'.random_int(1000, 9999), 'name_ar' => 'رسوم', 'account_type' => 'expense',
            'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true, 'level' => 4,
        ]);

        return CardType::create($attrs + ['accounting_account_id' => $account->id, 'is_active' => true]);
    }

    private function createPageHtml(): string
    {
        return $this->withViewErrors([])->withoutMiddleware()
            ->actingAs(Employee::factory()->create())
            ->get(route('sales-invoices.create'))
            ->assertOk()
            ->getContent();
    }

    public function test_card_fee_is_percentage_plus_fixed_amount_per_operation(): void
    {
        $mada = $this->cardType(['name' => 'مدى', 'fee_percentage' => 0, 'fee_fixed' => 1]);
        $visa = $this->cardType(['name' => 'فيزا', 'fee_percentage' => 2, 'fee_fixed' => 1.5]);

        $this->assertSame(1.0, $mada->feeFor(1000));
        $this->assertSame(21.5, $visa->feeFor(1000));
        $this->assertSame('2% + 1.5 ر.س', $visa->feeLabel());
        $this->assertSame('1 ر.س', $mada->feeLabel());
    }

    public function test_toggle_turns_card_fees_on_and_off(): void
    {
        $this->withoutMiddleware()->actingAs(Employee::factory()->create());

        $this->put(route('settings.card-types.toggle'), ['card_fees_enabled' => 1]);
        $this->assertTrue(Setting::current()->fresh()->card_fees_enabled);

        $this->put(route('settings.card-types.toggle'), ['card_fees_enabled' => 0]);
        $this->assertFalse(Setting::current()->fresh()->card_fees_enabled);
    }

    public function test_invoice_form_shows_static_card_labels_when_fees_are_disabled(): void
    {
        $this->cardType(['name' => 'نوع مخفي', 'fee_percentage' => 1, 'fee_fixed' => 0]);

        $html = $this->createPageHtml();

        $this->assertStringContainsString('name="card_label"', $html);
        $this->assertStringContainsString('ماستر كارد', $html);
        $this->assertStringNotContainsString('name="card_type_id"', $html);
        $this->assertStringNotContainsString('نوع مخفي', $html);
    }

    public function test_invoice_form_lists_configured_card_types_with_their_fees_when_enabled(): void
    {
        Setting::current()->update(['card_fees_enabled' => true]);
        $this->cardType(['name' => 'فيزا', 'fee_percentage' => 2, 'fee_fixed' => 1.5]);

        $html = $this->createPageHtml();

        $this->assertStringContainsString('name="card_type_id"', $html);
        $this->assertStringContainsString('2% + 1.5 ر.س', $html);
        $this->assertStringNotContainsString('name="card_label"', $html);
    }

    public function test_workspace_payment_defaults_are_exposed_to_the_invoice_form(): void
    {
        $account = AccountingAccount::create([
            'code' => '12070002', 'name_ar' => 'صندوق', 'account_type' => 'asset',
            'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true, 'level' => 4,
        ]);
        $cash = CashAccount::create(['name' => 'صندوق مبيعات المعرض', 'type' => 'cash', 'ledger_account_id' => $account->id, 'is_active' => true]);
        Setting::current()->update(['default_cash_account_id' => $cash->id]);

        $this->assertSame($cash->id, Setting::paymentDefaults(collect([$cash->id]))['cash']);
        $this->assertNull(Setting::paymentDefaults(collect([]))['cash']);
        $this->assertMatchesRegularExpression('#"\*":\{"cash":'.$cash->id.'#', $this->createPageHtml());
    }
}
