<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * بيانات قوائم العقوبات الخام (UN/OFAC) — بيانات مرجعية مشتركة بين كل
 * الشركات (بدون BelongsToWorkspace عمدًا). تُعبَّأ عبر أمر `sanctions:import`
 * (المرحلة 5 من ميزة "سجل مخاطر العميل" — راجع customer_risk_record_design_approved.md).
 */
class SanctionsListEntry extends Model
{
    protected $fillable = [
        'source',
        'source_ref',
        'name',
        'name_normalized',
        'aliases',
        'list_type',
        'raw_data',
        'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'aliases' => 'array',
            'raw_data' => 'array',
            'imported_at' => 'datetime',
        ];
    }

    /**
     * يُطبَّع الاسم (حروف كبيرة، بدون علامات ترقيم، مسافات مفردة) — يُستخدم عند الاستيراد
     * (sanctions:import) لتعبئة name_normalized وأيضًا عند الفحص (SanctionsScreeningService)
     * حتى تُطابق نفس القاعدة تمامًا على الطرفين (المُخزَّن والمُدخَل).
     */
    public static function normalizeName(string $name): string
    {
        $name = mb_strtoupper(trim($name), 'UTF-8');
        $name = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $name) ?? $name;
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return trim($name);
    }
}
