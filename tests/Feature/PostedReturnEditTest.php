<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\ActivityLog;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\ItemMovement;
use App\Models\OfferReturn;
use App\Models\OfferVoucher;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\ReceiptVoucher;
use App\Models\Warehouse;
use App\Services\CashDocumentPostingService;
use App\Services\PurchaseDocumentPostingService;
use App\Support\CurrentWorkspace;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * تصحيح المرتجعات المُرحّلة (مرتجع شراء + مرتجع سند عرض): التاريخ والملاحظات وأسباب الأسطر
 * فقط — مجموعة القطع المرتجعة غير قابلة للتغيير بعد الترحيل (راجع decisions.md).
 */
class PostedReturnEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_posted_purchase_return_date_and_reasons_are_corrected_in_place(): void
    {
        ['return' => $return, 'inventory' => $inventory] = $this->postedPurchaseReturn();
        $entryId = $return->journal_entry_id;
        $entryNo = $return->journalEntry->entry_no;
        $line = $return->lines->first();
        $newDate = now()->subDays(2)->toDateString();

        $this->openEditPage(route('purchase-returns.edit', $return))
            ->assertOk()
            ->assertSee('هذا المرتجع مُرحّل')
            ->assertSee('مجموعة القطع المرتجعة لا تُعدَّل بعد الترحيل')
            ->assertSee('correction_reason', false)
            ->assertSee('reasons['.$line->id.']', false);

        $this->submit(route('purchase-returns.update', $return), [
            'return_date' => $newDate,
            'notes' => 'ملاحظة مصححة',
            'reasons' => [$line->id => 'سبب مصحح للقطعة'],
            'correction_reason' => 'تصحيح تاريخ المرتجع المُرحّل وسببه',
        ])->assertRedirect(route('purchase-returns.show', $return));

        $return->refresh()->load('journalEntry.lines');

        $this->assertSame('posted', $return->status);
        $this->assertSame($newDate, $return->return_date->toDateString());
        $this->assertSame('ملاحظة مصححة', $return->notes);
        $this->assertSame('سبب مصحح للقطعة', $line->fresh()->reason);
        $this->assertSame($entryId, $return->journal_entry_id);
        $this->assertSame($entryNo, $return->journalEntry->entry_no);
        $this->assertSame($newDate, $return->journalEntry->entry_date->toDateString());
        $this->assertSame(5000.0, (float) $return->journalEntry->lines->where('accounting_account_id', $inventory->id)->sum('credit'));

        // حركة الخروج الأصلية تُحدَّث في مكانها — لا حركة ثانية للقطعة نفسها.
        $movements = ItemMovement::where('jewelry_item_id', $line->jewelry_item_id)->orderBy('id')->get();
        $this->assertSame(['purchase_in', 'purchase_return'], $movements->pluck('movement_type')->all());
        $this->assertSame($newDate, $movements[1]->moved_at->toDateString());
        // حالة القطعة لا تتغير بالتصحيح.
        $this->assertSame('purchase_return', $line->fresh()->jewelryItem->status);

        $log = ActivityLog::where('action', 'purchase_return_correction')->latest('id')->firstOrFail();
        $this->assertSame(now()->subDays(20)->toDateString(), $log->properties['before']['return_date']);
        $this->assertSame($newDate, $log->properties['after']['return_date']);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'document_entry_rebuild',
            'subject_id' => $entryId,
        ]);
    }

    public function test_a_posted_offer_return_date_and_reasons_are_corrected_in_place(): void
    {
        ['return' => $return, 'holding' => $holding] = $this->postedOfferReturn();
        $entryId = $return->journal_entry_id;
        $line = $return->lines->first();
        $newDate = now()->subDays(2)->toDateString();

        $this->openEditPage(route('offer-returns.edit', $return))
            ->assertOk()
            ->assertSee('هذا المرتجع مُرحّل')
            ->assertSee('reasons['.$line->id.']', false);

        $this->submit(route('offer-returns.update', $return), [
            'return_date' => $newDate,
            'notes' => 'ملاحظة مصححة',
            'reasons' => [$line->id => 'سبب مصحح'],
            'correction_reason' => 'تصحيح تاريخ مرتجع سند العرض المُرحّل',
        ])->assertRedirect(route('offer-returns.show', $return));

        $return->refresh()->load('journalEntry.lines');

        $this->assertSame('posted', $return->status);
        $this->assertSame($newDate, $return->return_date->toDateString());
        $this->assertSame('سبب مصحح', $line->fresh()->reason);
        $this->assertSame($entryId, $return->journal_entry_id);
        $this->assertSame($newDate, $return->journalEntry->entry_date->toDateString());
        $this->assertSame(5000.0, (float) $return->journalEntry->lines->where('accounting_account_id', $holding->id)->sum('credit'));

        $movements = ItemMovement::where('jewelry_item_id', $line->jewelry_item_id)->orderBy('id')->get();
        $this->assertSame(['offer_in', 'offer_return'], $movements->pluck('movement_type')->all());
        $this->assertSame($newDate, $movements[1]->moved_at->toDateString());
        $this->assertSame('returned', $line->fresh()->jewelryItem->status);

        $this->assertDatabaseHas('activity_logs', ['action' => 'offer_return_correction']);
    }

    /**
     * الحماية الجوهرية: لو تغيّر المستند الأصلي بعد ترحيل المرتجع، إعادة بناء قيد المرتجع
     * تنتج قيدًا يخالف قيد الأصل — فتُرفض بدل أن تُنفَّذ.
     */
    public function test_a_source_document_changed_after_posting_blocks_the_return_correction(): void
    {
        ['return' => $return, 'invoice' => $invoice] = $this->postedPurchaseReturn();
        $line = $return->lines->first();

        // محاكاة انحراف الأصل: وضع الضريبة تغيّر بعد ترحيل المرتجع (تعديل مباشر يتجاوز
        // حمايات تصحيح الفاتورة، مثل بيانات قديمة عُدّلت قبل وجود تلك الحمايات).
        PurchaseInvoice::whereKey($invoice->id)->update(['tax_mode' => 'vat_15']);

        $this->submit(route('purchase-returns.update', $return), [
            'return_date' => now()->subDay()->toDateString(),
            'notes' => null,
            'reasons' => [$line->id => 'محاولة تصحيح'],
            'correction_reason' => 'تصحيح تاريخ مع انحراف بالأصل',
        ])->assertSessionHasErrors('return');

        $return->refresh();

        $this->assertSame(now()->subDays(20)->toDateString(), $return->return_date->toDateString());
        $this->assertNull($line->fresh()->reason);
    }

    public function test_a_short_correction_reason_is_rejected(): void
    {
        ['return' => $return] = $this->postedPurchaseReturn();
        $line = $return->lines->first();

        $this->submit(route('purchase-returns.update', $return), [
            'return_date' => now()->subDay()->toDateString(),
            'notes' => null,
            'reasons' => [$line->id => 'سبب'],
            'correction_reason' => 'قصير',
        ])->assertSessionHasErrors('correction_reason');

        $this->assertSame(now()->subDays(20)->toDateString(), $return->fresh()->return_date->toDateString());
        $this->assertNull($line->fresh()->reason);
    }

    public function test_editing_inside_a_closed_accounting_period_is_rejected(): void
    {
        ['return' => $return] = $this->postedPurchaseReturn();
        $return->journalEntry->period->update(['status' => 'closed']);
        $line = $return->lines->first();

        $this->submit(route('purchase-returns.update', $return), [
            'return_date' => now()->subDay()->toDateString(),
            'notes' => null,
            'reasons' => [$line->id => 'سبب'],
            'correction_reason' => 'تصحيح داخل فترة مقفلة',
        ])->assertSessionHasErrors('entry');

        $this->assertSame(now()->subDays(20)->toDateString(), $return->fresh()->return_date->toDateString());
    }

    public function test_a_reason_keyed_by_a_line_of_another_return_is_rejected(): void
    {
        ['return' => $return] = $this->postedPurchaseReturn();
        ['return' => $foreign] = $this->postedPurchaseReturn('PI-RET-2', 'PR-RET-2');
        $foreignLine = $foreign->lines->first();

        $this->submit(route('purchase-returns.update', $return), [
            'return_date' => now()->toDateString(),
            'notes' => null,
            'reasons' => [$foreignLine->id => 'سبب دخيل'],
            'correction_reason' => 'محاولة تعديل سطر مرتجع آخر',
        ])->assertSessionHasErrors('reasons');

        $this->assertNull($foreignLine->fresh()->reason);
    }

    /**
     * أسباب الأسطر مفهرسة بمعرّف سطر المرتجع لا بترتيبه، فمفاتيح غير متصلة (سطر أول وثالث)
     * توصل لأصحابها — نفس جذر عيب المفاتيح الذي اكتشفه المراجع بفاتورة الشراء
     * (lessons-learned #41). ملاحظة: أسطر المرتجع بلا صور، فلا يوجد رفع ملفات يُختبر هنا.
     */
    public function test_reasons_reach_their_own_lines_when_keys_are_not_contiguous(): void
    {
        ['return' => $return] = $this->postedPurchaseReturn('PI-RET-3', 'PR-RET-3', [5000, 3000, 1000]);
        $lines = $return->lines->sortBy('id')->values();

        $this->submit(route('purchase-returns.update', $return), [
            'return_date' => now()->toDateString(),
            'notes' => null,
            'reasons' => [
                $lines[0]->id => 'سبب الأول',
                $lines[2]->id => 'سبب الثالث',
            ],
            'correction_reason' => 'تصحيح أسباب بمفاتيح غير متصلة',
        ])->assertRedirect(route('purchase-returns.show', $return));

        $this->assertSame('سبب الأول', $lines[0]->fresh()->reason);
        $this->assertNull($lines[1]->fresh()->reason, 'السطر الذي لم يُرسل سببه يبقى كما هو.');
        $this->assertSame('سبب الثالث', $lines[2]->fresh()->reason);
    }

    /**
     * ترتيب التواريخ: تاريخ المرتجع لا يسبق تاريخ فاتورته الأصلية — الإرجاع لا يسبق الاستلام،
     * وإلا خرجت القطعة من المخزون قبل دخولها.
     */
    public function test_a_return_date_cannot_precede_its_source_invoice(): void
    {
        ['return' => $return, 'invoice' => $invoice] = $this->postedPurchaseReturn();
        $line = $return->lines->first();

        $this->submit(route('purchase-returns.update', $return), [
            'return_date' => $invoice->invoice_date->copy()->subDay()->toDateString(),
            'notes' => null,
            'reasons' => [$line->id => 'سبب'],
            'correction_reason' => 'محاولة إرجاع بتاريخ قبل الفاتورة',
        ])->assertSessionHasErrors('return_date');

        $this->assertSame(now()->subDays(20)->toDateString(), $return->fresh()->return_date->toDateString());

        // ونفس تاريخ الفاتورة مقبول.
        $this->submit(route('purchase-returns.update', $return), [
            'return_date' => $invoice->invoice_date->toDateString(),
            'notes' => null,
            'reasons' => [$line->id => 'سبب'],
            'correction_reason' => 'إرجاع بنفس تاريخ الفاتورة',
        ])->assertRedirect(route('purchase-returns.show', $return));

        $this->assertSame($invoice->invoice_date->toDateString(), $return->fresh()->return_date->toDateString());
    }

    /** مرتجع شراء مُرحّل من فاتورة شراء آجلة لعميل نقدي مُموّل. */
    private function postedPurchaseReturn(string $invoiceNo = 'PI-RET-1', string $returnNo = 'PR-RET-1', array $costs = [5000]): array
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
        AccountingAccount::firstOrCreate(
            ['code' => '12110001'],
            [
                'name_ar' => 'ضريبة القيمة المضافة — مدخلات', 'account_type' => 'asset',
                'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
            ],
        );

        $cash = CashAccount::create([
            'name' => 'صندوق '.$suffix, 'type' => 'cash',
            'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true,
        ]);
        app(CashDocumentPostingService::class)->postReceipt(ReceiptVoucher::create([
            'voucher_no' => 'RV-'.$suffix,
            'cash_account_id' => $cash->id,
            'counter_account_id' => $funding->id,
            'voucher_date' => now()->subDays(60)->toDateString(),
            'payer_type' => 'other',
            'payer_name' => 'تمويل الاختبار',
            'amount' => 200000,
            'method' => 'cash',
            'status' => 'draft',
        ]));

        $category = ProductCategory::firstOrCreate(['code_prefix' => 'RT'], ['name' => 'ذهب المرتجع', 'is_active' => true]);
        $warehouse = Warehouse::create([
            'name' => 'مخزن '.$suffix, 'code' => 'W'.$suffix, 'type' => 'inventory',
            'inventory_account_id' => $inventory->id,
        ]);

        $invoice = PurchaseInvoice::create([
            'invoice_no' => $invoiceNo,
            'party_type' => 'customer',
            'walk_in_name' => 'عميل نقدي',
            // مؤرّخة بالماضي حتى يبقى لتاريخ المرتجع مجال صالح للحركة بين تاريخ الفاتورة واليوم
            // (الحارس الجديد يمنع إرجاعًا يسبق الاستلام).
            'invoice_date' => now()->subDays(30)->toDateString(),
            'payment_timing' => 'immediate',
            'cash_account_id' => $cash->id,
            'tax_mode' => 'no_tax',
            'subtotal' => array_sum($costs),
            'tax_amount' => 0,
            'total' => array_sum($costs),
            'status' => 'draft',
        ]);
        foreach ($costs as $index => $cost) {
            $invoice->lines()->create([
                'category_id' => $category->id,
                'warehouse_id' => $warehouse->id,
                'name' => 'قطعة '.($index + 1),
                'weight_g' => 10,
                'cost' => $cost,
                'additional_cost' => 0,
                'sell_price' => 0,
                'condition' => 'new',
            ]);
        }
        app(PurchaseDocumentPostingService::class)->postPurchaseInvoice($invoice->fresh());
        $invoice = $invoice->fresh('lines');

        $return = PurchaseReturn::create([
            'return_no' => $returnNo,
            'purchase_invoice_id' => $invoice->id,
            'return_date' => now()->subDays(20)->toDateString(),
            'status' => 'draft',
        ]);
        foreach ($invoice->lines as $invoiceLine) {
            $return->lines()->create([
                'purchase_invoice_line_id' => $invoiceLine->id,
                'jewelry_item_id' => $invoiceLine->jewelry_item_id,
            ]);
        }
        app(PurchaseDocumentPostingService::class)->postPurchaseReturn($return->fresh());

        return [
            'return' => $return->fresh(['lines.jewelryItem', 'journalEntry.lines', 'journalEntry.period']),
            'invoice' => $invoice,
            'inventory' => $inventory,
        ];
    }

    /** مرتجع سند عرض مُرحّل من سند عرض آجل لعميل. */
    private function postedOfferReturn(): array
    {
        $suffix = str()->lower(str()->random(6));

        $holding = AccountingAccount::create([
            'code' => '1202'.$this->uniqueCodeSuffix(), 'name_ar' => 'سجل أمانات '.$suffix,
            'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true,
        ]);
        $liability = AccountingAccount::create([
            'code' => '2208'.$this->uniqueCodeSuffix(), 'name_ar' => 'سندات أمانات عملاء '.$suffix,
            'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true,
        ]);

        $category = ProductCategory::firstOrCreate(['code_prefix' => 'RT'], ['name' => 'ذهب المرتجع', 'is_active' => true]);
        $warehouse = Warehouse::create([
            'name' => 'مخزن أمانات '.$suffix, 'code' => 'O'.$suffix, 'type' => 'offer',
            'offer_holding_account_id' => $holding->id,
            'offer_liability_customer_account_id' => $liability->id,
        ]);
        $customer = Customer::create([
            'number' => random_int(7000, 7999), 'name' => 'مالك الأمانة '.$suffix,
            'phone' => '05'.random_int(10000000, 99999999),
        ]);

        $voucher = OfferVoucher::create([
            'voucher_no' => 'OV-RET-'.$suffix,
            'party_type' => 'customer',
            'customer_id' => $customer->id,
            'voucher_date' => now()->subDays(30)->toDateString(),
            'payment_timing' => 'deferred',
            'subtotal' => 5000,
            'status' => 'draft',
        ]);
        $voucher->lines()->create([
            'category_id' => $category->id,
            'warehouse_id' => $warehouse->id,
            'name' => 'قطعة أمانة',
            'weight_g' => 10,
            'cost' => 5000,
            'additional_cost' => 0,
            'sell_price' => 0,
            'condition' => 'new',
        ]);
        app(PurchaseDocumentPostingService::class)->postOfferVoucher($voucher->fresh());
        $voucher = $voucher->fresh('lines');

        $return = OfferReturn::create([
            'return_no' => 'OR-RET-'.$suffix,
            'offer_voucher_id' => $voucher->id,
            'return_date' => now()->subDays(20)->toDateString(),
            'status' => 'draft',
        ]);
        $voucherLine = $voucher->lines->first();
        $return->lines()->create([
            'offer_voucher_line_id' => $voucherLine->id,
            'jewelry_item_id' => $voucherLine->jewelry_item_id,
        ]);
        app(PurchaseDocumentPostingService::class)->postOfferReturn($return->fresh());

        return [
            'return' => $return->fresh(['lines.jewelryItem', 'journalEntry.lines', 'journalEntry.period']),
            'voucher' => $voucher,
            'holding' => $holding,
        ];
    }

    private function openEditPage(string $url)
    {
        return $this->actingAsEmployee()->get($url);
    }

    private function submit(string $url, array $payload)
    {
        return $this->actingAsEmployee()->from($url)->put($url, $payload);
    }

    private int $codeSuffixCounter = 1000;

    private function uniqueCodeSuffix(): int
    {
        return $this->codeSuffixCounter++;
    }

    private function actingAsEmployee(): static
    {
        $account = Account::create([
            'name' => 'مدير تصحيح المرتجعات',
            'email' => 'posted-return-'.str()->uuid().'@example.test',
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
}
