<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // طريقة الدفع المقصودة للعرض (cash / card / transfer): إلزامية عند الإنشاء، وتنتقل للفاتورة عند التحويل وتظهر بالطباعة.
        Schema::table('price_quotes', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('price_quotes', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });
    }
};
