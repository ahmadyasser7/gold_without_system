<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\PriceQuote;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** قالب «عرض السعر» قابل للتعديل باستقلال عن «فاتورة البيع» ويؤثر على طباعة العرض فقط. */
class QuoteTemplateEditorTest extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Account::create(['name' => 'مدير', 'email' => 'co-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($this->admin)->post(route('workspaces.store'), ['name' => 'فرع القالب', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع القالب')->firstOrFail());
    }

    public function test_quote_template_is_listed_editable_and_previews_as_a_quote(): void
    {
        $html = $this->get(route('print-templates.create', ['type' => 'price_quote']))->assertOk()->getContent();
        $this->assertFalse(str_contains($html, 'pq_show_document'), 'quote editor must use the sales-invoice engine, not the A4 bilingual editor');

        $preview = $this->post(route('print-templates.preview'), ['type' => 'price_quote'])->assertOk()->getContent();
        $this->assertTrue(str_contains($preview, 'عرض سعر') && str_contains($preview, 'رقم السند'));
        $this->assertTrue(str_contains($preview, 'size: A5 landscape;'));
    }

    public function test_quote_print_follows_its_own_template_not_the_invoice_one(): void
    {
        Setting::current()->update(['company_name' => 'شركة']);
        PrintTemplate::create(['document_type' => 'price_quote', 'name' => 'عروضنا', 'is_default' => true, 'config' => ['document_title' => 'عرض سعر خاص', 'sales_preprinted_top_space' => '24']]);
        PrintTemplate::create(['document_type' => 'sales_invoice', 'name' => 'فواتيرنا', 'is_default' => true, 'config' => ['document_title' => 'فاتورة خاصة', 'sales_preprinted_top_space' => '24']]);
        $quote = PriceQuote::forceCreate(['quote_no' => 'PQ-0001', 'quote_date' => now()->toDateString(), 'walk_in_name' => 'عميل', 'subtotal' => 100, 'tax' => 15, 'total' => 115]);

        $html = $this->get(route('price-quotes.print', $quote))->assertOk()->getContent();

        $this->assertTrue(str_contains($html, 'عرض سعر خاص'));
        $this->assertFalse(str_contains($html, 'فاتورة خاصة'));
    }

    public function test_number_label_is_editable_in_the_editor_and_applied_to_the_print(): void
    {
        $html = $this->get(route('print-templates.create', ['type' => 'price_quote']))->assertOk()->getContent();
        $this->assertTrue(str_contains($html, 'name="config[document_number_label]"'));

        PrintTemplate::create(['document_type' => 'price_quote', 'name' => 'عروضنا', 'is_default' => true, 'config' => ['document_number_label' => 'رقم المستند', 'sales_preprinted_top_space' => '24']]);
        $quote = PriceQuote::forceCreate(['quote_no' => 'PQ-0001', 'quote_date' => now()->toDateString(), 'walk_in_name' => 'عميل', 'subtotal' => 100, 'tax' => 15, 'total' => 115]);

        $print = $this->get(route('price-quotes.print', $quote))->assertOk()->getContent();
        $this->assertTrue(str_contains($print, 'رقم المستند') && ! str_contains($print, 'رقم السند'));
    }
}
