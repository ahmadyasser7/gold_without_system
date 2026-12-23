<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** الوضع الافتراضي للضريبة عند إنشاء فاتورة بيع (none / exclusive / inclusive)؛ null = غير شامل (exclusive) كما كان. */
    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'sales_default_tax_mode')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->string('sales_default_tax_mode', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('settings', 'sales_default_tax_mode')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('sales_default_tax_mode');
            });
        }
    }
};
