<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\DocumentAttachment;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** صفحة عرض فاتورة الشراء (V2): التعليقات والمرفقات، وحقول من رحّل/من ألغى، مع الصلاحيات الفعلية. */
class PurchaseInvoiceShowExtrasTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $actions, bool $admin = false): array
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'st-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'purchase_invoices', 'actions' => $actions]);

        return [$account, $employee];
    }

    private function supplier(): Supplier
    {
        AccountingAccount::firstOrCreate(['code' => '2201'], ['name_ar' => 'الموردون', 'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);

        return Supplier::firstOrCreate(['name' => 'مورد الاختبار']);
    }

    private function invoice(string $status = 'draft', array $extra = []): PurchaseInvoice
    {
        $supplier = $this->supplier();

        return PurchaseInvoice::forceCreate($extra + [
            'invoice_no' => 'PI-T-'.str()->random(6), 'party_type' => 'supplier', 'supplier_id' => $supplier->id, 'invoice_date' => '2026-06-15',
            'payment_timing' => 'deferred', 'tax_mode' => 'no_tax', 'subtotal' => 100, 'tax_amount' => 0, 'total' => 100, 'status' => $status,
        ]);
    }

    private function showV2($user, PurchaseInvoice $invoice)
    {
        return $this->actingAs($user)->withUnencryptedCookie('ui_version', 'v2')->get(route('purchase-invoices.show', $invoice));
    }

    public function test_comment_is_saved_trimmed_and_empty_is_rejected(): void
    {
        $invoice = $this->invoice();
        [$user] = $this->staff(['view']);

        $this->actingAs($user)->post(route('purchase-invoices.comment', $invoice), ['body' => '  ملاحظة  '])
            ->assertRedirect(route('purchase-invoices.show', $invoice).'#notes');
        $this->assertSame('ملاحظة', $invoice->comments()->firstOrFail()->body);

        $this->actingAs($user)->post(route('purchase-invoices.comment', $invoice), ['body' => ''])->assertSessionHasErrors('body');
        $this->assertSame(1, $invoice->comments()->count());
    }

    public function test_user_without_any_purchase_invoice_permission_cannot_comment_or_attach(): void
    {
        $invoice = $this->invoice();
        [$user] = $this->staff([]);

        $this->actingAs($user)->post(route('purchase-invoices.comment', $invoice), ['body' => 'x'])->assertForbidden();
        $this->actingAs($user)->post(route('purchase-invoices.attach', $invoice), ['file' => UploadedFile::fake()->create('a.pdf', 5)])->assertForbidden();
        $this->assertSame(0, $invoice->comments()->count());
    }

    public function test_attachment_upload_download_and_remove_rules(): void
    {
        Storage::fake(DocumentAttachment::DISK);
        $invoice = $this->invoice();
        $other = $this->invoice();
        [$owner] = $this->staff(['view']);
        [$stranger] = $this->staff(['view']);

        $this->actingAs($owner)->post(route('purchase-invoices.attach', $invoice), ['file' => UploadedFile::fake()->create('s.pdf', 10, 'application/pdf')])->assertRedirect();
        $att = $invoice->attachments()->firstOrFail();
        Storage::disk(DocumentAttachment::DISK)->assertExists($att->path);

        $this->actingAs($owner)->get(route('purchase-invoices.attachment', [$invoice, $att]))->assertOk();
        $this->actingAs($owner)->get(route('purchase-invoices.attachment', [$other, $att]))->assertNotFound();

        $this->actingAs($owner)->post(route('purchase-invoices.attach', $invoice), ['file' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('file');
        $this->assertSame(1, $invoice->attachments()->count());

        $this->actingAs($stranger)->delete(route('purchase-invoices.unattach', [$invoice, $att]))->assertForbidden();
        $this->actingAs($owner)->delete(route('purchase-invoices.unattach', [$invoice, $att]))->assertRedirect();
        $this->assertSame(0, $invoice->attachments()->count());
        Storage::disk(DocumentAttachment::DISK)->assertMissing($att->path);
    }

    public function test_comments_and_attachments_of_a_sales_invoice_do_not_leak_into_purchase(): void
    {
        $invoice = $this->invoice();
        [$user] = $this->staff(['view']);
        // نفس document_id لكن نوع مستند مختلف: لا يظهر ولا يُحمَّل عبر فاتورة الشراء
        $att = DocumentAttachment::forceCreate(['document_type' => \App\Models\SalesInvoice::class, 'document_id' => $invoice->id, 'original_name' => 'x.pdf', 'path' => 'p/x.pdf', 'mime' => 'application/pdf', 'size' => 1]);

        $this->assertSame(0, $invoice->attachments()->count());
        $this->actingAs($user)->get(route('purchase-invoices.attachment', [$invoice, $att]))->assertNotFound();
    }

    public function test_cancel_records_who_and_when(): void
    {
        $invoice = $this->invoice();
        [$user, $employee] = $this->staff(['view', 'cancel']);

        $this->actingAs($user)->patch(route('purchase-invoices.cancel', $invoice));

        $invoice->refresh();
        $this->assertSame('canceled', $invoice->status);
        $this->assertNotNull($invoice->canceled_at);
        $this->assertSame($employee->id, $invoice->canceled_by_employee_id);
    }

    public function test_show_page_renders_in_v2_for_all_statuses_and_shows_who_posted_and_canceled(): void
    {
        [$user, $employee] = $this->staff(['view']);
        $draft = $this->invoice('draft');
        $posted = $this->invoice('posted', ['posted_at' => now(), 'posted_by_employee_id' => $employee->id, 'payment_timing' => 'immediate', 'payment_method' => 'cash']);
        $canceled = $this->invoice('canceled', ['canceled_at' => now(), 'canceled_by_employee_id' => $employee->id]);

        $this->showV2($user, $draft)->assertOk()->assertSee('dv-sheet', false)->assertSee('المسودة:');
        $res = $this->showV2($user, $posted)->assertOk()->assertSee('فاتورة مُرحّلة:')->assertSee('بواسطة '.$employee->name)->assertSee('نسبة السداد')->assertSee('مسدد');
        $res->assertDontSee('id="bPay"', false)->assertDontSee('id="payForm"', false);
        $this->showV2($user, $canceled)->assertOk()->assertSee('فاتورة ملغاة:')->assertSee('أُلغيت الفاتورة وهي مسودة')->assertSee('بواسطة '.$employee->name);
    }

    public function test_deferred_posted_invoice_is_unpaid_with_full_remaining_and_no_pay_button(): void
    {
        [$user] = $this->staff(['view']);
        $posted = $this->invoice('posted', ['posted_at' => now(), 'total' => 321.5]);

        $this->showV2($user, $posted)->assertOk()->assertSee('غير مسدد')->assertSee('المتبقي للمورد')->assertSee('321.50')->assertDontSee('id="bPay"', false);
    }

    public function test_old_show_still_served_without_v2_cookie(): void
    {
        [$user] = $this->staff(['view']);
        $this->actingAs($user)->get(route('purchase-invoices.show', $this->invoice()))->assertOk()->assertDontSee('dv-sheet', false);
    }
}
