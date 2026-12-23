<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CardDesign;
use App\Models\Employee;
use App\Models\Printer;
use App\Models\Setting;
use App\Support\CurrentWorkspace;
use App\Support\NavigationRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** صفحات «النظام» من الإعدادات بواجهة V2: الطابعات، تصميم الكروت + المصمم، التعليمات، ترتيب التنقل، النسخ الاحتياطي، توليد الصور، المتجر. */
class SettingsSystemV2Test extends TestCase
{
    use RefreshDatabase;

    private function u(): Account
    {
        $account = Account::create(['name' => 'مشرف', 'email' => 'ss-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function v2(Account $u)
    {
        return $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_all_pages_render_in_v2_with_rail(): void
    {
        $u = $this->u();
        foreach ([
            'settings.printers.index' => 'قائمة الطابعات', 'settings.card-designs.index' => 'قائمة التصاميم', 'settings.instructions' => 'ثلاث خطوات',
            'settings.navigation' => 'معاينة الشريط', 'settings.backups' => 'كل النسخ الاحتياطية', 'settings.ai-image-generation' => 'مفاتيح الربط', 'ecommerce.index' => 'قريبًا',
        ] as $route => $needle) {
            $this->v2($u)->get(route($route))->assertOk()->assertSee($needle)->assertSee('x-rail', false);
        }
    }

    public function test_printers_crud_and_make_default(): void
    {
        $u = $this->u();
        $this->v2($u)->post(route('settings.printers.store'), ['name' => 'زيبرا أ', 'dpi' => 203, 'is_default' => 1])->assertRedirect(route('settings.printers.index'));
        $this->v2($u)->post(route('settings.printers.store'), ['name' => 'زيبرا ب', 'dpi' => 300])->assertRedirect();
        [$a, $b] = [Printer::where('name', 'زيبرا أ')->first(), Printer::where('name', 'زيبرا ب')->first()];
        $this->assertTrue((bool) $a->is_default);
        // «جعلها افتراضية» كما يرسلها الرابط في القائمة
        $this->v2($u)->put(route('settings.printers.update', $b), ['name' => $b->name, 'dpi' => $b->dpi, 'is_default' => 1, 'is_active' => 1])->assertRedirect();
        $this->assertTrue((bool) $b->refresh()->is_default);
        $this->assertFalse((bool) $a->refresh()->is_default);
        $this->v2($u)->get(route('settings.printers.index'))->assertOk()->assertSee('زيبرا أ')->assertSee('جعلها افتراضية')->assertSee('300 dpi');
        $this->v2($u)->delete(route('settings.printers.destroy', $a))->assertRedirect();
        $this->assertDatabaseMissing('printers', ['id' => $a->id]);
    }

    public function test_card_designs_list_create_and_builder(): void
    {
        $u = $this->u();
        $res = $this->v2($u)->post(route('settings.card-designs.store'), ['name' => 'تكت V2', 'width_mm' => 50, 'height_mm' => 30, 'background_color' => '#ffffff', 'is_default' => 1]);
        $d = CardDesign::where('name', 'تكت V2')->firstOrFail();
        $res->assertRedirect(route('settings.card-designs.builder', $d));
        $this->v2($u)->get(route('settings.card-designs.index'))->assertOk()->assertSee('تكت V2')->assertSee('★ افتراضي')->assertSee('50 × 30');
        $this->v2($u)->get(route('settings.card-designs.builder', $d))->assertOk()->assertSee('cardBuilder', false)->assertSee('عناصر الكرت');
        $layout = ['version' => 1, 'elements' => [['id' => 'e1', 'type' => 'text', 'x' => 2, 'y' => 2, 'width' => 20, 'height' => 5, 'z_index' => 1, 'props' => ['content' => 'س']]]];
        $this->v2($u)->putJson(route('settings.card-designs.layout', $d), ['layout_json' => $layout])->assertOk()->assertJson(['status' => 'saved']);
        $this->assertCount(1, $d->refresh()->elements());
        $this->v2($u)->put(route('settings.card-designs.update', $d), ['name' => 'تكت V2 معدّل', 'width_mm' => 40, 'height_mm' => 25])->assertRedirect(route('settings.card-designs.index'));
        $this->assertSame('تكت V2 معدّل', $d->refresh()->name);
        $this->v2($u)->get(route('settings.card-designs.index', ['edit' => $d->id]))->assertOk()->assertSee('dEdit'.$d->id, false);
        $this->v2($u)->delete(route('settings.card-designs.destroy', $d))->assertRedirect();
        $this->assertDatabaseMissing('card_designs', ['id' => $d->id]);
    }

    public function test_navigation_saves_order_and_visibility(): void
    {
        $u = $this->u();
        $groups = collect(NavigationRegistry::resolved(null))->map(fn ($g, $i) => [
            'key' => $g['key'], 'visible' => $g['key'] === 'offers' ? 0 : 1,
            'items' => collect($g['items'])->map(fn ($it) => ['key' => $it['key'], 'visible' => 1])->all(),
        ])->reverse()->values()->all();
        $this->v2($u)->put(route('settings.navigation.update'), ['navigation' => ['groups' => $groups]])->assertRedirect();
        $saved = NavigationRegistry::resolved(Setting::current()->refresh()->navigation_config);
        $this->assertSame($groups[0]['key'], $saved[0]['key']);
        $this->assertFalse((bool) collect($saved)->firstWhere('key', 'offers')['visible']);
        $this->v2($u)->get(route('settings.navigation'))->assertOk()->assertSee('offers', false);
    }

    public function test_backups_page_lists_files_and_restore_requires_word(): void
    {
        $u = $this->u();
        $dir = storage_path('app/backups');
        @mkdir($dir, 0775, true);
        $name = 'backup_2020-01-02_030000_manual.sql';
        file_put_contents($dir.'/'.$name, '-- t');
        try {
            $this->v2($u)->get(route('settings.backups'))->assertOk()->assertSee($name)->assertSee('2020/01/02 03:00')->assertSee('تأكيد الاسترجاع');
            $this->v2($u)->post(route('settings.backups.restore', $name), ['confirm' => 'خطأ'])->assertSessionHas('error');
            $this->v2($u)->get(route('settings.backups.download', $name))->assertOk();
            $this->v2($u)->delete(route('settings.backups.destroy', $name))->assertRedirect();
            $this->assertFileDoesNotExist($dir.'/'.$name);
        } finally {
            @unlink($dir.'/'.$name);
        }
    }

    public function test_backups_forbidden_for_non_admin(): void
    {
        $account = Account::create(['name' => 'عادي', 'email' => 'na-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        $this->v2($account)->get(route('settings.backups'))->assertForbidden();
    }

    public function test_ai_keys_saved_encrypted_and_never_shown(): void
    {
        $u = $this->u();
        $this->v2($u)->put(route('settings.ai-image-generation.keys'), ['anthropic_api_key' => 'sk-ant-secret-123', 'openai_api_key' => ''])->assertRedirect();
        $s = Setting::current()->refresh();
        $this->assertSame('sk-ant-secret-123', $s->anthropic_api_key);
        $raw = \DB::table('settings')->where('id', $s->id)->value('anthropic_api_key');
        $this->assertStringNotContainsString('sk-ant-secret-123', (string) $raw);
        $this->v2($u)->get(route('settings.ai-image-generation'))->assertOk()->assertDontSee('sk-ant-secret-123')->assertSee('Anthropic مُعدّ');
    }
}
