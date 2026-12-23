<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * سجلات المزامنة الموجودة من قبل إضافة عمود jewelry_item_id (الميجريشن السابقة) ما فيها
     * الربط أصلًا — رقم القطعة موجود بس داخل payload JSON. بدون هذا التعبية، كل قطعة تمت
     * مزامنتها بنجاح قبل اليوم تظهر "قيد التقدم" غلط بتاب "منتجات المتجر" لأنها بلا سجل مرتبط.
     */
    public function up(): void
    {
        DB::table('store_sync_logs')
            ->whereNull('jewelry_item_id')
            ->orderBy('id')
            ->chunkById(500, function ($logs) {
                foreach ($logs as $log) {
                    $payload = json_decode((string) $log->payload, true);
                    $itemId = $payload['id'] ?? null;

                    if (! $itemId) {
                        continue;
                    }

                    $itemExists = DB::table('jewelry_items')->where('id', $itemId)->exists();
                    if (! $itemExists) {
                        continue;
                    }

                    DB::table('store_sync_logs')->where('id', $log->id)->update(['jewelry_item_id' => $itemId]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // لا تراجع لتعبية بيانات — الحقل نفسه يُحذف برجوع الميجريشن السابقة (add_jewelry_item_id_to_store_sync_logs_table)
    }
};
