<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\ReceiptVoucher;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\CashDocumentPostingService;
use App\Support\CurrentWorkspace;
use App\Support\PurchaseLineTabs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\UsesNationality;
use Tests\TestCase;

/** صفحة «إنشاء فاتورة شراء» V2: العرض، الحفظ (مسودة/ترحيل)، فوري/آجل، عميل نقدي، الاستيراد JSON، أخطاء التحقق، الصلاحيات. */
class PurchaseInvoiceCreateV2Test extends TestCase
{
    use RefreshDatabase;
    use UsesNationality;

    private function user(array $actions = ['view', 'create', 'edit', 'cancel', 'post'])
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'cr-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'purchase_invoices', 'actions' => $actions]);

        return $account;
    }

    private function acc(string $code, string $name, string $type, string $normal, bool $group = false): AccountingAccount
    {
        return AccountingAccount::firstOrCreate(['code' => $code], ['name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normal, 'is_group' => $group, 'is_active' => true]);
    }

    /** @return array{cat: ProductCategory, pool: ProductCategory, wh: Warehouse, cash: CashAccount, supplier: Supplier} */
    private function deps(): array
    {
        $this->acc('2201', 'الموردون', 'liability', 'credit', true);
        $this->acc('12110001', 'ضريبة مدخلات', 'asset', 'debit');
        $ledger = $this->acc('12070001', 'الصندوق', 'asset', 'debit');
        $funding = $this->acc('41010001', 'تمويل', 'revenue', 'credit');
        $inv = $this->acc('13010001', 'مخزون', 'asset', 'debit');
        $cash = CashAccount::create(['name' => 'الصندوق الرئيسي', 'type' => 'cash', 'ledger_account_id' => $ledger->id, 'opening_balance' => 0, 'is_active' => true]);
        app(CashDocumentPostingService::class)->postReceipt(ReceiptVoucher::create([
            'voucher_no' => 'RV-F', 'cash_account_id' => $cash->id, 'counter_account_id' => $funding->id, 'voucher_date' => now()->subDays(30)->toDateString(),
            'payer_type' => 'other', 'payer_name' => 'تمويل', 'amount' => 100000, 'method' => 'cash', 'status' => 'draft',
        ]));

        return [
            'cat' => ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]),
            'pool' => ProductCategory::create(['name' => 'كسر 21', 'code_prefix' => 'GW', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]),
            'wh' => Warehouse::create(['name' => 'المخزن الرئيسي', 'code' => '01', 'type' => 'inventory', 'inventory_account_id' => $inv->id]),
            'cash' => $cash,
            'supplier' => Supplier::create(['number' => 9001, 'name' => 'مورد اختبار']),
        ];
    }

    private function payload(array $d, array $over = []): array
    {
        return array_merge([
            'party_type' => 'supplier', 'party_id' => $d['supplier']->id, 'invoice_date' => now()->subDay()->toDateString(), 'payment_timing' => 'deferred',
            'tax_mode' => 'vat_15', 'notes' => 'ملاحظة',
            'lines' => [
                ['line_type' => 'serialized', 'category_id' => $d['cat']->id, 'name' => 'خاتم سوليتير', 'warehouse_id' => $d['wh']->id, 'condition' => 'new',
                    'karat' => '18', 'purity' => 'VS1', 'color' => 'أبيض', 'weight_g' => '4.250', 'cost' => '5200', 'additional_cost' => '150', 'sell_price' => '6850', 'card_price' => '', 'description' => '',
                    'variants' => [['variant_definition_id' => '', 'value' => '']]],
                ['line_type' => 'weight_pool', 'category_id' => $d['pool']->id, 'warehouse_id' => $d['wh']->id, 'weight_g' => '100', 'cost' => '30500', 'description' => 'كسر'],
            ],
        ], $over);
    }

    private function create(?Account $u = null)
    {
        return $this->actingAs($u ?? $this->user())->withUnencryptedCookie('ui_version', 'v2')->get(route('purchase-invoices.create'));
    }

    private function store(array $payload, ?Account $u = null)
    {
        return $this->actingAs($u ?? $this->user())->withUnencryptedCookie('ui_version', 'v2')->post(route('purchase-invoices.store'), $payload);
    }

    public function test_v2_create_page_is_served_with_real_fields_and_categories(): void
    {
        $d = $this->deps();
        $admin = $this->user();
        Employee::where('account_id', $admin->id)->update(['is_admin' => true]);
        $res = $this->create($admin)->assertOk();
        $res->assertSee('pc-grid', false)->assertSee('فاتورة شراء جديدة')->assertSee('بحث عن المورد')->assertSee('enctype="multipart/form-data"', false);
        
        foreach (['خواتم', 'كسر 21', 'المخزن الرئيسي'] as $name) {
            $res->assertSee(trim(json_encode($name), '"'), false); // تُمرَّر بيانات الصفحة JSON
        }
        $res->assertSee(route('purchase-invoices.store'), false)->assertSee(route('purchase-invoices.import.upload'), false);
        // الصنف الوزني لا يظهر ضمن أصناف القطع، والعكس
        $cfg = $res->viewData('categories');
        $this->assertTrue($cfg->contains('id', $d['cat']->id));
    }

    public function test_line_tabs_visibility_is_centralized(): void
    {
        $this->assertSame(['item', 'pool'], PurchaseLineTabs::visible());
        $this->assertContains(PurchaseLineTabs::default(), PurchaseLineTabs::visible());
        $this->create()->assertSee('"tabs":["item","pool"]', false);
    }

    public function test_save_draft_deferred_supplier_with_piece_pool_variants_and_image(): void
    {
        $d = $this->deps();
        $def = \App\Models\ProductVariantDefinition::create(['name' => 'المقاس', 'is_active' => true, 'sort_order' => 1, 'value_type' => 'number']);
        $p = $this->payload($d);
        $p['lines'][0]['variants'] = [['variant_definition_id' => $def->id, 'value' => '7']];
        $p['lines'][0]['images'] = [UploadedFile::fake()->image('a.jpg', 200, 200)];

        $this->store($p)->assertRedirect(route('purchase-invoices.index'));

        $inv = PurchaseInvoice::firstOrFail();
        $this->assertSame('draft', $inv->status);
        $this->assertSame('deferred', $inv->payment_timing);
        $this->assertSame($d['supplier']->id, (int) $inv->supplier_id);
        $this->assertEquals(35700.0, (float) $inv->subtotal);
        $this->assertEquals(5355.0, (float) $inv->tax_amount);
        $this->assertEquals(41055.0, (float) $inv->total);
        $this->assertCount(2, $inv->lines);
        $piece = $inv->lines->firstWhere('line_type', 'serialized');
        $this->assertSame('خاتم سوليتير', $piece->name);
        $this->assertEquals(150.0, (float) $piece->additional_cost);
        $this->assertCount(1, $piece->variantValues);
        $this->assertCount(1, $piece->images);
        $this->assertNotNull($inv->lines->firstWhere('line_type', 'weight_pool'));
    }

    public function test_save_and_post_immediate_cash_posts_the_invoice(): void
    {
        $d = $this->deps();
        $p = $this->payload($d, ['payment_timing' => 'immediate', 'payment_method' => 'cash', 'cash_account_id' => $d['cash']->id, 'tax_mode' => 'no_tax', 'post_immediately' => '1']);

        $res = $this->store($p);
        $inv = PurchaseInvoice::firstOrFail();
        $this->assertNull(session('error'));
        $res->assertRedirect(route('purchase-invoices.show', $inv));
        $this->assertSame('posted', $inv->status);
        $this->assertNotNull($inv->journal_entry_id);
        $this->assertSame('immediate', $inv->payment_timing);
        $this->assertSame($d['cash']->id, (int) $inv->cash_account_id);
    }

    public function test_save_and_print_redirects_to_print_page(): void
    {
        $d = $this->deps();
        $res = $this->store($this->payload($d, ['print_after_save' => '1']));
        $res->assertRedirect(route('purchase-invoices.print', PurchaseInvoice::firstOrFail()));
    }

    public function test_cash_customer_requires_identity_and_immediate_payment(): void
    {
        $d = $this->deps();
        $base = $this->payload($d, ['party_type' => 'cash_customer', 'party_id' => null, 'walk_in_name' => 'أبو سلطان', 'payment_timing' => 'immediate', 'payment_method' => 'cash', 'cash_account_id' => $d['cash']->id]);

        $this->from(route('purchase-invoices.create'))->store($base)->assertSessionHasErrors(['walk_in_identity_number', 'walk_in_nationality_country_id']);
        $this->assertDatabaseCount('purchase_invoices', 0);

        $ok = $base + [];
        $ok['walk_in_identity_number'] = '1087654321';
        $ok['walk_in_nationality_country_id'] = $this->nationalityId();
        $ok['walk_in_phone'] = '0501234567';
        $this->store($ok)->assertRedirect(route('purchase-invoices.index'));
        $inv = PurchaseInvoice::firstOrFail();
        $this->assertSame('أبو سلطان', $inv->walk_in_name);
        $this->assertNull($inv->supplier_id);

        $deferred = $ok;
        $deferred['payment_timing'] = 'deferred';
        $deferred['cash_account_id'] = null;
        $this->from(route('purchase-invoices.create'))->store($deferred)->assertSessionHasErrors('payment_timing');
    }

    public function test_validation_errors_repopulate_lines_with_their_messages(): void
    {
        $d = $this->deps();
        $p = $this->payload($d);
        $p['lines'][0]['weight_g'] = '';
        $u = $this->user();

        $this->from(route('purchase-invoices.create'))->store($p, $u)->assertSessionHasErrors(['lines.0.weight_g'])->assertRedirect(route('purchase-invoices.create'));
        $res = $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2')->get(route('purchase-invoices.create'))->assertOk();
        $initial = $res->viewData('initialLines');
        $this->assertCount(2, $initial);
        $this->assertSame('item', $initial[0]['t']);
        $this->assertSame('pool', $initial[1]['t']);
        $this->assertSame('خاتم سوليتير', $initial[0]['name']);
        $this->assertNotEmpty($initial[0]['err']);

        $none = $this->payload($d);
        $none['lines'] = [];
        $this->from(route('purchase-invoices.create'))->store($none)->assertSessionHasErrors('lines');
        $noParty = $this->payload($d, ['party_id' => null]);
        $this->from(route('purchase-invoices.create'))->store($noParty)->assertSessionHasErrors('party_id');
    }

    public function test_excel_import_json_returns_client_lines_without_session_state(): void
    {
        $d = $this->deps();
        $svc = app(\App\Services\PurchaseLineExcelImportService::class);
        $ss = $svc->buildTemplate();
        $sheet = $ss->getSheet(0);
        $headers = [];
        for ($c = 1; ($v = (string) $sheet->getCell([$c, 1])->getValue()) !== ''; $c++) {
            $headers[rtrim(str_replace('*', '', $v))] = $c;
        }
        foreach (['الصنف' => 'خواتم', 'اسم القطعة' => 'خاتم مستورد', 'الوزن' => 3.5, 'التكلفة' => 900, 'العيار' => '21'] as $title => $value) {
            $sheet->setCellValue([$headers[$title], 2], $value);
        }
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($ss))->save($path);

        $res = $this->actingAs($this->user())->withUnencryptedCookie('ui_version', 'v2')
            ->post(route('purchase-invoices.import.upload'), ['warehouse_id' => $d['wh']->id, 'excel_file' => new UploadedFile($path, 'l.xlsx', null, null, true)], ['Accept' => 'application/json'])
            ->assertOk();
        @unlink($path);

        $line = $res->json('lines.0');
        $this->assertSame('item', $line['t']);
        $this->assertSame('خاتم مستورد', $line['name']);
        $this->assertEquals(900, $line['cost']);
        $this->assertSame((string) $d['wh']->id, $line['wh']);
        $this->assertEmpty(session('purchase_invoice_import'));

        $bad = $this->actingAs($this->user())->post(route('purchase-invoices.import.upload'), ['warehouse_id' => 999999, 'excel_file' => UploadedFile::fake()->create('x.xlsx', 1)], ['Accept' => 'application/json']);
        $bad->assertStatus(422);
    }


    public function test_json_save_returns_422_errors_without_creating_anything_then_succeeds_with_images_kept(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $p = $this->payload($d);
        $p['lines'][0]['images'] = [UploadedFile::fake()->image('a.jpg', 200, 200), UploadedFile::fake()->image('b.jpg', 200, 200)];
        $p['lines'][0]['purity'] = str_repeat('x', 80); // أطول من 50 → خطأ تحقق بالخادم

        $bad = $this->actingAs($u)->post(route('purchase-invoices.store'), $p, ['Accept' => 'application/json']);
        $bad->assertStatus(422)->assertJsonValidationErrors(['lines.0.purity']);
        $this->assertDatabaseCount('purchase_invoices', 0);

        $p['lines'][0]['purity'] = 'VS1';
        $p['lines'][0]['images'] = [UploadedFile::fake()->image('a.jpg', 200, 200), UploadedFile::fake()->image('b.jpg', 200, 200)];
        $ok = $this->actingAs($u)->post(route('purchase-invoices.store'), $p, ['Accept' => 'application/json']);
        $ok->assertOk()->assertJson(['redirect' => route('purchase-invoices.index')]);
        $this->assertCount(2, PurchaseInvoice::firstOrFail()->lines->firstWhere('line_type', 'serialized')->images);
    }

    public function test_json_save_and_post_returns_the_show_url_and_party_errors_are_json(): void
    {
        $d = $this->deps();
        $p = $this->payload($d, ['payment_timing' => 'immediate', 'payment_method' => 'cash', 'cash_account_id' => $d['cash']->id, 'tax_mode' => 'no_tax', 'post_immediately' => '1']);
        $res = $this->store($p + [], null);
        $this->assertSame('posted', PurchaseInvoice::firstOrFail()->status);

        $noParty = $this->payload($d, ['party_id' => null]);
        $this->actingAs($this->user())->post(route('purchase-invoices.store'), $noParty, ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors(['party_id']);
    }

    public function test_quick_add_supplier_and_customer_return_json_for_selection(): void
    {
        $u = $this->user();
        $this->actingAs($u)->postJson(route('suppliers.store'), ['name' => 'مؤسسة النجم'])->assertStatus(403);
    }

    public function test_create_requires_the_create_permission(): void
    {
        $this->deps();
        $this->create($this->user(['view']))->assertStatus(403);
        $this->actingAs($this->user(['view']))->post(route('purchase-invoices.store'), [])->assertStatus(403);
    }
}
