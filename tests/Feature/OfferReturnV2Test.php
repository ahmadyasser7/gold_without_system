<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\JewelryItem;
use App\Models\OfferReturn;
use App\Models\OfferVoucher;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** مرتجعات العرض بواجهة V2: القائمة (فلاتر/أعداد/قيمة)، العرض (أسطر/قيد/تعليقات/مرفقات/من رحّل ومن ألغى)، الإنشاء (حفظ JSON/422/حفظ وترحيل). */
class OfferReturnV2Test extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions = ['view', 'create', 'edit', 'cancel', 'post'], bool $admin = true)
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'or-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        if (! $admin) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'offer_returns', 'actions' => $actions]);
        }

        return $account;
    }

    private function acc(string $code, string $name, string $type, string $normal, bool $group = false): AccountingAccount
    {
        return AccountingAccount::firstOrCreate(['code' => $code], ['name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normal, 'is_group' => $group, 'is_active' => true]);
    }

    private function deps(): array
    {
        $this->acc('2201', 'الموردون', 'liability', 'credit', true);
        $this->acc('2203', 'دائنون', 'liability', 'credit', true);
        $wh = Warehouse::create([
            'name' => 'مستودع العرض', 'code' => 'OW', 'type' => 'offer',
            'offer_holding_account_id' => $this->acc('12010001', 'سجل الأمانات', 'asset', 'debit')->id,
            'offer_liability_customer_account_id' => $this->acc('22080001', 'أمانات عملاء', 'liability', 'credit')->id,
            'offer_liability_supplier_account_id' => $this->acc('22080002', 'أمانات موردين', 'liability', 'credit')->id,
        ]);

        return [
            'cat' => ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]),
            'wh' => $wh,
            'supplier' => Supplier::create(['number' => 9001, 'name' => 'مورد العرض']),
            'customer' => Customer::create(['number' => 7001, 'name' => 'عميل العرض', 'phone' => '0500000001']),
        ];
    }

    private function v2(Account $u)
    {
        return $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2');
    }

    /** سند عرض مرحَّل بسطر قطعة واحد (تكلفة 5200). */
    private function postedVoucher(array $d, string $kind = 'supplier'): OfferVoucher
    {
        $v = OfferVoucher::create([
            'voucher_no' => OfferVoucher::nextNumber(), 'party_type' => $kind,
            'customer_id' => $kind === 'customer' ? $d['customer']->id : null, 'supplier_id' => $kind === 'supplier' ? $d['supplier']->id : null,
            'voucher_date' => now()->toDateString(), 'payment_timing' => 'deferred', 'subtotal' => 5200, 'status' => 'draft',
        ]);
        $v->lines()->create(['category_id' => $d['cat']->id, 'line_type' => 'serialized', 'name' => 'خاتم', 'warehouse_id' => $d['wh']->id, 'karat' => '18', 'weight_g' => 4.25, 'cost' => 5200, 'additional_cost' => 0, 'sell_price' => 6000, 'condition' => 'used']);
        app(\App\Services\PurchaseDocumentPostingService::class)->postOfferVoucher($v->refresh());

        return $v->refresh()->load('lines');
    }

    private function makeReturn(OfferVoucher $v, string $status = 'draft'): OfferReturn
    {
        $line = $v->lines->first();
        $r = OfferReturn::create(['return_no' => OfferReturn::nextNumber(), 'offer_voucher_id' => $v->id, 'return_date' => now()->toDateString(), 'status' => 'draft', 'notes' => 'ملاحظة مرتجع']);
        $r->lines()->create(['offer_voucher_line_id' => $line->id, 'jewelry_item_id' => $line->jewelry_item_id, 'line_type' => 'serialized', 'reason' => 'انتهت مدة العرض']);
        if ($status === 'posted') {
            app(\App\Services\PurchaseDocumentPostingService::class)->postOfferReturn($r->refresh());
        } elseif ($status === 'canceled') {
            $r->update(['status' => 'canceled']);
        }

        return $r->refresh();
    }

    public function test_index_renders_with_counts_value_and_filters(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $this->makeReturn($this->postedVoucher($d, 'supplier'), 'draft');
        $this->makeReturn($this->postedVoucher($d, 'customer'), 'canceled');

        $res = $this->v2($u)->get(route('offer-returns.index'))->assertOk();
        $res->assertSee('مرتجعات العرض')->assertSee('مرتجع عرض جديد')->assertSee('lst-grid', false)->assertSee('5,200.00');
        $this->assertSame(['draft' => 1, 'posted' => 0, 'canceled' => 1, 'all' => 2], $res->viewData('statusCounts'));

        $only = $this->v2($u)->get(route('offer-returns.index', ['kind' => 'customer']))->assertOk();
        $this->assertSame(1, $only->viewData('returns')->total());
        $this->assertSame(['draft' => 0, 'posted' => 0, 'canceled' => 1, 'all' => 1], $only->viewData('statusCounts'));

        $this->v2($u)->get(route('offer-returns.index', ['status' => 'draft', 'from' => '2000/01/01', 'to' => '2999/01/01']))->assertOk()
            ->assertViewHas('returns', fn ($p) => $p->total() === 1);
        $this->v2($u)->get(route('offer-returns.index', ['search' => 'لا-يوجد-هذا']))->assertOk()->assertViewHas('returns', fn ($p) => $p->total() === 0);
    }

    public function test_show_page_posted_records_who_posted_and_entry(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $v = $this->postedVoucher($d);
        $r = $this->makeReturn($v);

        $this->v2($u)->get(route('offer-returns.show', $r))->assertOk()
            ->assertSee('مرتجع عرض')->assertSee($r->return_no)->assertSee($v->voucher_no)->assertSee('ترحيل المرتجع')->assertSee('انتهت مدة العرض');

        $this->v2($u)->patch(route('offer-returns.post', $r))->assertRedirect(route('offer-returns.show', $r));
        $r->refresh();
        $this->assertSame('posted', $r->status);
        $this->assertSame(Employee::where('account_id', $u->id)->value('id'), $r->posted_by_employee_id);

        $res = $this->v2($u)->get(route('offer-returns.show', $r))->assertOk()->assertSee('مرتجع مُرحّل')->assertSee('أُعيدت للطرف')->assertSee('5,200.00');
        $res->assertDontSee('ترحيل المرتجع</span>', false);
    }

    public function test_cancel_records_who_and_when_and_comments_and_attachments_work(): void
    {
        Storage::fake('local');
        $d = $this->deps();
        $u = $this->user();
        $r = $this->makeReturn($this->postedVoucher($d));

        $this->v2($u)->post(route('offer-returns.comment', $r), ['body' => 'تعليق تجريبي'])->assertRedirect();
        $this->assertSame(1, $r->comments()->count());
        $this->v2($u)->post(route('offer-returns.attach', $r), ['file' => UploadedFile::fake()->create('ايصال.pdf', 40, 'application/pdf')])->assertRedirect();
        $att = $r->attachments()->first();
        $this->assertNotNull($att);
        $this->v2($u)->get(route('offer-returns.show', $r))->assertOk()->assertSee('تعليق تجريبي')->assertSee('ايصال.pdf');
        $this->v2($u)->get(route('offer-returns.attachment', [$r, $att]))->assertOk();
        $this->v2($u)->delete(route('offer-returns.unattach', [$r, $att]))->assertRedirect();
        $this->assertSame(0, $r->attachments()->count());

        $this->v2($u)->patch(route('offer-returns.cancel', $r))->assertRedirect();
        $r->refresh();
        $this->assertSame('canceled', $r->status);
        $this->assertNotNull($r->canceled_at);
        $this->assertSame(Employee::where('account_id', $u->id)->value('id'), $r->canceled_by_employee_id);
        $this->v2($u)->get(route('offer-returns.show', $r))->assertOk()->assertSee('مرتجع ملغى');
    }

    public function test_create_page_content_and_party_preselect(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $this->v2($u)->get(route('offer-returns.create'))->assertOk()
            ->assertSee('مرتجع عرض جديد')->assertSee('تاريخ المرتجع')->assertSee('معاينة القيد الآلي')->assertSee('حفظ وترحيل')->assertDontSee('طريقة التسوية');

        $res = $this->v2($u)->get(route('offer-returns.create', ['party_type' => 'customer', 'party_id' => $d['customer']->id]))->assertOk();
        $res->assertSee('"type":"customer"', false)->assertSee('"kind":"customer"', false);
    }

    public function test_store_json_draft_422_and_post_immediately(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $v = $this->postedVoucher($d);
        $lineId = $v->lines->first()->id;

        // 422: لا بنود
        $this->v2($u)->postJson(route('offer-returns.store'), ['party_type' => 'supplier', 'party_id' => $d['supplier']->id, 'return_date' => now()->toDateString()])
            ->assertStatus(422);

        // مسودة
        $res = $this->v2($u)->postJson(route('offer-returns.store'), [
            'party_type' => 'supplier', 'party_id' => $d['supplier']->id, 'return_date' => now()->toDateString(), 'notes' => 'ن',
            'line_ids' => [$lineId], 'reasons' => [$lineId => 'عيب في التصنيع'],
        ])->assertOk()->assertJsonStructure(['redirect']);
        $r = OfferReturn::first();
        $this->assertSame('draft', $r->status);
        $this->assertSame('عيب في التصنيع', $r->lines->first()->reason);
        $this->assertStringContainsString('/offer-returns/'.$r->id, $res->json('redirect'));
        $this->assertSame('in_stock', JewelryItem::find($v->lines->first()->jewelry_item_id)->status);

        // قطعة لطرف آخر → 422
        $this->v2($u)->postJson(route('offer-returns.store'), [
            'party_type' => 'customer', 'party_id' => $d['customer']->id, 'return_date' => now()->toDateString(),
            'line_ids' => [$lineId], 'reasons' => [$lineId => 'x'],
        ])->assertStatus(422);

        // حفظ وترحيل
        $r->delete();
        $this->v2($u)->postJson(route('offer-returns.store'), [
            'party_type' => 'supplier', 'party_id' => $d['supplier']->id, 'return_date' => now()->toDateString(),
            'line_ids' => [$lineId], 'reasons' => [$lineId => 'انتهت مدة العرض'], 'post_immediately' => 1,
        ])->assertOk();
        $r2 = OfferReturn::latest('id')->first();
        $this->assertSame('posted', $r2->status, (string) session('error'));
        $this->assertNotNull($r2->journal_entry_id);
        $this->assertSame('returned', JewelryItem::find($v->lines->first()->jewelry_item_id)->status);
    }

    public function test_returnable_items_endpoint_lists_party_items(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $v = $this->postedVoucher($d);
        $this->v2($u)->getJson(route('offer-returns.returnable-items', ['party_type' => 'supplier', 'party_id' => $d['supplier']->id]))
            ->assertOk()->assertJsonPath('invoices_count', 1)->assertJsonCount(1, 'items')->assertJsonPath('items.0.invoice_no', $v->voucher_no);
        $this->v2($u)->getJson(route('offer-returns.returnable-items', ['party_type' => 'customer', 'party_id' => $d['customer']->id]))
            ->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_permissions_view_only_cannot_create(): void
    {
        $d = $this->deps();
        $u = $this->user(['view'], false);
        $r = $this->makeReturn($this->postedVoucher($d));
        $this->v2($u)->get(route('offer-returns.index'))->assertOk()->assertDontSee('id="bNew"', false);
        $this->v2($u)->get(route('offer-returns.show', $r))->assertOk()->assertDontSee('id="bMain"', false)->assertDontSee('id="bDel"', false);
        $this->v2($u)->get(route('offer-returns.create'))->assertForbidden();
    }

    /** سند عرض مرحَّل بسطري قطعة (5200 و3000). */
    private function twoLineVoucher(array $d): OfferVoucher
    {
        $v = OfferVoucher::create([
            'voucher_no' => OfferVoucher::nextNumber(), 'party_type' => 'supplier', 'supplier_id' => $d['supplier']->id,
            'voucher_date' => now()->subDays(3)->toDateString(), 'payment_timing' => 'deferred', 'subtotal' => 8200, 'status' => 'draft',
        ]);
        foreach ([['خاتم', 5200], ['سوار', 3000]] as [$n, $c]) {
            $v->lines()->create(['category_id' => $d['cat']->id, 'line_type' => 'serialized', 'name' => $n, 'warehouse_id' => $d['wh']->id, 'karat' => '18', 'weight_g' => 4.25, 'cost' => $c, 'additional_cost' => 0, 'sell_price' => $c + 800, 'condition' => 'used']);
        }
        app(\App\Services\PurchaseDocumentPostingService::class)->postOfferVoucher($v->refresh());

        return $v->refresh()->load('lines.jewelryItem');
    }

    private function postedReturnOf(OfferVoucher $v, array $lineIdx): OfferReturn
    {
        $r = OfferReturn::create(['return_no' => OfferReturn::nextNumber(), 'offer_voucher_id' => $v->id, 'return_date' => now()->toDateString(), 'status' => 'draft']);
        foreach ($lineIdx as $i) {
            $l = $v->lines[$i];
            $r->lines()->create(['offer_voucher_line_id' => $l->id, 'jewelry_item_id' => $l->jewelry_item_id, 'line_type' => 'serialized', 'reason' => 'انتهت مدة العرض']);
        }
        app(\App\Services\PurchaseDocumentPostingService::class)->postOfferReturn($r->refresh());

        return $r->refresh();
    }

    public function test_posted_return_can_be_corrected_by_swapping_items_and_entry_is_rebuilt(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $v = $this->twoLineVoucher($d);
        [$a, $b] = [$v->lines[0], $v->lines[1]];
        $r = $this->postedReturnOf($v, [0]);
        $entryId = $r->journal_entry_id;
        $this->assertSame('returned', $a->jewelryItem->fresh()->status);

        $this->v2($u)->putJson(route('offer-returns.update', $r), [
            'correct_lines' => 1, 'correction_reason' => 'اخترنا القطعة الخطأ سابقًا',
            'return_date' => now()->toDateString(), 'notes' => 'بعد التصحيح',
            'line_ids' => [$b->id], 'reasons' => [$b->id => 'زيادة عن المطلوب'],
        ])->assertOk()->assertJsonStructure(['redirect']);

        $this->assertSame('in_stock', $a->jewelryItem->fresh()->status);
        $this->assertSame('returned', $b->jewelryItem->fresh()->status);
        $r->refresh();
        $this->assertSame($entryId, $r->journal_entry_id);
        $this->assertSame([$b->id], $r->lines()->pluck('offer_voucher_line_id')->all());
        $this->assertSame('بعد التصحيح', $r->notes);
        $entry = $r->journalEntry->load('lines');
        $this->assertEqualsWithDelta(3000.0, (float) $entry->lines->sum('credit'), 0.001);
        $this->assertEqualsWithDelta(3000.0, (float) $entry->lines->sum('debit'), 0.001);
        $this->assertDatabaseHas('item_movements', ['jewelry_item_id' => $a->jewelry_item_id, 'movement_type' => 'offer_return_correction']);
        $this->assertDatabaseHas('item_movements', ['jewelry_item_id' => $b->jewelry_item_id, 'movement_type' => 'offer_return']);
    }

    public function test_correction_adds_item_and_rejects_short_reason_and_changed_item(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $v = $this->twoLineVoucher($d);
        [$a, $b] = [$v->lines[0], $v->lines[1]];
        $r = $this->postedReturnOf($v, [0]);
        $base = ['correct_lines' => 1, 'return_date' => now()->toDateString(), 'line_ids' => [$a->id, $b->id]];

        $this->v2($u)->putJson(route('offer-returns.update', $r), $base + ['correction_reason' => 'قصير'])->assertStatus(422)->assertJsonValidationErrors('correction_reason');
        $this->assertSame('in_stock', $b->jewelryItem->fresh()->status);

        $this->v2($u)->putJson(route('offer-returns.update', $r), $base + ['correction_reason' => 'إضافة السوار المنسي'])->assertOk();
        $this->assertSame('returned', $b->jewelryItem->fresh()->status);
        $this->assertEqualsWithDelta(8200.0, (float) $r->refresh()->journalEntry->lines->sum('credit'), 0.001);

        // قطعة تغيّرت حالتها بعد الإرجاع لا تُحذف
        $a->jewelryItem->update(['status' => 'sold']);
        $this->v2($u)->putJson(route('offer-returns.update', $r), ['correct_lines' => 1, 'return_date' => now()->toDateString(), 'line_ids' => [$b->id], 'correction_reason' => 'محاولة حذف قطعة مباعة'])->assertStatus(422);
        $this->assertSame('sold', $a->jewelryItem->fresh()->status);
        $this->assertCount(2, $r->fresh()->lines);
    }

    public function test_edit_page_and_returnable_items_include_current_lines(): void
    {
        $d = $this->deps();
        $u = $this->user();
        $v = $this->twoLineVoucher($d);
        $r = $this->postedReturnOf($v, [0]);

        $this->v2($u)->get(route('offer-returns.edit', $r))->assertOk()->assertSee('تصحيح')->assertSee('d-reason', false)->assertSee('correct_lines', false);

        $res = $this->v2($u)->getJson(route('offer-returns.returnable-items', ['party_type' => 'supplier', 'party_id' => $d['supplier']->id, 'return_id' => $r->id]))->assertOk();
        $this->assertCount(2, $res->json('items'));
        $this->assertSame([true], collect($res->json('items'))->where('line_id', $v->lines[0]->id)->pluck('on_return')->all());
        $plain = $this->v2($u)->getJson(route('offer-returns.returnable-items', ['party_type' => 'supplier', 'party_id' => $d['supplier']->id]))->assertOk();
        $this->assertCount(1, $plain->json('items'));
    }
}
