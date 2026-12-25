<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\ModelNotFoundException;

trait ExplainsMissingSetup
{
    /** رسالة مفهومة بدل صفحة 404 عندما ينقص الترحيلَ سجلٌّ أساسي (شجرة حسابات/صندوق/مستودع) في المساحة. */
    protected function missingSetupMessage(ModelNotFoundException $e): string
    {
        return match (class_basename((string) $e->getModel())) {
            'AccountingAccount' => 'تعذّر الترحيل: شجرة الحسابات غير مُعدّة لهذه المساحة (حساب مطلوب غير موجود). أنشئ دليل الحسابات من المحاسبة ثم أعد المحاولة.',
            'CashAccount' => 'تعذّر الترحيل: الصندوق أو الحساب النقدي المختار غير موجود. اختر صندوقًا صحيحًا.',
            'Warehouse' => 'تعذّر الترحيل: المستودع غير موجود. راجع إعداد المستودعات.',
            default => 'تعذّر الترحيل: سجل مطلوب غير موجود ('.class_basename((string) $e->getModel()).'). راجع إعدادات المساحة.',
        };
    }
}
