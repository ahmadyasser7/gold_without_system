<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\ActivityLog;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\CustomerPayout;
use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\OfferReturn;
use App\Models\OfferVoucher;
use App\Models\OfferVoucherLine;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\PurchaseDocumentPostingService;
use App\Services\SalesDocumentPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * تصحيح سند عرض مُرحّل: السند يبقى مُرحّلًا بنفس رقمه ويُعاد بناء قيده وأثره المخزوني في
 * مكانهما. الاختبارات تمر بالراوت الفعلي (PUT offer-vouchers.update).
 */
class PostedOfferVoucherEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_only_the_date_rebuilds_the_same_entry_in_place(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();
        $entryId = $voucher->journal_entry_id;
        $entryNo = $voucher->journalEntry->entry_no;
        $newDate = now()->subDays(3)->toDateString();

        $this->openEditPage($voucher)
            ->assertOk()
            ->assertSee('هذا السند مُرحّل')
            ->assertSee('correction_reason', false)
            ->assertSee('lines[0][id]', false);

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['voucher_date' => $newDate]))->assertRedirect(route('offer-vouchers.show', $voucher));

        $voucher->refresh()->load('journalEntry.lines');

        $this->assertSame('posted', $voucher->status);
        $this->assertSame($newDate, $voucher->voucher_date->toDateString());
        $this->assertSame($entryId, $voucher->journal_entry_id);
        $this->assertSame($entryNo, $voucher->journalEntry->entry_no);
        $this->assertSame($newDate, $voucher->journalEntry->entry_date->toDateString());
        $this->assertSame(8000.0, (float) $voucher->subtotal);
        $this->assertSame(8000.0, (float) $voucher->journalEntry->lines->sum('debit'));
        $this->assertSame(8000.0, (float) $voucher->journalEntry->lines->sum('credit'));

        $this->assertSame(1, ItemMovement::where('jewelry_item_id', $lines[0]->jewelry_item_id)->count());
        $this->assertSame(
            $newDate,
            ItemMovement::where('jewelry_item_id', $lines[0]->jewelry_item_id)->firstOrFail()->moved_at->toDateString(),
        );
    }

    public function test_item_code_on_the_voucher_details_links_to_the_item_details_not_the_edit_page(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();
        $item = $lines[0]->fresh()->jewelryItem;

        $html = $this->actingAsEmployee()->get(route('offer-vouchers.show', $voucher))->assertOk()->getContent();

        $this->assertStringContainsString(route('items.show', $item), $html);
        $this->assertStringNotContainsString(route('items.edit', $item), $html);
    }

    public function test_line_cost_is_corrected_and_the_liability_follows_the_new_total(): void
    {
        ['voucher' => $voucher, 'lines' => $lines, 'liabilityCustomer' => $liability] = $this->postedVoucher();

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0], ['cost' => 6000]),
            $this->lineRow($lines[1]),
        ]))->assertRedirect(route('offer-vouchers.show', $voucher));

        $voucher->refresh()->load('journalEntry.lines');
        $item = JewelryItem::findOrFail($lines[0]->jewelry_item_id);

        $this->assertSame('6000.00', $lines[0]->fresh()->cost);
        $this->assertSame('6000.00', $item->cost);
        $this->assertSame(9000.0, (float) $voucher->subtotal);
        $this->assertSame(9000.0, (float) $voucher->journalEntry->lines->sum('debit'));
        $this->assertSame(9000.0, (float) $voucher->journalEntry->lines->where('accounting_account_id', $liability->id)->sum('credit'));

        $movements = ItemMovement::where('jewelry_item_id', $lines[0]->jewelry_item_id)->orderBy('id')->get();
        $this->assertSame(['offer_in', 'offer_edit'], $movements->pluck('movement_type')->all());
        $this->assertStringContainsString('5,000.00', $movements[1]->note);
        $this->assertStringContainsString('6,000.00', $movements[1]->note);

        $log = ActivityLog::where('action', 'offer_voucher_correction')->latest('id')->firstOrFail();
        $this->assertSame(5000.0, (float) $log->properties['before']['lines'][0]['cost']);
        $this->assertSame(6000.0, (float) $log->properties['after']['lines'][0]['cost']);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'document_entry_rebuild',
            'subject_id' => $voucher->journal_entry_id,
        ]);
    }

    /**
     * الطرف يحدد حساب الالتزام (أمانات عملاء مقابل أمانات موردين) ووسم الطرف بسطر القيد،
     * وكشف الحساب مبني على ذلك الوسم — فإعادة البناء تنقل الرصيد وتُصفّي الطرف القديم.
     */
    public function test_changing_the_party_moves_the_liability_to_the_supplier_account_and_clears_the_old_party(): void
    {
        ['voucher' => $voucher, 'lines' => $lines, 'liabilityCustomer' => $customerAccount, 'liabilitySupplier' => $supplierAccount] = $this->postedVoucher();
        $supplier = $this->supplier(9100, 'مورد الأمانات');

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['party_type' => 'supplier', 'party_id' => $supplier->id]))
            ->assertRedirect(route('offer-vouchers.show', $voucher));

        $voucher->refresh()->load('journalEntry.lines');
        $entryLines = $voucher->journalEntry->lines;

        $this->assertSame('supplier', $voucher->party_type);
        $this->assertNull($voucher->customer_id);
        $this->assertSame($supplier->id, $voucher->supplier_id);
        $this->assertSame(8000.0, (float) $entryLines->where('accounting_account_id', $supplierAccount->id)->sum('credit'));
        $this->assertSame(0.0, (float) $entryLines->where('accounting_account_id', $customerAccount->id)->sum('credit'));
        // لا يبقى أي سطر موسوم بالعميل القديم — كشف حسابه يُصفّى تلقائيًا.
        $this->assertSame(0, $entryLines->where('party_type', 'customer')->count());
        $this->assertSame(1, $entryLines->where('party_type', 'supplier')->where('party_id', $supplier->id)->count());
    }

    public function test_editing_a_line_whose_item_was_sold_is_rejected_and_rolls_back_everything(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();
        JewelryItem::whereKey($lines[0]->jewelry_item_id)->update(['status' => 'sold']);

        $this->openEditPage($voucher)
            ->assertOk()
            ->assertSee('مقفلة')
            ->assertSee('القطعة لم تعد بالمخزون');

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0], ['cost' => 6000]),
            $this->lineRow($lines[1], ['cost' => 4000]),
        ], ['voucher_date' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('lines');

        $voucher->refresh();

        $this->assertSame(8000.0, (float) $voucher->subtotal);
        $this->assertSame(now()->toDateString(), $voucher->voucher_date->toDateString());
        $this->assertSame('5000.00', $lines[0]->fresh()->cost);
        $this->assertSame('3000.00', $lines[1]->fresh()->cost);
        $this->assertSame('3000.00', JewelryItem::findOrFail($lines[1]->jewelry_item_id)->cost);
    }

    /**
     * **نصيب الربح يُجمَّد بواقعة البيع**: قيد فاتورة البيع المُرحّلة يثبّت النصيب كسطر دائن على
     * حساب الأمانات ويخصم نفس المبلغ من الإيراد بالنسبة السائدة وقتها، فتعديل النسبة بعد البيع
     * يترك فرقًا دائمًا (دائن بالنسبة القديمة مقابل مدين سند الصرف بالنسبة الجديدة).
     */
    public function test_profit_share_is_locked_once_the_item_has_a_posted_sale(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();

        // قبل البيع: التصحيح مسموح (لا قيد ثبّت النسبة بعد).
        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0], ['profit_share_enabled' => 1, 'profit_share_percent' => 30]),
            $this->lineRow($lines[1]),
        ]))->assertRedirect(route('offer-vouchers.show', $voucher));

        $this->assertSame('30.00', $lines[0]->fresh()->profit_share_percent);

        $this->postedSaleFor($lines[0]->jewelry_item_id, 1000);

        // بعد البيع: مرفوض — ولا تُلمس النسبة المحفوظة.
        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0], ['profit_share_enabled' => 1, 'profit_share_percent' => 50]),
            $this->lineRow($lines[1]),
        ]))->assertSessionHasErrors('lines');

        $this->assertSame('30.00', $lines[0]->fresh()->profit_share_percent);

        // وإزالتها بعد البيع مرفوضة كذلك (قيد البيع يحمل سطر نصيب لا مقابل له بعدها).
        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0], ['profit_share_enabled' => 0, 'profit_share_percent' => null]),
            $this->lineRow($lines[1]),
        ]))->assertSessionHasErrors('lines');

        $this->assertSame('30.00', $lines[0]->fresh()->profit_share_percent);

        $this->openEditPage($voucher)->assertOk()->assertSee('النسبة مقفلة');
    }

    /** وحارس سند الصرف يبقى لتغطية قطعة غير مباعة صار لها سطر سند صرف. */
    public function test_profit_share_is_locked_by_a_payout_line_even_without_a_sale(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();
        $cash = CashAccount::create([
            'name' => 'صندوق سند الصرف', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true,
        ]);
        $payout = CustomerPayout::create([
            'payout_no' => 'CP-LOCK-1',
            'party_type' => 'customer',
            'customer_id' => $voucher->customer_id,
            'payout_date' => now()->toDateString(),
            'cash_account_id' => $cash->id,
            'total_amount' => 5000,
            'status' => 'draft',
        ]);
        $payout->lines()->create([
            'jewelry_item_id' => $lines[0]->jewelry_item_id,
            'amount' => 5000,
            'cost_amount' => 5000,
            'profit_share_percent' => 25,
            'profit_share_amount' => 0,
        ]);

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0], ['profit_share_enabled' => 1, 'profit_share_percent' => 40]),
            $this->lineRow($lines[1]),
        ]))->assertSessionHasErrors('lines');

        $this->assertNull($lines[0]->fresh()->profit_share_percent);
    }

    /** سند صرف **ملغى** لا يُحتسب أثرًا — بنفس معيار JewelryItem. */
    public function test_a_canceled_payout_does_not_lock_the_profit_share(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();
        $cash = CashAccount::create([
            'name' => 'صندوق ملغى', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true,
        ]);
        $payout = CustomerPayout::create([
            'payout_no' => 'CP-CANCELED-1',
            'party_type' => 'customer',
            'customer_id' => $voucher->customer_id,
            'payout_date' => now()->toDateString(),
            'cash_account_id' => $cash->id,
            'total_amount' => 5000,
            'status' => 'canceled',
        ]);
        $payout->lines()->create([
            'jewelry_item_id' => $lines[0]->jewelry_item_id,
            'amount' => 5000,
            'cost_amount' => 5000,
            'profit_share_percent' => 25,
            'profit_share_amount' => 0,
        ]);

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0], ['profit_share_enabled' => 1, 'profit_share_percent' => 35]),
            $this->lineRow($lines[1]),
        ]))->assertRedirect(route('offer-vouchers.show', $voucher));

        $this->assertSame('35.00', $lines[0]->fresh()->profit_share_percent);
    }

    /**
     * ترتيب التواريخ: تاريخ السند لا يتجاوز تاريخ مستند لاحق مُرحّل، وإلا سبقت حركة المرتجع
     * حركة الدخول وبقي حساب الحيازة دائنًا بلا مقابل بين التاريخين.
     */
    public function test_the_voucher_date_cannot_move_past_a_posted_offer_return(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();
        OfferVoucher::whereKey($voucher->id)->update(['voucher_date' => now()->subDays(20)->toDateString()]);
        $voucher->refresh();
        $return = $this->postedReturnFor($voucher, $lines[1]);
        OfferReturn::whereKey($return->id)->update(['return_date' => now()->subDays(10)->toDateString()]);

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['voucher_date' => now()->subDays(5)->toDateString()]))->assertSessionHasErrors('voucher_date');

        $this->assertSame(now()->subDays(20)->toDateString(), $voucher->fresh()->voucher_date->toDateString());

        // وتاريخ أقدم من المرتجع مقبول.
        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['voucher_date' => now()->subDays(15)->toDateString()]))->assertRedirect(route('offer-vouchers.show', $voucher));

        $this->assertSame(now()->subDays(15)->toDateString(), $voucher->fresh()->voucher_date->toDateString());
    }

    public function test_a_posted_offer_return_freezes_the_party_but_not_the_date(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();
        $return = $this->postedReturnFor($voucher, $lines[1]);
        $supplier = $this->supplier(9200, 'مورد بديل');

        $this->openEditPage($voucher)->assertOk()->assertSee($return->return_no);

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['party_type' => 'supplier', 'party_id' => $supplier->id]))->assertSessionHasErrors('voucher');

        $this->assertSame('customer', $voucher->fresh()->party_type);

        $newDate = now()->subDays(2)->toDateString();
        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['voucher_date' => $newDate]))->assertRedirect(route('offer-vouchers.show', $voucher));

        $this->assertSame($newDate, $voucher->fresh()->voucher_date->toDateString());
    }

    public function test_removing_a_line_deletes_its_item_and_adding_one_keeps_codes_unique(): void
    {
        ['voucher' => $voucher, 'lines' => $lines, 'category' => $category, 'warehouse' => $warehouse] = $this->postedVoucher(
            'OV-CODES-1',
            [5000, 3000, 1000],
        );

        $this->assertSame(
            [$this->code(1), $this->code(2), $this->code(3)],
            JewelryItem::orderBy('id')->pluck('item_code')->all(),
        );

        $removedItemId = $lines[0]->jewelry_item_id;

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[1]),
            $this->lineRow($lines[2]),
            $this->newLineRow($category->id, $warehouse->id, 'قطعة بعد الحذف', 2000),
        ]))->assertRedirect(route('offer-vouchers.show', $voucher));

        $this->assertDatabaseMissing('jewelry_items', ['id' => $removedItemId]);
        $this->assertSame(0, ItemMovement::where('jewelry_item_id', $removedItemId)->count());

        $codes = JewelryItem::orderBy('id')->pluck('item_code')->all();
        $this->assertSame([$this->code(2), $this->code(3), $this->code(4)], $codes);
        $this->assertSame(count($codes), count(array_unique($codes)));
        $this->assertSame(6000.0, (float) $voucher->fresh()->subtotal);
    }

    /** نفس عيب المفاتيح غير المتصلة الذي اكتشفه المراجع بفاتورة الشراء — راجع lessons-learned #41. */
    public function test_uploaded_image_follows_its_own_line_when_line_keys_are_not_contiguous(): void
    {
        Storage::fake('public');
        ['voucher' => $voucher, 'lines' => $lines, 'category' => $category, 'warehouse' => $warehouse] = $this->postedVoucher(
            'OV-KEYS-1',
            [5000, 3000, 1000],
        );

        $payload = $this->payload($voucher, [
            0 => $this->lineRow($lines[0]),
            2 => array_merge($this->lineRow($lines[2]), [
                'images' => [UploadedFile::fake()->image('third.jpg', 40, 40)],
            ]),
            3 => $this->newLineRow($category->id, $warehouse->id, 'قطعة مضافة', 2000),
        ]);

        $this->submit($voucher, $payload)->assertRedirect(route('offer-vouchers.show', $voucher));

        $voucher->refresh()->load('lines.images');
        $thirdLine = $voucher->lines->firstWhere('id', $lines[2]->id);
        $addedLine = $voucher->lines->firstWhere('name', 'قطعة مضافة');

        $this->assertNotNull($thirdLine);
        $this->assertNotNull($addedLine);
        $this->assertSame(1, $thirdLine->images->count(), 'الصورة لازم تُحفظ على نفس السطر الذي رُفعت عليه.');
        $this->assertSame(0, $addedLine->images->count());
        $this->assertSame(0, $voucher->lines->firstWhere('id', $lines[0]->id)->images->count());
        Storage::disk('public')->assertExists($thirdLine->images->first()->path);
        $this->assertSame(1, $thirdLine->jewelryItem->images()->count());
    }

    public function test_a_correction_reason_shorter_than_ten_characters_is_rejected(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0], ['cost' => 6000]),
            $this->lineRow($lines[1]),
        ], ['correction_reason' => 'قصير']))->assertSessionHasErrors('correction_reason');

        $this->assertSame(8000.0, (float) $voucher->fresh()->subtotal);
        $this->assertSame('5000.00', $lines[0]->fresh()->cost);
    }

    public function test_editing_inside_a_closed_accounting_period_is_rejected(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();
        $voucher->journalEntry->period->update(['status' => 'closed']);

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0], ['cost' => 6000]),
            $this->lineRow($lines[1]),
        ]))->assertSessionHasErrors('entry');

        $this->assertSame(8000.0, (float) $voucher->fresh()->subtotal);
        $this->assertSame('5000.00', $lines[0]->fresh()->cost);
    }

    public function test_a_line_id_from_another_voucher_is_rejected(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();
        ['lines' => $foreignLines] = $this->postedVoucher('OV-OTHER-1');

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0]),
            $this->lineRow($foreignLines[0], ['cost' => 9999]),
        ]))->assertSessionHasErrors('lines');

        $voucher->refresh();

        $this->assertSame(8000.0, (float) $voucher->subtotal);
        $this->assertSame(2, $voucher->lines()->count());
        $this->assertSame('5000.00', $foreignLines[0]->fresh()->cost);
    }

    public function test_changing_the_category_of_a_posted_line_is_rejected(): void
    {
        ['voucher' => $voucher, 'lines' => $lines] = $this->postedVoucher();
        $other = ProductCategory::create(['name' => 'أسورة', 'code_prefix' => 'OBR', 'is_active' => true]);

        $this->submit($voucher, $this->payload($voucher, [
            $this->lineRow($lines[0], ['category_id' => $other->id]),
            $this->lineRow($lines[1]),
        ]))->assertSessionHasErrors('lines');

        $this->assertSame($lines[0]->category_id, $lines[0]->fresh()->category_id);
        $this->assertSame($this->code(1), JewelryItem::findOrFail($lines[0]->jewelry_item_id)->item_code);
    }

    /**
     * سند عرض مُرحّل فعليًا (قيد + قطع + حركات) من عميل، على مستودع أمانات مربوط بحسابات
     * الحيازة والالتزام للعميل والمورد.
     *
     * @param  array<int, float>  $costs
     */
    private function postedVoucher(string $voucherNo = 'OV-EDIT-1', array $costs = [5000, 3000]): array
    {
        $suffix = str()->lower(str()->random(6));

        $holding = AccountingAccount::create([
            'code' => '1201'.$this->uniqueCodeSuffix(), 'name_ar' => 'سجل أمانات '.$suffix,
            'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        $liabilityCustomer = AccountingAccount::create([
            'code' => '2208'.$this->uniqueCodeSuffix(), 'name_ar' => 'سندات أمانات عملاء '.$suffix,
            'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
        ]);
        $liabilitySupplier = AccountingAccount::create([
            'code' => '2208'.$this->uniqueCodeSuffix(), 'name_ar' => 'سندات أمانات موردين '.$suffix,
            'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
        ]);

        $category = ProductCategory::firstOrCreate(
            ['code_prefix' => 'PT'],
            ['name' => 'ذهب الاختبار', 'is_active' => true],
        );
        $warehouse = Warehouse::create([
            'name' => 'مخزن أمانات '.$suffix, 'code' => 'O'.$suffix, 'type' => 'offer',
            'offer_holding_account_id' => $holding->id,
            'offer_liability_customer_account_id' => $liabilityCustomer->id,
            'offer_liability_supplier_account_id' => $liabilitySupplier->id,
        ]);
        $customer = Customer::create([
            'number' => random_int(8000, 8999), 'name' => 'مالك الأمانة '.$suffix, 'phone' => '05'.random_int(10000000, 99999999),
        ]);

        $voucher = OfferVoucher::create([
            'voucher_no' => $voucherNo,
            'party_type' => 'customer',
            'customer_id' => $customer->id,
            'voucher_date' => now()->toDateString(),
            'payment_timing' => 'deferred',
            'subtotal' => array_sum($costs),
            'status' => 'draft',
        ]);

        foreach ($costs as $index => $cost) {
            $voucher->lines()->create([
                'category_id' => $category->id,
                'warehouse_id' => $warehouse->id,
                'name' => 'قطعة أمانة '.($index + 1),
                'weight_g' => 10,
                'cost' => $cost,
                'additional_cost' => 0,
                'sell_price' => 0,
                'condition' => 'new',
            ]);
        }

        app(PurchaseDocumentPostingService::class)->postOfferVoucher($voucher->fresh());
        $voucher = $voucher->fresh(['lines', 'journalEntry.lines', 'journalEntry.period']);

        return [
            'voucher' => $voucher,
            'lines' => $voucher->lines->sortBy('id')->values()->all(),
            'category' => $category,
            'warehouse' => $warehouse,
            'customer' => $customer,
            'liabilityCustomer' => $liabilityCustomer,
            'liabilitySupplier' => $liabilitySupplier,
        ];
    }

    /**
     * المورد يُنشئ حسابه تلقائيًا تحت المجموعة 2201 عند الإنشاء (Supplier::created)، والمجموعة
     * غير مُسيَّدة باختبارات القاعدة النظيفة — فتُنشأ هنا قبله.
     */
    /**
     * فاتورة بيع مُرحّلة حقيقية للقطعة — قيدها هو ما يجمّد نصيب الربح، فلا يصح محاكاة البيع
     * بتحديث `status` مباشرة (السلوك الذي كان الاختبار السابق يثبّته بالخطأ).
     */
    private function postedSaleFor(int $itemId, float $price): void
    {
        $item = JewelryItem::findOrFail($itemId);
        $warehouse = $item->warehouse;

        $suffix = str()->lower(str()->random(5));
        $warehouse->update([
            'offer_cost_account_id' => $warehouse->offer_cost_account_id ?: AccountingAccount::create([
                'code' => '5101'.$this->uniqueCodeSuffix(), 'name_ar' => 'تكلفة أمانات '.$suffix,
                'account_type' => 'cost_of_sales', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
            ])->id,
            'offer_revenue_account_id' => $warehouse->offer_revenue_account_id ?: AccountingAccount::create([
                'code' => '4102'.$this->uniqueCodeSuffix(), 'name_ar' => 'إيراد أمانات '.$suffix,
                'account_type' => 'revenue', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
            ])->id,
        ]);

        // حساب ضريبة المخرجات الثابت الذي يحلّه ترحيل فاتورة البيع دائمًا.
        AccountingAccount::firstOrCreate(
            ['code' => '22090001'],
            [
                'name_ar' => 'ضريبة القيمة المضافة — مخرجات', 'account_type' => 'liability',
                'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
            ],
        );

        $cashLedger = AccountingAccount::create([
            'code' => '1203'.$this->uniqueCodeSuffix(), 'name_ar' => 'صندوق بيع '.$suffix,
            'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        $cash = CashAccount::create([
            'name' => 'صندوق بيع '.$suffix, 'type' => 'cash',
            'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true,
        ]);

        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-PS-'.$suffix,
            'walk_in_name' => 'مشتري نقدي',
            'invoice_date' => now()->toDateString(),
            'status' => 'draft',
            'tax_mode' => 'none',
            'subtotal' => $price,
            'total' => $price,
            'payment_method' => 'cash',
            'cash_account_id' => $cash->id,
        ]);
        $invoice->lines()->create([
            'jewelry_item_id' => $itemId,
            'unit_price' => $price,
            'line_total' => $price,
            'line_tax' => 0,
        ]);

        app(SalesDocumentPostingService::class)->postSalesInvoice($invoice->fresh());
    }

    private function supplier(int $number, string $name): Supplier
    {
        AccountingAccount::firstOrCreate(
            ['code' => '2201'],
            [
                'name_ar' => 'الموردون', 'account_type' => 'liability', 'normal_balance' => 'credit',
                'is_group' => true, 'is_active' => true,
            ],
        );

        return Supplier::create(['number' => $number, 'name' => $name, 'phone' => '05'.random_int(10000000, 99999999)]);
    }

    private function postedReturnFor(OfferVoucher $voucher, OfferVoucherLine $line): OfferReturn
    {
        $return = OfferReturn::create([
            'return_no' => 'OR-'.$voucher->id.'-1',
            'offer_voucher_id' => $voucher->id,
            'return_date' => now()->toDateString(),
            'status' => 'draft',
        ]);
        $return->lines()->create([
            'offer_voucher_line_id' => $line->id,
            'jewelry_item_id' => $line->jewelry_item_id,
        ]);

        return app(PurchaseDocumentPostingService::class)->postOfferReturn($return);
    }

    private function openEditPage(OfferVoucher $voucher)
    {
        return $this->actingAsEmployee()->get(route('offer-vouchers.edit', $voucher));
    }

    private function submit(OfferVoucher $voucher, array $payload)
    {
        return $this->actingAsEmployee()
            ->from(route('offer-vouchers.edit', $voucher))
            ->put(route('offer-vouchers.update', $voucher), $payload);
    }

    /**
     * يتجاوز وسائط الدخول/الشركة/الصلاحيات فقط — ربط الموديلات (SubstituteBindings) يبقى
     * فعّالًا، وإلا وصل الكنترولر موديل فاضٍ. الحساب المركزي لا الموظف لأن view composer
     * للقالب العام يقرأ Auth::user()->workspaces().
     */
    private function actingAsEmployee(): static
    {
        $account = Account::create([
            'name' => 'مدير تصحيح السندات',
            'email' => 'posted-offer-'.str()->uuid().'@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        return $this->withoutMiddleware([
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\ResolveWorkspace::class,
            \App\Http\Middleware\EnsureSubscriptionActive::class,
            \App\Http\Middleware\CheckPagePermission::class,
        ])->actingAs($account);
    }

    private function payload(OfferVoucher $voucher, array $lines, array $overrides = []): array
    {
        return array_merge([
            'party_type' => $voucher->party_type,
            'party_id' => $voucher->party_type === 'customer' ? $voucher->customer_id : $voucher->supplier_id,
            'voucher_date' => $voucher->voucher_date->toDateString(),
            'notes' => null,
            'correction_reason' => 'تصحيح موثّق لبيانات سند العرض المُرحّل',
            'lines' => $lines,
        ], $overrides);
    }

    private function lineRow(OfferVoucherLine $line, array $overrides = []): array
    {
        return array_merge([
            'id' => $line->id,
            'category_id' => $line->category_id,
            'name' => $line->name,
            'warehouse_id' => $line->warehouse_id,
            'weight_g' => (float) $line->weight_g,
            'cost' => (float) $line->cost,
            'additional_cost' => (float) $line->additional_cost,
            'sell_price' => (float) $line->sell_price,
            'card_price' => $line->card_price,
            'profit_share_enabled' => $line->profit_share_percent === null ? 0 : 1,
            'profit_share_percent' => $line->profit_share_percent,
            'condition' => $line->condition,
        ], $overrides);
    }

    /** كود القطعة بصيغة هذا النظام: {رمز المستودع}{بادئة التصنيف}{6 خانات} */
    private function code(int $sequence): string
    {
        return Warehouse::firstOrFail()->code.'PT'.sprintf('%06d', $sequence);
    }

    private int $codeSuffixCounter = 1000;

    private function uniqueCodeSuffix(): int
    {
        return $this->codeSuffixCounter++;
    }

    private function newLineRow(int $categoryId, int $warehouseId, string $name, float $cost): array
    {
        return [
            'category_id' => $categoryId,
            'name' => $name,
            'warehouse_id' => $warehouseId,
            'weight_g' => 5,
            'cost' => $cost,
            'additional_cost' => 0,
            'sell_price' => 0,
            'profit_share_enabled' => 0,
            'condition' => 'new',
        ];
    }
}
