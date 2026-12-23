<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ربط مباشر بين القطعة والعميل صاحبها بدون سند عرض: للقطع القديمة التي سبقت الأرصدة الافتتاحية
 * وتُسجَّل للتوثيق فقط (لا قيود ولا حركة مخزون أو صندوق). nullable، ولا قيد خارجي حتى لا تتأثر
 * عمليات حذف/دمج العملاء الحالية.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jewelry_items', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable()->after('warehouse_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('jewelry_items', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropColumn('customer_id');
        });
    }
};
