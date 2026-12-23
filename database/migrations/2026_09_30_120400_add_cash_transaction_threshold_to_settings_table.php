<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * حد المعاملة النقدية — يبقى فارغًا افتراضيًا، قرار معتمد (تجاري لا
     * تقني): المستخدم يعبّئه يدويًا لاحقًا، لا رقم افتراضي مقترح بالكود.
     */
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->decimal('cash_transaction_threshold', 12, 2)->nullable()->after('tax_rate');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('cash_transaction_threshold');
        });
    }
};
