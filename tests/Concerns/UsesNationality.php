<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

trait UsesNationality
{
    /** أول دولة بجدول التصنيفات المشترك، تُنشأ عند الحاجة (الجدول عام وغير مرتبط بالشركة). */
    protected function nationalityId(): int
    {
        $existing = DB::table('country_risk_ratings')->where('country_code', 'SA')->value('id');

        return (int) ($existing ?: DB::table('country_risk_ratings')->insertGetId([
            'country_code' => 'SA', 'country_name_ar' => 'السعودية', 'country_name_en' => 'Saudi Arabia',
            'risk_level' => 'low', 'created_at' => now(), 'updated_at' => now(),
        ]));
    }
}
