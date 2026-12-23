<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** حوار «تسجيل عميل/طرف سريع» V2: الشكل الجديد المشترك (qp) مع بقاء المعرّفات وعقد الحفظ كما هي. */
class QuickPartyDialogV2Test extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ui.v2_all' => true]);
        $this->admin = Account::create(['name' => 'مدير', 'email' => 'qp-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($this->admin)->post(route('workspaces.store'), ['name' => 'فرع قطع', 'sub_kind' => 'pieces', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع قطع')->firstOrFail());
    }

    public function test_sales_invoice_quick_customer_dialog_uses_the_new_compact_design(): void
    {
        $html = $this->actingAs($this->admin)->get(route('sales-invoices.create'))->assertOk()->getContent();
        foreach (['id="dlgCust"', 'id="fCust"', 'id="nc-name"', 'id="nc-phone"', 'id="nc-tax"', 'id="nc-err"', 'id="nc-save"', 'id="nc-close"', 'class="qp"', 'تسجيل عميل سريع', 'حفظ واختيار العميل', 'Ctrl+Enter'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
        // الإجراءات في رأس الحوار (أعلى اليسار) قبل حقول النموذج، والتصميم القديم (بطاقة كبيرة وحقول ui-input) اختفى
        $dlg = substr($html, strpos($html, 'id="dlgCust"'), 3000);
        $this->assertLessThan(strpos($dlg, 'id="nc-name"'), strpos($dlg, 'id="nc-save"'));
        $this->assertStringNotContainsString('ui-field__label" ', substr($dlg, 0, strpos($dlg, '</form>')));
        $this->assertStringContainsString('.qp__f input', $html);
        $this->assertStringContainsString('height:28px', $html);
    }

    public function test_quick_customer_save_contract_is_unchanged(): void
    {
        $r = $this->actingAs($this->admin)->postJson(route('customers.store'), ['name' => 'عميل سريع', 'phone' => '0501234567']);
        $r->assertSuccessful()->assertJsonStructure(['id', 'name']);
        $this->assertTrue(Customer::where('name', 'عميل سريع')->exists());
        $this->actingAs($this->admin)->postJson(route('customers.store'), ['name' => 'س', 'phone' => str_repeat('0', 40)])
            ->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_purchase_and_offer_voucher_quick_party_dialogs_share_the_new_partial(): void
    {
        foreach ([route('purchase-invoices.create'), route('offer-vouchers.create')] as $url) {
            $html = $this->actingAs($this->admin)->get($url)->assertOk()->getContent();
            foreach (['id="dlgQA"', 'id="qaOk"', 'id="qaNo"', 'id="qaErr"', 'id="qaT"', 'id="qaS"', 'id="qaNL"', 'id="qaPR"', 'id="qaOkL"', 'data-qa="name"', 'data-qa="phone"', 'data-qa="notes"', 'class="qp"'] as $needle) {
                $this->assertStringContainsString($needle, $html, $url.' '.$needle);
            }
            $dlg = substr($html, strpos($html, 'id="dlgQA"'), 4000);
            $this->assertLessThan(strpos($dlg, 'id="qa-n"'), strpos($dlg, 'id="qaOk"'));
        }
    }
}
