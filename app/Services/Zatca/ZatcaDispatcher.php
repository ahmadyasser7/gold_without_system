<?php

namespace App\Services\Zatca;

use App\Jobs\SubmitZatcaDocumentJob;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\WorkspaceZatcaSetting;
use Illuminate\Support\Facades\Log;

/**
 * نقطة الربط الوحيدة بين الترحيل وزاتكا: بعد ترحيل فاتورة/مرتجع بيع في مساحة مفعّلة يُعلَّم المستند pending
 * ويُرسَل إلى الطابور. المساحة غير المفعّلة: استعلام واحد ثم عودة — لا تغيير في سلوكها إطلاقًا.
 * لا يرمي استثناءً أبدًا (فشل زاتكا لا يكسر الترحيل).
 */
class ZatcaDispatcher
{
    public function documentPosted(SalesInvoice|SalesReturn $doc): void
    {
        try {
            $setting = WorkspaceZatcaSetting::forWorkspace((int) $doc->workspace_id);

            if (! $setting || ! $setting->canSubmit() || $setting->excludes($doc)) {
                return;
            }

            // الوضع اليدوي: لا إرسال ولا علامة pending عند الترحيل. يُرسل المستند بزر «إرسال للهيئة»، أو تلقائيًا قبل انقضاء 24 ساعة بساعة (zatca:auto-submit).
            if ($setting->isManual()) {
                return;
            }

            app(ZatcaSubmissionService::class)->markQueued($doc);

            $type = $doc instanceof SalesReturn ? 'return' : 'invoice';
            $id = (int) $doc->id;
            $workspaceId = (int) $doc->workspace_id;

            SubmitZatcaDocumentJob::dispatch($id, $workspaceId, $type)->afterCommit();

            // لا يوجد عامل طابور على الإنتاج: يُرسل المستند بعد إرسال الاستجابة للمستخدم مباشرة (فيصدر رمز المرحلة الثانية
            // خلال ثوانٍ لا بعد دورة الجدولة). الخدمة تتخطى ما أُرسل أصلًا، وفشلها يبقى pending فتعيده الجدولة.
            if (! app()->runningUnitTests()) {
                app()->terminating(function () use ($type, $id, $workspaceId) {
                    try {
                        $service = app(ZatcaSubmissionService::class);
                        $type === 'return' ? $service->submitReturn($id, $workspaceId) : $service->submitInvoice($id, $workspaceId);
                    } catch (\Throwable $e) {
                        Log::error('ZATCA immediate submit failed', ['type' => $type, 'id' => $id, 'error' => $e->getMessage()]);
                    }
                });
            }
        } catch (\Throwable $e) {
            Log::error('ZATCA dispatch failed', ['doc' => class_basename($doc).'#'.$doc->id, 'error' => $e->getMessage()]);
        }
    }
}
