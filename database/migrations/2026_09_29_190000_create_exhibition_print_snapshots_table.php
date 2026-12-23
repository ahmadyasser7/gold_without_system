<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نسخ طباعة معتمدة "مجمَّدة" لسندات نقل/جرد/مرتجع المعرض — append-only مثل
 * exhibition_product_price_logs (بدون updated_at بقصد). عمود snapshot يحوي كل
 * شيء دفعة وحدة: بيانات الترويسة الملتقطة من المتصفح لحظة الاعتماد، بيانات السند،
 * الأسطر المحسوبة سيرفريًا وقتها، الإجماليات، وconfig القالب البصري الكامل —
 * يعني الشكل والمحتوى يتجمّدان معًا (قرار معماري مؤكد من المستخدم، المرحلة 3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibition_print_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('exhibition_id')->constrained('exhibitions')->restrictOnDelete();
            $table->foreignId('exhibition_transfer_voucher_id')->constrained('exhibition_transfer_vouchers', 'id', 'eps_transfer_voucher_id_foreign')->restrictOnDelete();
            $table->enum('type', ['plain', 'illustrated']);
            $table->json('snapshot');
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['workspace_id', 'exhibition_transfer_voucher_id', 'type', 'created_at'], 'eps_workspace_voucher_type_created_idx');
            $table->index('exhibition_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibition_print_snapshots');
    }
};
