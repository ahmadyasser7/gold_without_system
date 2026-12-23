<?php

namespace App\Models\Concerns;

use App\Support\CurrentWorkspace;
use Illuminate\Database\Eloquent\Builder;

/**
 * يفلتر كل استعلام Eloquent بهذا الموديل تلقائيًا بمساحة العمل الحالية، ويعبّئ
 * workspace_id تلقائيًا عند الإنشاء. لو ما فيه مساحة عمل محددة بسياق الطلب الحالي
 * (أوامر console/jobs مثلًا) الـscope لا يفلتر شيء — بقصد، حتى تستمر الأوامر
 * المجدولة (مثل ExpireStoreReservations) تشتغل على كل الصفوف بدون تعديل.
 */
trait BelongsToWorkspace
{
    protected static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope('workspace', function (Builder $builder) {
            if ($id = CurrentWorkspace::id()) {
                $builder->where($builder->getModel()->getTable().'.workspace_id', $id);
            }
        });

        static::creating(function ($model) {
            if (! $model->workspace_id && $id = CurrentWorkspace::id()) {
                $model->workspace_id = $id;
            }
        });
    }
}
