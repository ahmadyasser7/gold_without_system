<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\OfferVoucher;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** سندات العرض بواجهة V2: القائمة (فلاتر/أعداد التبويبات)، العرض (أسطر غنية/تعليقات/مرفقات/من رحّل ومن ألغى)، الإنشاء (حفظ JSON/422/استيراد/لافتة غياب المستودع). */
class OfferVoucherV2Test extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions = ['view', 'create', 'edit', 'cancel', 'post'], bool $admin = true)
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'ov-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        if (! $admin) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'offer_vouchers', 'actions' => $actions]);
        }

        return $account;
    }

    private function acc(string $code, string $name, string $type, string $normal, bool $group = false): AccountingAccount
    {
        return AccountingAccount::firstOrCreate(['code' => $code], ['name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normal, 'is_group' => $group, 'is_active' => true]);
    }

    private function deps(bool $withWarehouse = true): array
    {
        $this->acc('2201', 'الموردون', 'liability', 'credit', true);
        $this->acc('2203', 'دائنون', 'liability', 'credit', true);
        $wh = $withWarehouse ? Warehouse::create([
            'name' => 'مستودع العرض', 'code' => 'OW', 'type' => 'offer',
            'offer_holding_account_id' => $this->acc('12010001', 'سجل الأمانات', 'asset', 'debit')->id,
            'offer_liability_customer_account_id' => $this->acc('22080001', 'أمانات عملاء', 'liability', 'credit')->id,
            'offer_liability_supplier_account_id' => $this->acc('22080002', 'أمانات موردين', 'liability', 'credit')->id,
        ]) : null;

        return [
            'cat' => ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]),
            'wh' => $wh,
            'supplier' => Supplier::create(['number' => 9001, 'name' => 'مورد العرض']),
            'customer' => Customer::create(['number' => 7001, 'name' => 'عميل العرض', 'phone' => '0500000001']),
        ];
    }

    private function payload(array $d, array $over = []): array
    {
        return array_merge([
            'party_type' => 'supplier', 'party_id' => $d['supplier']->id, 'voucher_date' => now()->subDay()->toDateString(), 'notes' => 'ملاحظة',
            'lines' => [[
                'line_type' => 'serialized', 'category_id' => $d['cat']->id, 'name' => 'خاتم عرض', 'warehouse_id' => $d['wh']->id, 'condition' => 'used',
                'karat' => '18', 'weight_g' => '4.250', 'cost' => '5200', 'additional_cost' => '150', 'sell_price' => '6850', 'card_price' => '7200',
                'profit_share_enabled' => '1', 'profit_share_percent' => '10', 'description' => 'وصف', 'extra_number' => 'EX-1', 'model_number' => 'M-1',
            ]],
        ], $over);
    }

    private function v2(Account $u)
    {
        return $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function makeVoucher(array $d, string $status = 'draft', string $kind = 'supplier'): OfferVoucher
    {
        $v = OfferVoucher::create([
            'voucher_no' => OfferVoucher::nextNumber(), 'party_type' => $kind,
            'customer_id' => $kind === 'customer' ? $d['customer']->id : null, 'supplier_id' => $kind === 'supplier' ? $d['supplier']->id : null,
            'voucher_date' => now()->toDateString(), 'payment_timing' => 'deferred', 'subtotal' => 5200, 'status' => 'draft',
        ]);
        $v->lines()->create(['category_id' => $d['cat']->id, 'line_type' => 'serialized', 'name' => 'خاتم', 'warehouse_id' => $d['wh']->id, 'karat' => '18', 'weight_g' => 4.25, 'cost' => 5200, 'additional_cost' => 0, 'sell_price' => 6000, 'condition' => 'used', 'profit_share_percent' => 12]);
        if ($status === 'posted') {
            app(\App\Services\PurchaseDocumentPostingService::class)->postOfferVoucher($v->refresh());
        } elseif ($status === 'canceled') {
            $v->update(['status' => 'canceled']);
        }

        return $v->refresh();
    }

    public function test_index_renders_with_counts_and_filters(): void
    {
        $d = $this->deps();
        $this->makeVoucher($d, 'draft', 'supplier');
        $this->makeVoucher($d, 'canceled', 'customer');
        $u = $this->user();

        $res = $this->v2($u)->get(route('offer-vouchers.index'))->assertOk();
        $res->assertSee('سندات العرض')->assertSee('سند عرض جديد')->assertSee('lst-grid', false);
        $this->assertSame(['draft' => 1, 'posted' => 0, 'canceled' => 1, 'all' => 2], $res->viewData('statusCounts'));

        $only = $this->v2($u)->get(route('offer-vouchers.index', ['kind' => 'customer']))->assertOk();
        $this->assertSame(1, $only->viewData('vouchers')->total());
        $this->assertSame(['draft' => 0, 'posted' => 0, 'canceled' => 1, 'all' => 1], $only->viewData('statusCounts'));

        $this->v2($u)->get(route('offer-vouchers.index', ['status' => 'draft', 'from' => '2000/01/01', 'to' => '2999/01/01']))->assertOk()
            ->assertViewHas('vouchers', fn ($p) => $p->total() === 1);
    }

    public function test_index_shows_no_warehouse_banner_and_disables_new_button(): void
    {
        $this->deps(false);
        $this->v2($this->user())->get(route('offer-vouchers.index'))->assertOk()->assertSee('لا يوجد مستودع عرض فعّال')->assertSee('aria-disabled="true"', false);
    }

    public function test_show_page_rich_lines_and_posted_by(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $v = $this->makeVoucher($d, 'posted');
        $v->update(['posted_by_employee_id' => Employee::where('account_id', $u->id)->value('id')]);

        $res = $this->v2($u)->get(route('offer-vouchers.show', $v))->assertOk();
        $res->assertSee('سند عرض')->assertSee($v->voucher_no)->assertSee('data-tg="0"', false)->assertSee('نسبة مشاركة الربح')->assertSee('12%')
            ->assertSee('مستودع العرض')->assertSee('مرتجع عرض')->assertSee('التسوية');
        $res->assertDontSee('المدفوعات');

        $draft = $this->makeVoucher($d);
        $this->v2($u)->get(route('offer-vouchers.show', $draft))->assertOk()->assertSee('ترحيل السند');
    }

    public function test_cancel_records_who_and_when_and_comments_and_attachments_work(): void
    {
        Storage::fake('local');
        $d = $this->deps();
        $u = $this->user();
        $v = $this->makeVoucher($d);

        $this->v2($u)->post(route('offer-vouchers.comment', $v), ['body' => 'تعليق تجريبي'])->assertRedirect();
        $this->assertSame(1, $v->comments()->count());

        $this->v2($u)->post(route('offer-vouchers.attach', $v), ['file' => UploadedFile::fake()->create('عقد.pdf', 20, 'application/pdf')])->assertRedirect();
        $this->assertSame(1, $v->attachments()->count());
        $att = $v->attachments()->first();
        $this->v2($u)->get(route('offer-vouchers.attachment', [$v, $att]))->assertOk();
        $this->v2($u)->delete(route('offer-vouchers.unattach', [$v, $att]))->assertRedirect();
        $this->assertSame(0, $v->attachments()->count());

        $this->v2($u)->patch(route('offer-vouchers.cancel', $v))->assertRedirect();
        $v->refresh();
        $this->assertSame('canceled', $v->status);
        $this->assertNotNull($v->canceled_at);
        $this->assertSame(Employee::where('account_id', $u->id)->value('id'), $v->canceled_by_employee_id);
        $this->v2($u)->get(route('offer-vouchers.show', $v))->assertOk()->assertSee('سند ملغى');
    }

    public function test_create_page_is_served_with_offer_warehouses_and_profit_share(): void
    {
        $d = $this->deps();
        $res = $this->v2($this->user())->get(route('offer-vouchers.create'))->assertOk();
        $res->assertSee('سند عرض جديد')->assertSee('مشاركة الربح')->assertSee('enctype="multipart/form-data"', false)->assertSee(route('offer-vouchers.store'), false)
            ->assertSee('"defCond":"used"', false)->assertSee('"defWh":"'.$d['wh']->id.'"', false)->assertDontSee('توقيت التسديد')->assertDontSee('نوع الضريبة');
        $res->assertDontSee('id="noWh"', false);
    }

    public function test_create_page_warns_when_no_offer_warehouse(): void
    {
        $this->deps(false);
        $this->v2($this->user())->get(route('offer-vouchers.create'))->assertOk()->assertSee('id="noWh"', false)->assertSee('"noWh":true', false);
    }

    public function test_store_json_draft_then_422_then_post(): void
    {
        $d = $this->deps();
        $u = $this->user();

        $bad = $this->payload($d);
        $bad['lines'][0]['profit_share_percent'] = '250';
        $this->actingAs($u)->postJson(route('offer-vouchers.store'), $bad)->assertStatus(422)->assertJsonValidationErrors(['lines.0.profit_share_percent']);
        $this->assertSame(0, OfferVoucher::count());

        $ok = $this->actingAs($u)->postJson(route('offer-vouchers.store'), $this->payload($d))->assertOk();
        $this->assertSame(route('offer-vouchers.index'), $ok->json('redirect'));
        $v = OfferVoucher::firstOrFail();
        $this->assertSame('draft', $v->status);
        $this->assertSame('deferred', $v->payment_timing);
        $this->assertSame(10.0, (float) $v->lines->first()->profit_share_percent);

        $posted = $this->actingAs($u)->postJson(route('offer-vouchers.store'), $this->payload($d) + ['post_immediately' => 1, 'print_after_save' => 1])->assertOk();
        $this->assertStringContainsString('/print', $posted->json('redirect'));
        $p = OfferVoucher::orderByDesc('id')->first();
        $this->assertSame('posted', $p->status);
        $this->assertNotNull($p->journal_entry_id);
        $this->assertSame(Employee::where('account_id', $u->id)->value('id'), $p->posted_by_employee_id);
    }

    public function test_import_upload_returns_json_lines(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $sheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $svc = app(\App\Services\PurchaseLineExcelImportService::class);
        $sheet = $svc->buildTemplate(withProfitShare: true);
        $path = tempnam(sys_get_temp_dir(), 'ov').'.xlsx';
        (new Xlsx($sheet))->save($path);
        $res = $this->actingAs($u)->post(route('offer-vouchers.import.upload'), ['warehouse_id' => $d['wh']->id, 'excel_file' => new UploadedFile($path, 'ov.xlsx', null, null, true)], ['Accept' => 'application/json']);
        // القالب بلا صفوف بيانات: 422 JSON برسالة، لا إعادة توجيه
        $res->assertStatus(422)->assertJsonStructure(['message']);
    }

    public function test_import_upload_with_rows_returns_lines_with_errors_and_offer_warehouse(): void
    {
        $d = $this->deps();
        $svc = app(\App\Services\PurchaseLineExcelImportService::class);
        $ss = $svc->buildTemplate(withProfitShare: true);
        $sh = $ss->getSheet(0);
        $h = [];
        for ($c = 1; ($v = (string) $sh->getCell([$c, 1])->getValue()) !== ''; $c++) {
            $h[rtrim(str_replace('*', '', $v))] = $c;
        }
        foreach ([['خواتم', 'خاتم مستورد', 3.5, 900, '21'], ['صنف غير موجود', 'قطعة خطأ', 1, 100, '21']] as $i => $r) {
            foreach (['الصنف' => $r[0], 'اسم القطعة' => $r[1], 'الوزن' => $r[2], 'التكلفة' => $r[3], 'العيار' => $r[4]] as $t => $val) {
                $sh->setCellValue([$h[$t], $i + 2], $val);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'ov').'.xlsx';
        (new Xlsx($ss))->save($path);

        $res = $this->actingAs($this->user())->post(route('offer-vouchers.import.upload'), ['warehouse_id' => $d['wh']->id, 'excel_file' => new UploadedFile($path, 'ov.xlsx', null, null, true)], ['Accept' => 'application/json'])->assertOk();
        $lines = $res->json('lines');
        $this->assertCount(2, $lines);
        $this->assertSame((string) $d['wh']->id, $lines[0]['wh']);
        $this->assertSame('خاتم مستورد', $lines[0]['name']);
        $this->assertSame([], $lines[0]['err']);
        $this->assertNotEmpty($lines[1]['err']);
        $this->assertArrayHasKey('psp', $lines[0]);
    }

    public function test_permissions_hide_create_for_view_only_employee(): void
    {
        $d = $this->deps();
        $this->makeVoucher($d);
        $u = $this->user(['view'], false);
        $this->v2($u)->get(route('offer-vouchers.index'))->assertOk()->assertDontSee('سند عرض جديد');
        $this->v2($u)->get(route('offer-vouchers.create'))->assertForbidden();
    }
}
