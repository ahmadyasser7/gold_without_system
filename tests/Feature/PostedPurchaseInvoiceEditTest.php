<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\ActivityLog;
use App\Models\CashAccount;
use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\PurchaseReturn;
use App\Models\ReceiptVoucher;
use App\Models\Warehouse;
use App\Services\AccountingPostingService;
use App\Services\CashDocumentPostingService;
use App\Services\PurchaseDocumentPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * تصحيح فاتورة شراء مُرحّلة: الفاتورة تبقى مُرحّلة بنفس رقمها، ويُعاد بناء قيدها وأثرها على
 * المخزون في مكانهما. الاختبارات تمر بالراوت الفعلي (PUT purchase-invoices.update) حتى تغطي
 * التحقق بالكنترولر والخدمة معًا.
 */
class PostedPurchaseInvoiceEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_only_the_date_rebuilds_the_same_entry_in_place(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        $entryId = $invoice->journal_entry_id;
        $entryNo = $invoice->journalEntry->entry_no;
        $newDate = now()->subDays(3)->toDateString();

        $this->openEditPage($invoice)
            ->assertOk()
            ->assertSee('هذه الفاتورة مُرحّلة')
            ->assertSee('correction_reason', false)
            ->assertSee('lines[0][id]', false);

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['invoice_date' => $newDate]))->assertRedirect(route('purchase-invoices.show', $invoice));

        $invoice->refresh()->load('journalEntry.lines');

        $this->assertSame('posted', $invoice->status);
        $this->assertSame($newDate, $invoice->invoice_date->toDateString());
        $this->assertSame($entryId, $invoice->journal_entry_id);
        $this->assertSame($entryNo, $invoice->journalEntry->entry_no);
        $this->assertSame($newDate, $invoice->journalEntry->entry_date->toDateString());
        $this->assertSame(8000.0, (float) $invoice->total);
        $this->assertSame(8000.0, (float) $invoice->journalEntry->lines->sum('debit'));
        $this->assertSame(8000.0, (float) $invoice->journalEntry->lines->sum('credit'));

        // لا حركة دخول ثانية ولا حركة تصحيح — التكلفة والمستودع لم يتغيرا.
        $this->assertSame(1, ItemMovement::where('jewelry_item_id', $lines[0]->jewelry_item_id)->count());
        $this->assertSame(
            $newDate,
            ItemMovement::where('jewelry_item_id', $lines[0]->jewelry_item_id)->firstOrFail()->moved_at->toDateString(),
        );
    }

    public function test_line_cost_is_corrected_on_an_untouched_item_with_one_edit_movement(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        $itemId = $lines[0]->jewelry_item_id;

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0], ['cost' => 6000]),
            $this->lineRow($lines[1]),
        ]))->assertRedirect(route('purchase-invoices.show', $invoice));

        $invoice->refresh()->load('journalEntry.lines');
        $item = JewelryItem::findOrFail($itemId);

        $this->assertSame('6000.00', $lines[0]->fresh()->cost);
        $this->assertSame('6000.00', $item->cost);
        $this->assertSame(9000.0, (float) $invoice->subtotal);
        $this->assertSame(9000.0, (float) $invoice->total);
        $this->assertSame(9000.0, (float) $invoice->journalEntry->lines->sum('debit'));
        $this->assertSame(9000.0, (float) $invoice->journalEntry->lines->sum('credit'));

        $movements = ItemMovement::where('jewelry_item_id', $itemId)->orderBy('id')->get();
        $this->assertSame(['purchase_in', 'purchase_edit'], $movements->pluck('movement_type')->all());
        $this->assertSame(6000.0, (float) $movements[0]->amount);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'purchase_invoice_correction',
            'subject_type' => PurchaseInvoice::class,
            'subject_id' => $invoice->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'document_entry_rebuild',
            'subject_id' => $invoice->journal_entry_id,
        ]);

        $log = ActivityLog::where('action', 'purchase_invoice_correction')->latest('id')->firstOrFail();
        $this->assertSame(5000.0, (float) $log->properties['before']['lines'][0]['cost']);
        $this->assertSame(6000.0, (float) $log->properties['after']['lines'][0]['cost']);

        $this->actingAsEmployee()
            ->get(route('purchase-invoices.show', $invoice))
            ->assertOk()
            ->assertSee('تعديل الفاتورة المرحّلة')
            ->assertSee('إنشاء مرتجع');
    }

    public function test_editing_a_line_whose_item_was_sold_is_rejected_and_rolls_back_everything(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        JewelryItem::whereKey($lines[0]->jewelry_item_id)->update(['status' => 'sold']);

        $this->openEditPage($invoice)
            ->assertOk()
            ->assertSee('مقفلة ماليًا')
            ->assertSee('القطعة لم تعد بالمخزون');

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0], ['cost' => 6000]),
            $this->lineRow($lines[1], ['cost' => 4000]),
        ], ['invoice_date' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('lines');

        $invoice->refresh();

        $this->assertSame(8000.0, (float) $invoice->total);
        $this->assertSame(now()->toDateString(), $invoice->invoice_date->toDateString());
        $this->assertSame('5000.00', $lines[0]->fresh()->cost);
        // السطر السليم بنفس الطلب ما تعدّل كذلك — المعاملة تراجعت كاملة.
        $this->assertSame('3000.00', $lines[1]->fresh()->cost);
        $this->assertSame('3000.00', JewelryItem::findOrFail($lines[1]->jewelry_item_id)->cost);
    }

    public function test_removing_a_line_deletes_its_item_and_dependents(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        $removedLineId = $lines[1]->id;
        $removedItemId = $lines[1]->jewelry_item_id;

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0]),
        ]))->assertRedirect(route('purchase-invoices.show', $invoice));

        $invoice->refresh()->load('journalEntry.lines');

        $this->assertDatabaseMissing('purchase_invoice_lines', ['id' => $removedLineId]);
        $this->assertDatabaseMissing('jewelry_items', ['id' => $removedItemId]);
        $this->assertSame(0, ItemMovement::where('jewelry_item_id', $removedItemId)->count());
        $this->assertSame(1, $invoice->lines()->count());
        $this->assertSame(5000.0, (float) $invoice->total);
        $this->assertSame(5000.0, (float) $invoice->journalEntry->lines->sum('debit'));
    }

    public function test_a_new_line_is_added_with_its_own_item_and_entry_movement(): void
    {
        ['invoice' => $invoice, 'lines' => $lines, 'category' => $category, 'warehouse' => $warehouse] = $this->postedInvoice();

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
            $this->newLineRow($category->id, $warehouse->id, 'قطعة مضافة', 2000),
        ]))->assertRedirect(route('purchase-invoices.show', $invoice));

        $invoice->refresh()->load(['lines.jewelryItem', 'journalEntry.lines']);
        $addedLine = $invoice->lines->firstWhere('name', 'قطعة مضافة');

        $this->assertNotNull($addedLine);
        $this->assertNotNull($addedLine->jewelryItem);
        $this->assertSame('in_stock', $addedLine->jewelryItem->status);
        $this->assertSame('2000.00', $addedLine->jewelryItem->cost);
        $this->assertSame(10000.0, (float) $invoice->total);
        $this->assertSame(10000.0, (float) $invoice->journalEntry->lines->sum('credit'));
        $this->assertDatabaseHas('item_movements', [
            'jewelry_item_id' => $addedLine->jewelry_item_id,
            'movement_type' => 'purchase_in',
            'ref_type' => 'purchase_invoice',
            'ref_id' => $invoice->id,
        ]);
    }

    public function test_a_correction_reason_shorter_than_ten_characters_is_rejected(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0], ['cost' => 6000]),
            $this->lineRow($lines[1]),
        ], ['correction_reason' => 'قصير']))->assertSessionHasErrors('correction_reason');

        $this->assertSame(8000.0, (float) $invoice->fresh()->total);
        $this->assertSame('5000.00', $lines[0]->fresh()->cost);
    }

    public function test_editing_inside_a_closed_accounting_period_is_rejected(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        $invoice->journalEntry->period->update(['status' => 'closed']);

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0], ['cost' => 6000]),
            $this->lineRow($lines[1]),
        ]))->assertSessionHasErrors('entry');

        $this->assertSame(8000.0, (float) $invoice->fresh()->total);
        $this->assertSame('5000.00', $lines[0]->fresh()->cost);
    }

    public function test_a_line_id_from_another_invoice_is_rejected(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        ['lines' => $foreignLines] = $this->postedInvoice('PI-OTHER-1');

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0]),
            $this->lineRow($foreignLines[0], ['cost' => 9999]),
        ]))->assertSessionHasErrors('lines');

        $invoice->refresh();

        $this->assertSame(8000.0, (float) $invoice->total);
        $this->assertSame(2, $invoice->lines()->count());
        $this->assertSame('5000.00', $foreignLines[0]->fresh()->cost);
    }

    public function test_item_code_does_not_collide_after_deleting_a_line_and_adding_a_new_one(): void
    {
        ['invoice' => $invoice, 'lines' => $lines, 'category' => $category, 'warehouse' => $warehouse] = $this->postedInvoice(
            'PI-CODES-1',
            [5000, 3000, 1000],
        );

        $this->assertSame(
            [$this->code(1), $this->code(2), $this->code(3)],
            JewelryItem::orderBy('id')->pluck('item_code')->all(),
        );

        // حذف أول سطر + إضافة قطعة جديدة بنفس الطلب: التسلسل المبني على count()+1 كان يعيد
        // إصدار PT000003 المستعمل ويصطدم بقيد التفرد.
        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[1]),
            $this->lineRow($lines[2]),
            $this->newLineRow($category->id, $warehouse->id, 'قطعة بعد الحذف', 2000),
        ]))->assertRedirect(route('purchase-invoices.show', $invoice));

        $codes = JewelryItem::orderBy('id')->pluck('item_code')->all();

        $this->assertSame([$this->code(2), $this->code(3), $this->code(4)], $codes);
        $this->assertSame(count($codes), count(array_unique($codes)));
    }

    /**
     * مفاتيح الأسطر تبقى كما أرسلها النموذج: حذف بطاقة من المُكرِّر يخلّي المفاتيح غير متصلة
     * (0 و2) لأن renumber() يحدّث الرقم المرئي فقط. إعادة ترقيمها بالخدمة كانت تفصل فهرس
     * ملفات الصور عن فهرس السطر، فتلتصق الصورة بسطر آخر أو تختفي.
     */
    public function test_uploaded_image_follows_its_own_line_when_line_keys_are_not_contiguous(): void
    {
        Storage::fake('public');
        ['invoice' => $invoice, 'lines' => $lines, 'category' => $category, 'warehouse' => $warehouse] = $this->postedInvoice(
            'PI-KEYS-1',
            [5000, 3000, 1000],
        );

        // البطاقة الوسطى (المفتاح 1) حُذفت، وبطاقة جديدة أُضيفت بالمفتاح 3، والصورة رُفعت على
        // السطر الثالث القديم الذي ما زال يحمل المفتاح 2.
        $payload = $this->payload($invoice, [
            0 => $this->lineRow($lines[0]),
            2 => array_merge($this->lineRow($lines[2]), [
                'images' => [UploadedFile::fake()->image('third-line.jpg', 40, 40)],
            ]),
            3 => $this->newLineRow($category->id, $warehouse->id, 'قطعة مضافة بعد الحذف', 2000),
        ]);

        $this->submit($invoice, $payload)->assertRedirect(route('purchase-invoices.show', $invoice));

        $invoice->refresh()->load('lines.images');
        $thirdLine = $invoice->lines->firstWhere('id', $lines[2]->id);
        $addedLine = $invoice->lines->firstWhere('name', 'قطعة مضافة بعد الحذف');

        $this->assertNotNull($thirdLine);
        $this->assertNotNull($addedLine);
        $this->assertSame(1, $thirdLine->images->count(), 'الصورة لازم تُحفظ على نفس السطر الذي رُفعت عليه.');
        $this->assertSame(0, $addedLine->images->count(), 'الصورة ما تنتقل للسطر الجديد.');
        $this->assertSame(0, $invoice->lines->firstWhere('id', $lines[0]->id)->images->count());
        Storage::disk('public')->assertExists($thirdLine->images->first()->path);

        // ونسخة القطعة من صور السطر تتبعه كذلك.
        $this->assertSame(1, $thirdLine->jewelryItem->images()->count());
    }

    public function test_a_posted_purchase_return_freezes_the_invoice_header_but_not_its_date(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        $return = $this->postedReturnFor($invoice, $lines[1]);

        $this->openEditPage($invoice)
            ->assertOk()
            ->assertSee($return->return_no)
            ->assertSee('مقفل بمرتجع مُرحّل');

        // تغيير الطرف مرفوض: قيد المرتجع مبني على طرف الفاتورة وصندوقها ووضع ضريبتها.
        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['walk_in_name' => 'طرف مختلف تمامًا']))->assertSessionHasErrors('invoice');

        $this->assertSame('أحمد النقدي', $invoice->fresh()->walk_in_name);

        // وتغيير وضع الضريبة مرفوض كذلك (المرتجع احتسب ضريبة كل سطر بوضع فاتورته).
        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['tax_mode' => 'vat_15']))->assertSessionHasErrors('invoice');

        $this->assertSame('no_tax', $invoice->fresh()->tax_mode);
        $this->assertSame('immediate', $invoice->fresh()->payment_timing);

        // بينما التاريخ يبقى قابلًا للتصحيح.
        $newDate = now()->subDays(2)->toDateString();
        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['invoice_date' => $newDate]))->assertRedirect(route('purchase-invoices.show', $invoice));

        $this->assertSame($newDate, $invoice->fresh()->invoice_date->toDateString());
    }

    public function test_changing_the_category_of_a_posted_line_is_rejected(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        $otherCategory = ProductCategory::create(['name' => 'أسورة', 'code_prefix' => 'BR', 'is_active' => true]);

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0], ['category_id' => $otherCategory->id]),
            $this->lineRow($lines[1]),
        ]))->assertSessionHasErrors('lines');

        $this->assertSame($lines[0]->category_id, $lines[0]->fresh()->category_id);
        $this->assertSame($this->code(1), JewelryItem::findOrFail($lines[0]->jewelry_item_id)->item_code);
    }

    public function test_a_locked_item_keeps_its_weight_and_karat_and_the_edit_movement_records_before_and_after(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        JewelryItem::whereKey($lines[0]->jewelry_item_id)->update(['status' => 'sold']);

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0], ['weight_g' => 99, 'karat' => '18']),
            $this->lineRow($lines[1]),
        ]))->assertSessionHasErrors('lines');

        $this->assertSame('10.000', $lines[0]->fresh()->weight_g);
        $this->assertSame('10.000', JewelryItem::findOrFail($lines[0]->jewelry_item_id)->weight_g);

        // وحركة التصحيح على قطعة سليمة تحمل «قبل ← بعد» لا صفًّا مكررًا بنفس القيمة.
        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1], ['cost' => 4500]),
        ]))->assertRedirect(route('purchase-invoices.show', $invoice));

        $editMovement = ItemMovement::where('jewelry_item_id', $lines[1]->jewelry_item_id)
            ->where('movement_type', 'purchase_edit')
            ->firstOrFail();

        $this->assertStringContainsString('3,000.00', $editMovement->note);
        $this->assertStringContainsString('4,500.00', $editMovement->note);
    }

    /**
     * ترتيب التواريخ: تاريخ الفاتورة لا يتجاوز تاريخ مرتجعها المُرحّل، وإلا سبقت حركة الخروج
     * حركة الدخول وبقي حساب المخزون دائنًا بلا مقابل بين التاريخين.
     */
    public function test_the_invoice_date_cannot_move_past_a_posted_purchase_return(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        PurchaseInvoice::whereKey($invoice->id)->update(['invoice_date' => now()->subDays(20)->toDateString()]);
        $invoice->refresh();
        $return = $this->postedReturnFor($invoice, $lines[1]);
        PurchaseReturn::whereKey($return->id)->update(['return_date' => now()->subDays(10)->toDateString()]);

        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['invoice_date' => now()->subDays(5)->toDateString()]))->assertSessionHasErrors('invoice_date');

        $this->assertSame(now()->subDays(20)->toDateString(), $invoice->fresh()->invoice_date->toDateString());

        // وتاريخ أقدم من المرتجع مقبول.
        $this->submit($invoice, $this->payload($invoice, [
            $this->lineRow($lines[0]),
            $this->lineRow($lines[1]),
        ], ['invoice_date' => now()->subDays(15)->toDateString()]))->assertRedirect(route('purchase-invoices.show', $invoice));

        $this->assertSame(now()->subDays(15)->toDateString(), $invoice->fresh()->invoice_date->toDateString());
    }

    public function test_document_entries_are_still_rejected_by_the_manual_journal_edit_path(): void
    {
        ['invoice' => $invoice] = $this->postedInvoice();
        $entry = $invoice->journalEntry;
        $lines = $entry->lines->map(fn ($line) => [
            'line_id' => $line->id,
            'accounting_account_id' => $line->accounting_account_id,
            'debit' => (float) $line->debit,
            'credit' => (float) $line->credit,
        ])->all();

        try {
            app(AccountingPostingService::class)->updateEntry($entry, [
                'entry_date' => $entry->entry_date->toDateString(),
                'description' => 'محاولة تعديل من شاشة القيود',
                'correction_reason' => 'محاولة تعديل قيد مستند من شاشة القيود',
            ], $lines);
            $this->fail('A document entry must not be editable from the journal entries screen.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('entry', $e->errors());
        }
    }

    /**
     * فاتورة شراء نقدية مُرحّلة فعليًا (قيد + قطع + حركات مخزون) على صندوق ممول.
     *
     * @param  array<int, float>  $costs
     * @return array{invoice: PurchaseInvoice, lines: array<int, PurchaseInvoiceLine>, category: ProductCategory, warehouse: Warehouse, cash: CashAccount}
     */
    // ───────────── مفاتيح «مميزات» (الإعدادات): الافتراضي = السلوك القائم، وإيقاف المفتاح يمنع من الخادم ─────────────

    public function test_features_default_to_the_existing_behaviour(): void
    {
        ['invoice' => $invoice] = $this->postedInvoice();

        $this->assertSame([
            'purchase_posted_edit' => true, 'purchase_draft_edit' => true, 'offer_posted_edit' => true, 'offer_draft_edit' => true,
            'show_additional_cost' => true, 'item_cost_editable' => true, 'name_equals_code' => false, 'hide_existing_lines_on_edit' => false,
            'allow_negative_cash' => false,
            'skip_draft_sales_invoice' => false, 'skip_draft_sales_return' => false, 'skip_draft_price_quote' => false, 'skip_draft_quotation_return' => false,
            'skip_draft_purchase_invoice' => false, 'skip_draft_purchase_return' => false, 'skip_draft_offer_voucher' => false, 'skip_draft_offer_return' => false,
            'hide_manufacturing_fee' => false,
        ], \App\Support\DocumentEditFeatures::all());
        $this->openEditPage($invoice)->assertOk();
    }

    public function test_turning_off_posted_edit_blocks_the_page_the_save_and_the_button(): void
    {
        ['invoice' => $invoice, 'lines' => $lines] = $this->postedInvoice();
        \App\Support\DocumentEditFeatures::save(['purchase_posted_edit' => false]);

        $this->openEditPage($invoice)->assertRedirect(route('purchase-invoices.show', $invoice))->assertSessionHas('error');
        $this->submit($invoice, $this->payload($invoice, [$this->lineRow($lines[0], ['cost' => 6000]), $this->lineRow($lines[1])]))
            ->assertStatus(422);
        $this->assertSame('5000.00', $lines[0]->fresh()->cost);

        $this->actingAsEmployee()->get(route('purchase-invoices.show', $invoice))->assertOk()->assertDontSee('تعديل الفاتورة المرحّلة');

        // الإعادة تفتحه مجددًا، والمسودة لا تتأثر بمفتاح المُرحَّل.
        \App\Support\DocumentEditFeatures::save(['purchase_posted_edit' => true]);
        $this->openEditPage($invoice)->assertOk();
    }

    public function test_name_equals_code_names_new_items_by_their_code_and_hides_the_field(): void
    {
        \App\Support\DocumentEditFeatures::save(['name_equals_code' => true]);
        ['lines' => $lines] = $this->postedInvoice();

        $item = JewelryItem::findOrFail($lines[0]->jewelry_item_id);
        $this->assertSame($item->item_code, $item->name);

        $html = $this->actingAsEmployee()->get(route('items.edit', $item))->assertOk()->getContent();
        $this->assertStringNotContainsString('placeholder="مثال: خاتم سوليتير"', $html);

        // الحفظ من الشاشة لا يغيّر الاسم المعتمد.
        $this->actingAsEmployee()->put(route('items.update', $item), $this->itemPayload($item, ['name' => 'اسم آخر']))->assertSessionHasNoErrors();
        $this->assertSame($item->item_code, $item->fresh()->name);
    }

    public function test_item_cost_lock_and_hidden_additional_cost(): void
    {
        ['lines' => $lines] = $this->postedInvoice();
        $item = JewelryItem::findOrFail($lines[0]->jewelry_item_id);
        $item->update(['additional_cost' => 75]);

        // الافتراضي: التكلفة قابلة للتعديل بلا قيد محاسبي.
        $entriesBefore = \App\Models\AccountingJournalEntry::count();
        $this->actingAsEmployee()->put(route('items.update', $item), $this->itemPayload($item, ['cost' => 5500]))->assertSessionHasNoErrors();
        $this->assertSame('5500.00', $item->fresh()->cost);
        $this->assertSame($entriesBefore, \App\Models\AccountingJournalEntry::count());

        // إيقاف المفتاحين: التكلفة تُقفل، والتكلفة الإضافية تُخفى (وقيمتها المحفوظة تبقى).
        \App\Support\DocumentEditFeatures::save(['item_cost_editable' => false, 'show_additional_cost' => false]);
        $html = $this->actingAsEmployee()->get(route('items.edit', $item))->assertOk()->getContent();
        $this->assertStringContainsString('تعديل التكلفة من هذه الشاشة معطّل', $html);
        $this->assertStringNotContainsString('التكلفة الإضافية</label>', $html);
        $this->actingAsEmployee()->get(route('items.show', $item))->assertOk()->assertDontSee('تكلفة إضافية');

        $this->actingAsEmployee()->put(route('items.update', $item), $this->itemPayload($item, ['cost' => 9999, 'additional_cost' => 75]))->assertSessionHasNoErrors();
        $this->assertSame('5500.00', $item->fresh()->cost);
        $this->assertSame('75.00', $item->fresh()->additional_cost);
    }

    public function test_hidden_additional_cost_and_pinned_variants_on_the_document_form(): void
    {
        ['invoice' => $invoice] = $this->postedInvoice();
        $definition = \App\Models\ProductVariantDefinition::create(['name' => 'ألماس 1 (قيراط)', 'is_active' => true, 'sort_order' => 1]);

        $html = $this->openEditPage($invoice)->assertOk()->getContent();
        $this->assertStringContainsString('line-additional-cost', $html);

        \App\Support\DocumentEditFeatures::save(['show_additional_cost' => false, 'pinned_variant_ids' => [$definition->id]]);

        $html = $this->openEditPage($invoice)->assertOk()->getContent();
        $this->assertStringNotContainsString('إجمالي التكلفة الإضافية', $html);
        $this->assertStringContainsString('type="hidden" name="lines[0][additional_cost]"', $html);
        // المتغير المثبّت يظهر صفًّا جاهزًا في قالب البند الجديد.
        $this->assertStringContainsString('name="lines[__li__][variants][0][variant_definition_id]"', $html);
    }

    public function test_hide_existing_lines_shows_only_a_new_line_slot_on_edit(): void
    {
        ['invoice' => $invoice] = $this->postedInvoice();
        \App\Support\DocumentEditFeatures::save(['hide_existing_lines_on_edit' => true]);

        $html = $this->openEditPage($invoice)->assertOk()->getContent();
        $this->assertStringContainsString('id="existing-lines-wrap" style="display:none"', $html);
        $this->assertStringContainsString('data-new-line-slot', $html);
        $this->assertStringContainsString('name="lines[0][id]"', $html);   // القطع السابقة تُرسل كما هي
        $this->assertStringContainsString('name="lines[2][category_id]"', $html); // وللجديدة فهرس بعدها
    }

    private function itemPayload(JewelryItem $item, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $item->category_id, 'warehouse_id' => $item->warehouse_id, 'condition' => $item->condition,
            'name' => $item->name, 'cost' => $item->cost, 'additional_cost' => $item->additional_cost ?? 0, 'sell_price' => 0,
        ], $overrides);
    }

    private function postedInvoice(string $invoiceNo = 'PI-EDIT-1', array $costs = [5000, 3000]): array
    {
        $suffix = str()->lower(str()->random(6));

        $cashLedger = AccountingAccount::create([
            'code' => '1201'.$this->uniqueCodeSuffix(), 'name_ar' => 'صندوق '.$suffix,
            'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        $funding = AccountingAccount::create([
            'code' => '4101'.$this->uniqueCodeSuffix(), 'name_ar' => 'تمويل '.$suffix,
            'account_type' => 'revenue', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
        ]);
        $inventory = AccountingAccount::create([
            'code' => '1301'.$this->uniqueCodeSuffix(), 'name_ar' => 'مخزون '.$suffix,
            'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        // حساب ضريبة المدخلات الثابت — postPurchaseReturn() يحلّه دائمًا حتى لفاتورة بلا ضريبة.
        AccountingAccount::firstOrCreate(
            ['code' => '12110001'],
            [
                'name_ar' => 'ضريبة القيمة المضافة — مدخلات', 'account_type' => 'asset',
                'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
            ],
        );

        $cash = CashAccount::create([
            'name' => 'صندوق الاختبار '.$suffix, 'type' => 'cash',
            'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true,
        ]);
        app(CashDocumentPostingService::class)->postReceipt(ReceiptVoucher::create([
            'voucher_no' => 'RV-FUND-'.$suffix,
            'cash_account_id' => $cash->id,
            'counter_account_id' => $funding->id,
            // تمويل بتاريخ قديم: رصيد الصندوق يُحسب «كما بتاريخ الفاتورة»، فلو مُوِّل اليوم
            // صار أي تصحيح يرجّع الفاتورة لتاريخ أقدم يرى صندوقًا فاضيًا.
            'voucher_date' => now()->subDays(60)->toDateString(),
            'payer_type' => 'other',
            'payer_name' => 'تمويل الاختبار',
            'amount' => 200000,
            'method' => 'cash',
            'status' => 'draft',
        ]));

        $category = ProductCategory::firstOrCreate(
            ['code_prefix' => 'PT'],
            ['name' => 'ذهب الاختبار', 'is_active' => true],
        );
        $warehouse = Warehouse::create([
            'name' => 'مخزن '.$suffix, 'code' => 'W'.$suffix, 'type' => 'inventory',
            'inventory_account_id' => $inventory->id,
        ]);

        $total = array_sum($costs);
        $invoice = PurchaseInvoice::create([
            'invoice_no' => $invoiceNo,
            'party_type' => 'customer',
            'walk_in_name' => 'أحمد النقدي',
            'walk_in_phone' => '0501234567',
            'invoice_date' => now()->toDateString(),
            'payment_timing' => 'immediate',
            'cash_account_id' => $cash->id,
            'tax_mode' => 'no_tax',
            'subtotal' => $total,
            'tax_amount' => 0,
            'total' => $total,
            'status' => 'draft',
        ]);

        foreach ($costs as $index => $cost) {
            $invoice->lines()->create([
                'category_id' => $category->id,
                'warehouse_id' => $warehouse->id,
                'name' => 'قطعة اختبار '.($index + 1),
                'weight_g' => 10,
                'cost' => $cost,
                'additional_cost' => 0,
                'sell_price' => 0,
                'condition' => 'new',
            ]);
        }

        app(PurchaseDocumentPostingService::class)->postPurchaseInvoice($invoice->fresh());

        $invoice = $invoice->fresh(['lines', 'journalEntry.lines', 'journalEntry.period']);

        return [
            'invoice' => $invoice,
            'lines' => $invoice->lines->sortBy('id')->values()->all(),
            'category' => $category,
            'warehouse' => $warehouse,
            'cash' => $cash,
        ];
    }

    /**
     * يتجاوز وسائط الدخول/الشركة/الصلاحيات فقط — ربط الموديلات (SubstituteBindings) يبقى
     * فعّالًا، وإلا وصل الكنترولر موديل فاضٍ فردّ 422 «لا يمكن التعديل على فاتورة مُرحّلة».
     */
    private function postedReturnFor(PurchaseInvoice $invoice, PurchaseInvoiceLine $line): PurchaseReturn
    {
        $return = PurchaseReturn::create([
            'return_no' => 'PR-'.$invoice->id.'-1',
            'purchase_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'status' => 'draft',
        ]);
        $return->lines()->create([
            'purchase_invoice_line_id' => $line->id,
            'jewelry_item_id' => $line->jewelry_item_id,
        ]);

        return app(PurchaseDocumentPostingService::class)->postPurchaseReturn($return);
    }

    private function openEditPage(PurchaseInvoice $invoice)
    {
        return $this->actingAsEmployee()->get(route('purchase-invoices.edit', $invoice));
    }

    private function submit(PurchaseInvoice $invoice, array $payload)
    {
        return $this->actingAsEmployee()
            ->from(route('purchase-invoices.edit', $invoice))
            ->put(route('purchase-invoices.update', $invoice), $payload);
    }

    private function actingAsEmployee(): static
    {
        // الحساب المركزي (Account) لا الموظف: view composer للقالب العام يقرأ
        // Auth::user()->workspaces()، وهي موجودة على Account فقط.
        $account = Account::create([
            'name' => 'مدير تصحيح الفواتير',
            'email' => 'posted-purchase-'.str()->uuid().'@example.test',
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

    private function payload(PurchaseInvoice $invoice, array $lines, array $overrides = []): array
    {
        return array_merge([
            'party_type' => 'cash_customer',
            'party_id' => null,
            'walk_in_name' => 'أحمد النقدي',
            'walk_in_phone' => '0501234567',
            'invoice_date' => $invoice->invoice_date->toDateString(),
            'payment_timing' => 'immediate',
            'cash_account_id' => $invoice->cash_account_id,
            'tax_mode' => 'no_tax',
            'notes' => null,
            'correction_reason' => 'تصحيح موثّق لبيانات فاتورة الشراء المُرحّلة',
            'lines' => $lines,
        ], $overrides);
    }

    private function lineRow(PurchaseInvoiceLine $line, array $overrides = []): array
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
            'condition' => 'new',
        ];
    }
}
