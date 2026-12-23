<?php

namespace Tests\Feature;

use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * أمر توحيد قالب طباعة فاتورة البيع: ينسخ قالب المساحة المرجعية للمساحات النشطة غير الرئيسية التي لا قالب لها،
 * ويوحّد العنوان ومقاس الباركود فقط في القوالب الموجودة، ولا يمسّ المساحة الرئيسية ولا المؤرشفة.
 */
class SyncSalesInvoicePrintTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function workspace(string $name, string $type = 'sub', ?string $archivedAt = null): int
    {
        return (int) Workspace::query()->insertGetId([
            'name' => $name, 'slug' => 'ws-'.uniqid(), 'type' => $type, 'is_active' => true,
            'archived_at' => $archivedAt, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function template(int $workspaceId, array $config, string $name = 'قالب'): int
    {
        return (int) DB::table('print_templates')->insertGetId([
            'document_type' => 'sales_invoice', 'name' => $name, 'is_default' => true, 'schema_version' => 1,
            'config' => json_encode($config, JSON_UNESCAPED_UNICODE), 'workspace_id' => $workspaceId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function config(int $workspaceId): array
    {
        return json_decode((string) DB::table('print_templates')->where('document_type', 'sales_invoice')->where('workspace_id', $workspaceId)->value('config'), true);
    }

    public function test_it_copies_the_reference_to_active_non_main_workspaces_and_unifies_existing_ones(): void
    {
        $ref = $this->workspace('قسم الجديد طيبه');
        $this->template($ref, ['document_title' => 'فاتورة ضريبية', 'qr_size' => '15', 'sales_qr_size' => 28, 'show_logo' => '0', 'logo_size' => '56']);

        $empty = $this->workspace('قسم بلا قالب');
        $custom = $this->workspace('قسم بقالب خاص');
        $this->template($custom, ['document_title' => 'فاتورة ضريبية مبسطة', 'qr_size' => 28, 'sales_qr_size' => 28, 'logo_size' => '99']);
        $main = $this->workspace('الفرع الرئيسي', 'main');
        $archived = $this->workspace('قسم مؤرشف', 'sub', now()->subDay()->toDateTimeString());

        // محاكاة: لا تغيّر شيئًا.
        $this->artisan('print:sync-sales-invoice-template', ['--from' => $ref])->assertSuccessful();
        $this->assertSame(0, DB::table('print_templates')->where('workspace_id', $empty)->count());
        $this->assertSame('فاتورة ضريبية مبسطة', $this->config($custom)['document_title']);

        $this->artisan('print:sync-sales-invoice-template', ['--from' => $ref, '--execute' => true])->assertSuccessful();

        // مساحة بلا قالب: نسخة من المرجع بالعنوان والباركود الموحّدين، قالب افتراضي.
        $copy = $this->config($empty);
        $this->assertSame('فاتورة بيع مبسطة', $copy['document_title']);
        $this->assertEquals(15, $copy['qr_size']);
        $this->assertSame('56', $copy['logo_size'], 'the rest of the reference design is copied');
        $this->assertTrue((bool) DB::table('print_templates')->where('workspace_id', $empty)->value('is_default'));

        // مساحة بقالب خاص: العنوان والباركود فقط، وبقية تصميمها يبقى.
        $existing = $this->config($custom);
        $this->assertSame('فاتورة بيع مبسطة', $existing['document_title']);
        $this->assertEquals(15, $existing['qr_size']);
        $this->assertEquals(15, $existing['sales_qr_size']);
        $this->assertSame('99', $existing['logo_size']);

        // المرجع نفسه يُوحَّد، والرئيسية والمؤرشفة لا قوالب لهما.
        $this->assertSame('فاتورة بيع مبسطة', $this->config($ref)['document_title']);
        $this->assertSame(0, DB::table('print_templates')->where('workspace_id', $main)->count());
        $this->assertSame(0, DB::table('print_templates')->where('workspace_id', $archived)->count());

        // إعادة التشغيل لا تُنشئ ولا تغيّر.
        $total = DB::table('print_templates')->count();
        $before = $this->config($custom);
        $this->artisan('print:sync-sales-invoice-template', ['--from' => $ref, '--execute' => true])->assertSuccessful();
        $this->assertSame($total, DB::table('print_templates')->count());
        $this->assertSame($before, $this->config($custom));
    }

    public function test_it_fails_clearly_when_the_reference_workspace_has_no_template(): void
    {
        $empty = $this->workspace('بلا قالب');
        $this->artisan('print:sync-sales-invoice-template', ['--from' => $empty])->assertFailed();
    }
}
