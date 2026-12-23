<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\PriceQuote;
use App\Models\Workspace;
use App\Services\HtmlToPdfService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** تصدير عروض الأسعار المحددة PDF (ملف لكل عرض، ZIP عند أكثر من واحد). */
class PriceQuotePdfExportTest extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Account::create(['name' => 'مدير', 'email' => 'co-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($this->admin)
            ->post(route('workspaces.store'), ['name' => 'فرع التصدير', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])
            ->assertSessionHasNoErrors();
        CurrentWorkspace::set(Workspace::where('name', 'فرع التصدير')->firstOrFail());

        // لا نحتاج كروم في الاختبار العادي: مولّد وهمي يعيد ترويسة PDF.
        $this->app->instance(HtmlToPdfService::class, new class extends HtmlToPdfService
        {
            public function available(): bool
            {
                return true;
            }

            public function render(string $html): string
            {
                return '%PDF-fake '.(str_contains($html, 'عرض') || $html !== '' ? 'ok' : 'empty');
            }
        });
    }

    private function quote(string $no): PriceQuote
    {
        return PriceQuote::forceCreate(['quote_no' => $no, 'quote_date' => now()->toDateString(), 'walk_in_name' => 'عميل', 'subtotal' => 100, 'tax' => 15, 'total' => 115]);
    }

    public function test_one_selected_quote_downloads_a_single_pdf(): void
    {
        $quote = $this->quote('PQ-0001');

        $response = $this->actingAs($this->admin)->post(route('price-quotes.pdf.export'), ['ids' => [$quote->id]])->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('PQ-0001.pdf', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_several_quotes_download_a_zip_with_one_pdf_each(): void
    {
        $a = $this->quote('PQ-0001');
        $b = $this->quote('PQ-0002');

        $response = $this->actingAs($this->admin)->post(route('price-quotes.pdf.export'), ['ids' => [$a->id, $b->id]])->assertOk();

        $this->assertStringContainsString('.zip', $response->headers->get('Content-Disposition'));
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $names = [$zip->getNameIndex(0), $zip->getNameIndex(1)];
        sort($names);
        $this->assertSame(['PQ-0001.pdf', 'PQ-0002.pdf'], $names);
        $this->assertStringStartsWith('%PDF', $zip->getFromName('PQ-0001.pdf'));
        $zip->close();
    }

    public function test_selection_is_required_and_capped_at_fifty(): void
    {
        $this->actingAs($this->admin)->post(route('price-quotes.pdf.export'), ['ids' => []])->assertSessionHasErrors('ids');
        $this->actingAs($this->admin)->post(route('price-quotes.pdf.export'), ['ids' => range(1, 51)])->assertSessionHasErrors('ids');
    }

    public function test_quotes_of_another_workspace_are_never_exported(): void
    {
        $other = Workspace::create(['name' => 'فرع آخر', 'slug' => 'other-'.str()->random(5), 'type' => 'sub', 'sub_kind' => 'weight_no_stock', 'is_active' => true]);
        CurrentWorkspace::set($other);
        $foreign = $this->quote('PQ-9999');
        CurrentWorkspace::set(Workspace::where('name', 'فرع التصدير')->firstOrFail());

        $this->actingAs($this->admin)->post(route('price-quotes.pdf.export'), ['ids' => [$foreign->id]])->assertNotFound();
    }

    public function test_list_shows_selection_and_pdf_button_only_with_the_export_permission(): void
    {
        $this->quote('PQ-0001');

        $html = $this->actingAs($this->admin)->get(route('price-quotes.index'))->assertOk()->getContent();
        $this->assertTrue(str_contains($html, 'data-bulk-item') && str_contains($html, 'تصدير PDF'));

        $account = Account::create(['name' => 'موظف', 'email' => 'st-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'price_quotes', 'actions' => ['view']]);

        $html = $this->actingAs($account)->get(route('price-quotes.index'))->assertOk()->getContent();
        $this->assertFalse(str_contains($html, 'data-bulk-item') || str_contains($html, 'تصدير PDF'));
        $this->actingAs($account)->post(route('price-quotes.pdf.export'), ['ids' => [1]])->assertForbidden();
    }

    public function test_quote_page_hides_the_return_button_from_an_employee_without_return_permission(): void
    {
        $quote = $this->quote('PQ-0009');

        $account = Account::create(['name' => 'بائع', 'email' => 'st-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'price_quotes', 'actions' => ['view', 'create']]);

        $html = $this->actingAs($account)->get(route('price-quotes.show', $quote))->assertOk()->getContent();
        $this->assertStringContainsString(route('price-quotes.print', $quote), $html);
        $this->assertStringNotContainsString('price-quote-returns/create', $html);
    }

    public function test_convert_to_customer_route_needs_the_edit_action(): void
    {
        $service = app(\App\Services\PagePermissionService::class);
        $account = Account::create(['name' => 'بائع', 'email' => 'st-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'sales_invoices', 'actions' => ['view', 'create', 'post']]);

        $this->assertFalse($service->canAccessRoute($employee, 'sales-invoices.convert-to-customer'));
    }

    public function test_bulk_delete_removes_selected_quotes_and_skips_the_ones_with_a_live_invoice(): void
    {
        $a = $this->quote('PQ-0001');
        $b = $this->quote('PQ-0002');
        $c = $this->quote('PQ-0003');
        \App\Models\SalesInvoice::forceCreate([
            'invoice_no' => 'SI-X1', 'status' => 'draft',
            'source_type' => 'price_quote', 'source_id' => $b->id, 'subtotal' => 0, 'tax' => 0, 'total' => 0,
        ]);

        $response = $this->actingAs($this->admin)->post(route('price-quotes.bulk-destroy'), ['ids' => [$a->id, $b->id]]);
        $response->assertRedirect(route('price-quotes.index'));
        $this->assertStringContainsString('تم حذف 1', session('status'));
        $this->assertStringContainsString('PQ-0002', session('status'));

        $this->assertNull(PriceQuote::find($a->id));
        $this->assertNotNull(PriceQuote::find($b->id));
        $this->assertNotNull(PriceQuote::find($c->id));

        $this->actingAs($this->admin)->post(route('price-quotes.bulk-destroy'), ['ids' => []])->assertSessionHasErrors('ids');
    }

    public function test_bulk_delete_is_forbidden_without_delete_permission_and_never_touches_other_workspaces(): void
    {
        $other = Workspace::create(['name' => 'فرع آخر', 'slug' => 'other-'.str()->random(5), 'type' => 'sub', 'sub_kind' => 'weight_no_stock', 'is_active' => true]);
        CurrentWorkspace::set($other);
        $foreign = $this->quote('PQ-9999');
        CurrentWorkspace::set(Workspace::where('name', 'فرع التصدير')->firstOrFail());

        $this->actingAs($this->admin)->post(route('price-quotes.bulk-destroy'), ['ids' => [$foreign->id]]);
        CurrentWorkspace::set($other);
        $this->assertNotNull(PriceQuote::find($foreign->id));
        CurrentWorkspace::set(Workspace::where('name', 'فرع التصدير')->firstOrFail());

        $account = Account::create(['name' => 'موظف', 'email' => 'bd-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'price_quotes', 'actions' => ['view', 'export']]);
        $mine = $this->quote('PQ-0100');

        $html = $this->actingAs($account)->get(route('price-quotes.index'))->assertOk()->getContent();
        $this->assertFalse(str_contains($html, 'price-quotes/bulk-delete'));
        $this->actingAs($account)->post(route('price-quotes.bulk-destroy'), ['ids' => [$mine->id]])->assertForbidden();
        $this->assertNotNull(PriceQuote::find($mine->id));

        $employee->pagePermissions()->where('page_key', 'price_quotes')->update(['actions' => ['view', 'delete']]);
        $html = $this->actingAs($account)->get(route('price-quotes.index'))->assertOk()->getContent();
        $this->assertTrue(str_contains($html, 'price-quotes/bulk-delete'));
        $this->actingAs($account)->post(route('price-quotes.bulk-destroy'), ['ids' => [$mine->id]])->assertRedirect();
        $this->assertNull(PriceQuote::find($mine->id));
    }

    public function test_real_chrome_renders_the_arabic_quote_when_available(): void
    {
        $service = new HtmlToPdfService();
        if (! $service->available()) {
            $this->markTestSkipped('لا يوجد كروم على هذا الجهاز.');
        }

        $pdf = $service->render('<html dir="rtl"><meta charset="utf-8"><body><h1>عرض سعر</h1></body></html>');

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }
}
