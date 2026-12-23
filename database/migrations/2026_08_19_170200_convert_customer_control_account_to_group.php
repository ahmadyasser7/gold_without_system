<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * حساب "1203 كشف العملاء" كان حساب رقابة مشترك طرفي — يتحوّل هنا لمجموعة، بحيث كل عميل
 * جديد ياخذ حساب فرعي مستقل تحته (PartyAccountProvisioningService). القيود القديمة المرحّلة
 * فعليًا على 1203 (أو 1206 كما كانت تُرحّل سابقًا) تبقى كما هي بدون أي تعديل بأثر رجعي.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('accounting_accounts')->where('code', '1203')->update([
            'is_group' => true,
            'allow_manual_entries' => false,
        ]);
    }

    public function down(): void
    {
        DB::table('accounting_accounts')->where('code', '1203')->update([
            'is_group' => false,
            'allow_manual_entries' => true,
        ]);
    }
};
