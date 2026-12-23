<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\DocumentAttachment;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\SalesInvoice;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** صفحة عرض فاتورة البيع (V2): التعليقات والمرفقات، وحقول من رحّل/من ألغى، مع الصلاحيات الفعلية. */
class SalesInvoiceShowExtrasTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $actions, bool $admin = false): array
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'st-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'sales_invoices', 'actions' => $actions]);

        return [$account, $employee];
    }

    private function invoice(string $status = 'draft'): SalesInvoice
    {
        return SalesInvoice::forceCreate([
            'invoice_no' => 'SI-T-'.str()->random(6), 'walk_in_name' => 'عميل', 'channel' => 'store', 'status' => $status,
            'tax_mode' => 'none', 'subtotal' => 100, 'tax' => 0, 'total' => 100, 'payment_method' => 'cash',
        ]);
    }

    public function test_comment_is_saved_trimmed_and_empty_is_rejected(): void
    {
        $invoice = $this->invoice();
        [$user] = $this->staff(['view']);

        $this->actingAs($user)->post(route('sales-invoices.comment', $invoice), ['body' => '  ملاحظة  '])
            ->assertRedirect(route('sales-invoices.show', $invoice).'#notes');
        $this->assertSame('ملاحظة', $invoice->comments()->firstOrFail()->body);

        $this->actingAs($user)->post(route('sales-invoices.comment', $invoice), ['body' => ''])->assertSessionHasErrors('body');
        $this->assertSame(1, $invoice->comments()->count());
    }

    public function test_user_without_any_sales_invoice_permission_cannot_comment_or_attach(): void
    {
        $invoice = $this->invoice();
        [$user] = $this->staff([]);

        $this->actingAs($user)->post(route('sales-invoices.comment', $invoice), ['body' => 'x'])->assertForbidden();
        $this->actingAs($user)->post(route('sales-invoices.attach', $invoice), ['file' => UploadedFile::fake()->create('a.pdf', 5)])->assertForbidden();
        $this->assertSame(0, $invoice->comments()->count());
    }

    public function test_attachment_upload_download_and_remove_rules(): void
    {
        Storage::fake(DocumentAttachment::DISK);
        $invoice = $this->invoice();
        $other = $this->invoice();
        [$owner] = $this->staff(['view']);
        [$stranger] = $this->staff(['view']);

        $this->actingAs($owner)->post(route('sales-invoices.attach', $invoice), ['file' => UploadedFile::fake()->create('s.pdf', 10, 'application/pdf')])->assertRedirect();
        $att = $invoice->attachments()->firstOrFail();
        Storage::disk(DocumentAttachment::DISK)->assertExists($att->path);

        $this->actingAs($owner)->get(route('sales-invoices.attachment', [$invoice, $att]))->assertOk();
        $this->actingAs($owner)->get(route('sales-invoices.attachment', [$other, $att]))->assertNotFound();

        $this->actingAs($owner)->post(route('sales-invoices.attach', $invoice), ['file' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('file');
        $this->assertSame(1, $invoice->attachments()->count());

        $this->actingAs($stranger)->delete(route('sales-invoices.unattach', [$invoice, $att]))->assertForbidden();
        $this->actingAs($owner)->delete(route('sales-invoices.unattach', [$invoice, $att]))->assertRedirect();
        $this->assertSame(0, $invoice->attachments()->count());
        Storage::disk(DocumentAttachment::DISK)->assertMissing($att->path);
    }

    public function test_admin_can_remove_someone_elses_attachment(): void
    {
        Storage::fake(DocumentAttachment::DISK);
        $invoice = $this->invoice();
        [$owner] = $this->staff(['view']);
        [$admin] = $this->staff(['view'], true);

        $this->actingAs($owner)->post(route('sales-invoices.attach', $invoice), ['file' => UploadedFile::fake()->create('s.pdf', 10, 'application/pdf')]);
        $att = $invoice->attachments()->firstOrFail();

        $this->actingAs($admin)->delete(route('sales-invoices.unattach', [$invoice, $att]))->assertRedirect();
        $this->assertSame(0, $invoice->attachments()->count());
    }

    public function test_cancel_records_who_and_when(): void
    {
        $invoice = $this->invoice();
        [$user, $employee] = $this->staff(['view', 'cancel']);

        $this->actingAs($user)->patch(route('sales-invoices.cancel', $invoice));

        $invoice->refresh();
        $this->assertSame('canceled', $invoice->status);
        $this->assertNotNull($invoice->canceled_at);
        $this->assertSame($employee->id, $invoice->canceled_by_employee_id);
    }

    public function test_show_page_renders_with_extra_data_for_posted_and_canceled(): void
    {
        [$user] = $this->staff(['view']);
        foreach (['draft', 'posted', 'canceled'] as $status) {
            $this->actingAs($user)->get(route('sales-invoices.show', $this->invoice($status)))->assertOk();
        }
    }

    public function test_v2_show_renders_for_all_states_mixed_payments_and_limited_permissions(): void
    {
        [$user] = $this->staff(['view']); // بلا تعديل/إلغاء/مرتجع => أزرار مخفية
        foreach (['draft', 'posted', 'canceled'] as $status) {
            $inv = $this->invoice($status);
            $inv->forceFill(['tax_mode' => 'mixed', 'payment_method' => null, 'payment_allocations' => [
                ['method' => 'cash', 'cash_account_id' => 999, 'amount' => 40],
                ['method' => 'card', 'cash_account_id' => 998, 'amount' => 60, 'card_label' => 'مدى'],
            ]])->save();
            $res = $this->actingAs($user)->withUnencryptedCookie('ui_version', 'v2')->get(route('sales-invoices.show', $inv));
            $res->assertOk()->assertSee('gk-root', false)->assertSee('نقدًا — —', false)->assertSee('مدى');
            if ($status === 'draft') {
                $res->assertDontSee('id="bDel"', false)->assertDontSee('id="bEdit"', false)->assertSee('id="bMain"', false);
            } else {
                $res->assertDontSee('id="bMain"', false);
            }
        }
    }

    public function test_show_loads_item_movements_with_the_item_relation(): void
    {
        // الخطأ الكامن: الكنترولر كان يحمّل علاقة jewelryItem غير الموجودة بـItemMovement (اسمها item) فيفشل عند وجود حركات.
        $inv = $this->invoice('posted');
        $category = \App\Models\ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'GP', 'is_active' => true]);
        $warehouse = \App\Models\Warehouse::create(['name' => 'مخزن', 'code' => 'W1', 'type' => 'inventory']);
        $item = \App\Models\JewelryItem::create([
            'item_code' => 'GP-MOV-1', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة الحركة', 'cost' => 100, 'sell_price' => 150, 'status' => 'sold',
        ]);
        \App\Models\ItemMovement::create([
            'jewelry_item_id' => $item->id, 'movement_type' => 'sale_out', 'ref_type' => 'sales_invoice', 'ref_id' => $inv->id,
            'ref_no' => $inv->invoice_no, 'moved_at' => now(),
        ]);
        [$user] = $this->staff(['view']);

        $res = $this->actingAs($user)->withUnencryptedCookie('ui_version', 'v2')->get(route('sales-invoices.show', $inv))->assertOk();
        $res->assertSee('قطعة الحركة')->assertSee('GP-MOV-1');
        $this->assertTrue($res->viewData('movements')->first()->relationLoaded('item'));
    }
}
