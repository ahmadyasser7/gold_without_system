<?php

namespace Tests\Feature;

use App\Http\Controllers\JournalEntryController;
use App\Models\Account;
use App\Models\AccountingJournalEntry;
use App\Models\ActivityLog;
use App\Services\AccountingPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class JournalEntryEditingTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_entry_saves_line_descriptions_and_form_auto_appends_a_trailing_row(): void
    {
        [, $debitAccountId, $creditAccountId] = $this->postedSourceEntry();
        $account = Account::create([
            'name' => 'مدير إنشاء القيود',
            'email' => 'journal-create-'.str()->uuid().'@example.test',
            'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        $response = $this->withoutMiddleware()->actingAs($account)->post(
            route('accounting.journal-entries.store'),
            [
                'entry_date' => '2026-08-30',
                'description' => 'قيد يدوي تجريبي',
                'lines' => [
                    ['accounting_account_id' => $debitAccountId, 'description' => 'استلام المبلغ نقدًا', 'debit' => 500, 'credit' => null],
                    ['accounting_account_id' => $creditAccountId, 'description' => 'إثبات الطرف الدائن', 'debit' => null, 'credit' => 500],
                ],
            ],
        );

        $created = AccountingJournalEntry::where('description', 'قيد يدوي تجريبي')->firstOrFail()->load('lines.account');
        $response->assertRedirect(route('accounting.journal-entries.show', $created));
        $this->assertSame(['استلام المبلغ نقدًا', 'إثبات الطرف الدائن'], $created->lines->pluck('description')->all());

        $showHtml = app(JournalEntryController::class)
            ->show($created)
            ->with('errors', new ViewErrorBag)
            ->render();
        $this->assertStringContainsString('وصف السطر', $showHtml);
        $this->assertStringContainsString('استلام المبلغ نقدًا', $showHtml);

        $createHtml = app(JournalEntryController::class)
            ->create()
            ->with('errors', new ViewErrorBag)
            ->render();
        $this->assertStringContainsString('lines[__i__][description]', $createHtml);
        $this->assertStringContainsString('ensureTrailingRow', $createHtml);
        $this->assertStringContainsString('rowIsEmpty', $createHtml);
    }

    public function test_manual_entry_is_autosaved_from_the_first_line_and_finalized_without_duplication(): void
    {
        [, $debitAccountId, $creditAccountId] = $this->postedSourceEntry();
        $account = Account::create([
            'name' => 'مدير الحفظ التلقائي',
            'email' => 'journal-autosave-'.str()->uuid().'@example.test',
            'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->withoutMiddleware()->actingAs($account);

        $firstSave = $this->postJson(route('accounting.journal-entries.autosave'), [
            'entry_date' => '2026-08-30',
            'description' => 'قيد طويل قيد التجهيز',
            'lines' => [[
                'accounting_account_id' => $debitAccountId,
                'description' => 'السطر الأول المحفوظ تلقائيًا',
                'debit' => 750,
                'credit' => null,
            ]],
        ]);

        $firstSave->assertOk()->assertJson(['saved' => true]);
        $draftId = (int) $firstSave->json('entry_id');
        $draft = AccountingJournalEntry::findOrFail($draftId)->load('lines');
        $this->assertSame('draft', $draft->status);
        $this->assertCount(1, $draft->lines);
        $this->assertSame('السطر الأول المحفوظ تلقائيًا', $draft->lines[0]->description);

        $secondSave = $this->postJson(route('accounting.journal-entries.autosave'), [
            'autosave_entry_id' => $draftId,
            'entry_date' => '2026-08-30',
            'description' => 'قيد طويل قيد التجهيز',
            'lines' => [
                ['accounting_account_id' => $debitAccountId, 'description' => 'السطر الأول', 'debit' => 750, 'credit' => null],
                ['accounting_account_id' => $creditAccountId, 'description' => 'السطر الثاني', 'debit' => null, 'credit' => 750],
            ],
        ]);

        $secondSave->assertOk()->assertJson(['entry_id' => $draftId]);
        $this->assertCount(2, AccountingJournalEntry::findOrFail($draftId)->lines);

        $finalSave = $this->post(route('accounting.journal-entries.store'), [
            'autosave_entry_id' => $draftId,
            'entry_date' => '2026-08-30',
            'description' => 'قيد طويل مكتمل',
            'lines' => [
                ['accounting_account_id' => $debitAccountId, 'description' => 'السطر الأول النهائي', 'debit' => 750, 'credit' => null],
                ['accounting_account_id' => $creditAccountId, 'description' => 'السطر الثاني النهائي', 'debit' => null, 'credit' => 750],
            ],
        ]);

        $finalSave->assertRedirect(route('accounting.journal-entries.show', $draftId));
        $draft->refresh()->load('lines');
        $this->assertSame('قيد طويل مكتمل', $draft->description);
        $this->assertSame(['السطر الأول النهائي', 'السطر الثاني النهائي'], $draft->lines->pluck('description')->all());
        $this->assertSame(1, AccountingJournalEntry::whereKey($draftId)->count());

        $editHtml = app(JournalEntryController::class)
            ->edit($draft)
            ->with('errors', new ViewErrorBag)
            ->render();
        $this->assertStringContainsString('المسودة محفوظة تلقائيًا', $editHtml);
        $this->assertStringContainsString(route('accounting.journal-entries.autosave'), $editHtml);
    }

    public function test_a_draft_entry_can_be_canceled_with_a_reason_and_audit_log(): void
    {
        [$entry] = $this->postedSourceEntry();
        $entry->update(['status' => 'draft', 'posted_at' => null]);

        $canceled = app(AccountingPostingService::class)->cancelDraft(
            $entry,
            'تم إنشاء المسودة بالخطأ',
        );

        $this->assertSame('canceled', $canceled->status);
        $this->assertSame('تم إنشاء المسودة بالخطأ', $canceled->cancellation_reason);
        $this->assertNotNull($canceled->canceled_at);
        $this->assertSame(2, $canceled->lines->count());

        $audit = ActivityLog::where('action', 'journal_cancellation')->latest('id')->firstOrFail();
        $this->assertSame($entry->id, $audit->subject_id);
        $this->assertSame('تم إنشاء المسودة بالخطأ', $audit->properties['reason']);
    }

    public function test_a_posted_entry_cannot_be_canceled_and_keeps_the_reverse_flow(): void
    {
        [$entry] = $this->postedSourceEntry();

        try {
            app(AccountingPostingService::class)->cancelDraft($entry, 'سبب إلغاء واضح');
            $this->fail('كان يجب رفض إلغاء القيد المرحل.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry', $exception->errors());
        }

        $this->assertSame('posted', $entry->fresh()->status);
        $this->assertFalse(ActivityLog::where('action', 'journal_cancellation')->exists());
    }

    public function test_cancel_is_shown_only_for_drafts_while_reverse_stays_for_posted_entries(): void
    {
        [$entry] = $this->postedSourceEntry();
        $account = Account::create([
            'name' => 'مدير الاختبار',
            'email' => 'journal-cancel-'.str()->uuid().'@example.test',
            'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($account);

        $postedHtml = app(JournalEntryController::class)
            ->show($entry)
            ->with('errors', new ViewErrorBag)
            ->render();
        $this->assertStringContainsString('عكس القيد', $postedHtml);
        $this->assertStringNotContainsString('accounting/journal-entries/'.$entry->id.'/edit', $postedHtml);
        $this->assertStringNotContainsString('id="cancel-journal-entry"', $postedHtml);

        $indexHtml = app(JournalEntryController::class)
            ->index(Request::create('/accounting/journal-entries'))
            ->render();
        $this->assertStringContainsString('accounting/journal-entries/'.$entry->id.'/reverse', $indexHtml);
        $this->assertStringNotContainsString('accounting/journal-entries/'.$entry->id.'/edit', $indexHtml);

        $entry->update(['status' => 'draft', 'posted_at' => null]);
        $draftHtml = app(JournalEntryController::class)
            ->show($entry->fresh())
            ->with('errors', new ViewErrorBag)
            ->render();
        $this->assertStringContainsString('id="cancel-journal-entry"', $draftHtml);
        $this->assertStringNotContainsString('accounting/journal-entries/'.$entry->id.'/reverse', $draftHtml);
    }

    public function test_a_posted_manual_entry_can_be_edited_with_a_reason_and_full_audit(): void
    {
        [$entry, $debitAccountId, $creditAccountId, $replacementAccountId] = $this->postedSourceEntry();

        $updated = app(AccountingPostingService::class)->updateEntry($entry, [
            'entry_date' => '2026-08-30',
            'description' => 'قيد سند العرض بعد التصحيح',
            'correction_reason' => 'تصحيح حساب الأمانات المستخدم في القيد',
        ], [
            [
                'line_id' => $entry->lines[0]->id,
                'accounting_account_id' => $replacementAccountId,
                'description' => 'مدين بعد التصحيح',
                'debit' => 23000,
                'credit' => 0,
            ],
            [
                'line_id' => $entry->lines[1]->id,
                'accounting_account_id' => $creditAccountId,
                'description' => 'دائن بعد التصحيح',
                'debit' => 0,
                'credit' => 23000,
            ],
        ]);

        $this->assertSame('posted', $updated->status);
        $this->assertNull($updated->source_type);
        $this->assertSame('قيد سند العرض بعد التصحيح', $updated->description);
        $this->assertSame($replacementAccountId, $updated->lines[0]->accounting_account_id);
        $this->assertSame('supplier', $updated->lines[0]->party_type);
        $this->assertSame(20, $updated->lines[0]->party_id);
        $this->assertSame(23000.0, (float) $updated->lines->sum('debit'));
        $this->assertSame(23000.0, (float) $updated->lines->sum('credit'));

        $audit = ActivityLog::where('action', 'journal_correction')->latest('id')->firstOrFail();
        $this->assertSame('تصحيح حساب الأمانات المستخدم في القيد', $audit->properties['reason']);
        $this->assertSame($debitAccountId, $audit->properties['before']['lines'][0]['accounting_account_id']);
        $this->assertSame($replacementAccountId, $audit->properties['after']['lines'][0]['accounting_account_id']);
    }

    public function test_a_posted_entry_requires_a_correction_reason(): void
    {
        [$entry, $debitAccountId, $creditAccountId] = $this->postedSourceEntry();

        $this->expectException(ValidationException::class);

        app(AccountingPostingService::class)->updateEntry($entry, [
            'entry_date' => '2026-08-30',
            'description' => $entry->description,
            'correction_reason' => 'قصير',
        ], [
            ['line_id' => $entry->lines[0]->id, 'accounting_account_id' => $debitAccountId, 'debit' => 23000, 'credit' => 0],
            ['line_id' => $entry->lines[1]->id, 'accounting_account_id' => $creditAccountId, 'debit' => 0, 'credit' => 23000],
        ]);
    }

    public function test_an_unbalanced_edit_is_rejected_without_changing_the_entry(): void
    {
        [$entry, $debitAccountId, $creditAccountId] = $this->postedSourceEntry();

        try {
            app(AccountingPostingService::class)->updateEntry($entry, [
                'entry_date' => '2026-08-30',
                'description' => 'لن يُحفظ',
                'correction_reason' => 'محاولة تعديل غير متوازن للاختبار',
            ], [
                ['line_id' => $entry->lines[0]->id, 'accounting_account_id' => $debitAccountId, 'debit' => 23000, 'credit' => 0],
                ['line_id' => $entry->lines[1]->id, 'accounting_account_id' => $creditAccountId, 'debit' => 0, 'credit' => 22000],
            ]);
            $this->fail('كان يجب رفض القيد غير المتوازن.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('lines', $exception->errors());
        }

        $entry->refresh()->load('lines');
        $this->assertSame('قيد سند عرض', $entry->description);
        $this->assertSame(23000.0, (float) $entry->lines->sum('debit'));
        $this->assertSame(23000.0, (float) $entry->lines->sum('credit'));
        $this->assertFalse(ActivityLog::where('action', 'journal_correction')->exists());
    }

    public function test_a_posted_entry_in_a_closed_period_cannot_be_edited(): void
    {
        [$entry, $debitAccountId, $creditAccountId] = $this->postedSourceEntry();
        DB::table('accounting_periods')->where('id', $entry->period_id)->update(['status' => 'closed']);

        $this->expectException(ValidationException::class);

        app(AccountingPostingService::class)->updateEntry($entry, [
            'entry_date' => '2026-08-30',
            'description' => $entry->description,
            'correction_reason' => 'محاولة تعديل قيد داخل فترة مقفلة',
        ], [
            ['line_id' => $entry->lines[0]->id, 'accounting_account_id' => $debitAccountId, 'debit' => 23000, 'credit' => 0],
            ['line_id' => $entry->lines[1]->id, 'accounting_account_id' => $creditAccountId, 'debit' => 0, 'credit' => 23000],
        ]);
    }

    public function test_the_edit_page_is_available_for_a_balanced_posted_manual_entry(): void
    {
        [$entry] = $this->postedSourceEntry();
        $account = Account::create([
            'name' => 'مدير الاختبار',
            'email' => 'journal-edit-'.str()->uuid().'@example.test',
            'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($account);

        $html = app(JournalEntryController::class)
            ->edit($entry)
            ->with('errors', new ViewErrorBag)
            ->render();

        $this->assertStringContainsString('تعديل قيد مُرحّل', $html);
        $this->assertStringContainsString('سبب تعديل القيد المرحّل', $html);
    }

    public function test_additional_balanced_lines_are_added_to_the_same_entry_during_edit(): void
    {
        [$entry, $debitAccountId, $creditAccountId] = $this->postedSourceEntry();
        $originalId = $entry->id;
        $originalNumber = $entry->entry_no;

        $updated = app(AccountingPostingService::class)->updateEntry($entry, [
            'entry_date' => '2026-08-30',
            'description' => 'قيد بعد إضافة أسطر جديدة',
            'correction_reason' => 'إضافة حركة محاسبية مكملة إلى القيد نفسه',
        ], [
            ['line_id' => $entry->lines[0]->id, 'accounting_account_id' => $debitAccountId, 'debit' => 23000, 'credit' => 0],
            ['line_id' => $entry->lines[1]->id, 'accounting_account_id' => $creditAccountId, 'debit' => 0, 'credit' => 23000],
            ['accounting_account_id' => $debitAccountId, 'description' => 'سطر مدين إضافي', 'debit' => 1500, 'credit' => 0],
            ['accounting_account_id' => $creditAccountId, 'description' => 'سطر دائن إضافي', 'debit' => 0, 'credit' => 1500],
        ]);

        $this->assertSame($originalId, $updated->id);
        $this->assertSame($originalNumber, $updated->entry_no);
        $this->assertCount(4, $updated->lines);
        $this->assertSame(24500.0, (float) $updated->lines->sum('debit'));
        $this->assertSame(24500.0, (float) $updated->lines->sum('credit'));
        $this->assertSame(
            ['سطر مدين إضافي', 'سطر دائن إضافي'],
            $updated->lines->slice(2)->pluck('description')->values()->all(),
        );
        $this->assertSame(1, AccountingJournalEntry::whereKey($originalId)->count());
    }

    public function test_source_entries_cannot_be_edited_or_reversed_from_journal_entries(): void
    {
        [$entry, $debitAccountId, $creditAccountId] = $this->postedSourceEntry('offer_voucher');
        $account = Account::create([
            'name' => 'مدير اختبار القيود الآلية',
            'email' => 'journal-source-'.str()->uuid().'@example.test',
            'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($account);

        try {
            app(AccountingPostingService::class)->updateEntry($entry, [
                'entry_date' => '2026-08-30',
                'description' => 'محاولة تعديل قيد آلي',
                'correction_reason' => 'محاولة تعديل قيد آلي يجب رفضها',
            ], [
                ['line_id' => $entry->lines[0]->id, 'accounting_account_id' => $debitAccountId, 'debit' => 23000, 'credit' => 0],
                ['line_id' => $entry->lines[1]->id, 'accounting_account_id' => $creditAccountId, 'debit' => 0, 'credit' => 23000],
            ]);
            $this->fail('كان يجب رفض تعديل القيد الآلي.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry', $exception->errors());
        }

        try {
            app(AccountingPostingService::class)->reverse($entry);
            $this->fail('كان يجب رفض عكس القيد الآلي.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entry', $exception->errors());
        }

        $html = app(JournalEntryController::class)
            ->show($entry->fresh('lines'))
            ->with('errors', new ViewErrorBag)
            ->render();

        $this->assertStringNotContainsString('accounting/journal-entries/'.$entry->id.'/edit', $html);
        $this->assertStringNotContainsString('accounting/journal-entries/'.$entry->id.'/reverse', $html);
    }

    public function test_a_manual_draft_shows_an_edit_button_and_can_be_edited_while_staying_a_draft(): void
    {
        [$entry, $debitAccountId, $creditAccountId] = $this->postedSourceEntry();
        $entry->update(['status' => 'draft', 'posted_at' => null]);
        $account = Account::create([
            'name' => 'مدير تعديل المسودة',
            'email' => 'journal-draft-edit-'.str()->uuid().'@example.test',
            'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($account);

        $editUrl = 'accounting/journal-entries/'.$entry->id.'/edit';
        $showHtml = app(JournalEntryController::class)->show($entry->fresh())->with('errors', new ViewErrorBag)->render();
        $this->assertStringContainsString($editUrl, $showHtml);
        $this->assertStringContainsString('تعديل المسودة', $showHtml);

        $indexHtml = app(JournalEntryController::class)->index(Request::create('/accounting/journal-entries'))->render();
        $this->assertStringContainsString($editUrl, $indexHtml);

        $editHtml = app(JournalEntryController::class)->edit($entry)->with('errors', new ViewErrorBag)->render();
        $this->assertStringContainsString('تعديل مسودة قيد', $editHtml);

        $response = app(JournalEntryController::class)->update(Request::create('/', 'PUT', [
            'entry_date' => '2026-08-30',
            'description' => 'مسودة بعد التعديل',
            'lines' => [
                ['accounting_account_id' => $debitAccountId, 'description' => 'مدين معدّل', 'debit' => 800, 'credit' => null],
                ['accounting_account_id' => $creditAccountId, 'description' => 'دائن معدّل', 'debit' => null, 'credit' => 800],
            ],
        ]), $entry, app(AccountingPostingService::class));
        $this->assertSame(route('accounting.journal-entries.show', $entry), $response->getTargetUrl());

        $fresh = $entry->fresh()->load('lines');
        $this->assertSame('draft', $fresh->status);
        $this->assertSame('مسودة بعد التعديل', $fresh->description);
        $this->assertEqualsWithDelta(800.0, (float) $fresh->lines->sum('debit'), 0.001);
    }

    public function test_a_document_linked_draft_has_no_edit_button(): void
    {
        [$entry] = $this->postedSourceEntry('payment_voucher');
        $entry->update(['status' => 'draft', 'posted_at' => null]);
        $account = Account::create([
            'name' => 'مدير مستند',
            'email' => 'journal-doc-draft-'.str()->uuid().'@example.test',
            'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($account);

        $html = app(JournalEntryController::class)->show($entry->fresh())->with('errors', new ViewErrorBag)->render();
        $this->assertStringNotContainsString('accounting/journal-entries/'.$entry->id.'/edit', $html);
    }

    private function postedSourceEntry(?string $sourceType = null): array
    {
        $workspaceId = CurrentWorkspace::id();
        $now = now();
        $fiscalYearId = DB::table('accounting_fiscal_years')->insertGetId([
            'workspace_id' => $workspaceId,
            'name' => '2026',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $periodId = DB::table('accounting_periods')->insertGetId([
            'workspace_id' => $workspaceId,
            'fiscal_year_id' => $fiscalYearId,
            'name' => 'أغسطس 2026',
            'starts_on' => '2026-08-01',
            'ends_on' => '2026-08-31',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $debitAccountId = $this->account('12010001', 'أمانات المجوهرات');
        $creditAccountId = $this->account('22080002', 'سندات أمانات موردين', 'liability', 'credit');
        $replacementAccountId = $this->account('12010002', 'أمانات مصححة');

        $entry = AccountingJournalEntry::create([
            'entry_no' => 'JE-2026-000180',
            'entry_date' => '2026-08-30',
            'description' => 'قيد سند عرض',
            'fiscal_year_id' => $fiscalYearId,
            'period_id' => $periodId,
            'status' => 'posted',
            'source_type' => $sourceType,
            'source_id' => $sourceType ? 7 : null,
            'posted_at' => $now,
        ]);
        $entry->lines()->createMany([
            [
                'accounting_account_id' => $debitAccountId,
                'line_no' => 1,
                'description' => 'سطر مدين أصلي',
                'debit' => 23000,
                'credit' => 0,
                'party_type' => 'supplier',
                'party_id' => 20,
            ],
            [
                'accounting_account_id' => $creditAccountId,
                'line_no' => 2,
                'description' => 'سطر دائن أصلي',
                'debit' => 0,
                'credit' => 23000,
            ],
        ]);

        return [$entry->load('lines'), $debitAccountId, $creditAccountId, $replacementAccountId];
    }

    private function account(string $code, string $name, string $type = 'asset', string $normalBalance = 'debit'): int
    {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => CurrentWorkspace::id(),
            'code' => $code,
            'name_ar' => $name,
            'account_type' => $type,
            'normal_balance' => $normalBalance,
            'is_group' => false,
            'is_system' => false,
            'allow_manual_entries' => true,
            'level' => 1,
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
