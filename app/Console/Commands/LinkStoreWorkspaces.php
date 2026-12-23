<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\Setting;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * يربط مساحات العمل (الفروع) الجديدة بالمتجر الإلكتروني تلقائيًا.
 *
 * كان كل فرع جديد يحتاج توكنًا يُنشأ يدويًا ويُسجَّل بالمتجر، ولا تصل قطع الفرع للمتجر حتى يُلاحَظ ذلك.
 * هذا الأمر (المجدول كل 5 دقائق): يسأل المتجر أي مساحات نشطة لا فرع لها عنده، وينشئ لما ينقص موظف خدمة
 * store-api وتوكنًا بصلاحيات المتجر فقط، ويضبط إشعارات التحديث، ثم يرسل التوكنات للمتجر ليسجّلها.
 *
 * عنوان المتجر والسر المشترك يُؤخذان من إعداد الـ webhook الموجود أصلًا (store_webhook_url/secret)،
 * فلا إعداد إضافي. كل طلب موقَّع بـ HMAC-SHA256 على (الوقت + الجسم). ولا يُدوَّر توكن فرع مربوط أبدًا.
 */
class LinkStoreWorkspaces extends Command
{
    protected $signature = 'store:link-workspaces {--dry-run : عرض المساحات الناقصة دون إنشاء شيء}';

    protected $description = 'ربط مساحات العمل الجديدة بالمتجر الإلكتروني (توكن + إشعارات) تلقائيًا';

    public function handle(): int
    {
        $link = $this->storeLink();

        if (! $link) {
            $this->line('لا يوجد ربط بالمتجر مُعدّ (store_webhook_url / store_webhook_secret).');

            return self::SUCCESS;
        }

        $workspaces = Workspace::where('is_active', true)->orderBy('id')->get(['id', 'name']);
        $answer = $this->post($link, '/api/erp-link/missing', [
            'workspaces' => $workspaces->map(fn ($w) => ['id' => $w->id, 'name' => $w->name])->all(),
        ]);

        if ($answer === null) {
            $this->error('تعذّر سؤال المتجر عن الفروع المربوطة.');

            return self::FAILURE;
        }

        $missingIds = collect($answer['missing'] ?? [])->map(fn ($id) => (int) $id)->all();

        if ($missingIds === []) {
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info('مساحات بلا فرع بالمتجر: '.implode(', ', $missingIds));

            return self::SUCCESS;
        }

        $branches = [];

        foreach ($workspaces->whereIn('id', $missingIds) as $workspace) {
            $branches[] = $this->provision($workspace, $link);
        }

        $registered = $this->post($link, '/api/erp-link/register', ['branches' => $branches]);

        if ($registered === null) {
            // لم يصل التوكن للمتجر: نلغيه كي تُعاد المحاولة نظيفة في الدورة التالية بدل توكن يتيم.
            foreach ($branches as $branch) {
                Employee::withoutGlobalScopes()
                    ->where('email', $this->emailFor($branch['workspace_id']))
                    ->first()?->tokens()->where('name', 'store')->delete();
            }

            $this->error('تعذّر تسجيل الفروع بالمتجر؛ ستُعاد المحاولة.');

            return self::FAILURE;
        }

        Log::info('store workspaces linked', ['workspace_ids' => $registered['registered'] ?? []]);
        $this->info('رُبطت بالمتجر: '.implode(', ', $registered['registered'] ?? []));

        return self::SUCCESS;
    }

    /** @return array{workspace_id:int, name:string, token:string} */
    private function provision(Workspace $workspace, array $link): array
    {
        return DB::transaction(function () use ($workspace, $link) {
            // سجل النشاط يتطلب مساحة عمل حالية عند إنشاء الموظف.
            CurrentWorkspace::set($workspace);

            $employee = Employee::withoutGlobalScopes()->where('email', $this->emailFor($workspace->id))->first();

            if (! $employee) {
                $employee = new Employee;
                $employee->forceFill([
                    'name' => 'Store API (متجر '.config('app.short_name').') — '.$workspace->name,
                    'email' => $this->emailFor($workspace->id),
                    'password' => Hash::make(Str::random(48)),
                    'is_active' => true,
                    'is_admin' => false,
                    'workspace_id' => $workspace->id,
                ])->save();
            }

            $employee->tokens()->where('name', 'store')->delete();
            $token = $employee->createToken('store', ['store:catalog', 'store:reservations', 'store:customers'])->plainTextToken;

            // إشعارات التحديث الفوري (إن وُجد صف إعدادات للمساحة). السحب الدوري يغطي الباقي.
            $setting = Setting::withoutGlobalScopes()->where('workspace_id', $workspace->id)->first();
            $setting?->forceFill(['store_webhook_url' => $link['webhook_url'], 'store_webhook_secret' => $link['secret']])->save();

            return ['workspace_id' => (int) $workspace->id, 'name' => (string) $workspace->name, 'token' => $token];
        });
    }

    private function emailFor(int $workspaceId): string
    {
        return 'store-api+ws'.$workspaceId.'@al-alamyah.local';
    }

    /** @return array{origin:string, secret:string, webhook_url:string}|null */
    private function storeLink(): ?array
    {
        $setting = Setting::withoutGlobalScopes()
            ->whereNotNull('store_webhook_url')->where('store_webhook_url', '!=', '')
            ->whereNotNull('store_webhook_secret')->where('store_webhook_secret', '!=', '')
            ->orderBy('workspace_id')
            ->first();

        if (! $setting) {
            return null;
        }

        $parts = parse_url((string) $setting->store_webhook_url);

        if (empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        return [
            'origin' => $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : ''),
            'secret' => (string) $setting->store_webhook_secret,
            'webhook_url' => (string) $setting->store_webhook_url,
        ];
    }

    /** @return array<string, mixed>|null */
    private function post(array $link, string $path, array $payload): ?array
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $timestamp = (string) time();

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'X-Link-Timestamp' => $timestamp,
                    'X-Link-Signature' => hash_hmac('sha256', $timestamp.'.'.$body, $link['secret']),
                    'Accept' => 'application/json',
                ])
                ->withBody($body, 'application/json')
                ->post($link['origin'].$path);
        } catch (\Throwable $e) {
            Log::warning('store link request failed', ['path' => $path, 'error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('store link request rejected', ['path' => $path, 'status' => $response->status()]);

            return null;
        }

        return $response->json() ?: [];
    }
}
