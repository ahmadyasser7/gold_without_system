<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

class ActivityLogObserver
{
    private const IDENTIFIER_FIELDS = [
        'invoice_no', 'return_no', 'voucher_no', 'quotation_no', 'quote_no', 'sale_no', 'transfer_no',
        'payout_no', 'entry_no', 'stocktake_no', 'item_code', 'code', 'name', 'number', 'email',
    ];

    /**
     * حقول تتغيّر تلقائيًا كأثر جانبي لعمليات النظام (تدوير remember_token عند الدخول/الخروج مثلًا)
     * ولا تمثّل تعديلًا حقيقيًا يستحق تسجيله كعملية "تعديل" مستقلة.
     */
    private const IGNORED_FIELDS = ['updated_at', 'remember_token'];

    public function created(Model $model): void
    {
        ActivityLogger::log('created', $model, $this->describe('أنشأ', $model));
    }

    public function updated(Model $model): void
    {
        $changes = array_diff_key($model->getChanges(), array_flip(self::IGNORED_FIELDS));
        if (empty($changes)) {
            return;
        }

        ActivityLogger::log('updated', $model, $this->describe('عدّل', $model), [
            'changed' => array_keys($changes),
            'old' => array_intersect_key($model->getOriginal(), $changes),
            'new' => $changes,
        ]);
    }

    public function deleted(Model $model): void
    {
        ActivityLogger::log('deleted', $model, $this->describe('حذف', $model));
    }

    private function describe(string $verb, Model $model): string
    {
        $label = ActivityLog::MODEL_LABELS[get_class($model)] ?? class_basename($model);

        return "{$verb} {$label}: {$this->identify($model)}";
    }

    private function identify(Model $model): string
    {
        foreach (self::IDENTIFIER_FIELDS as $field) {
            if (! empty($model->getAttribute($field))) {
                return (string) $model->getAttribute($field);
            }
        }

        return '#'.$model->getKey();
    }
}
