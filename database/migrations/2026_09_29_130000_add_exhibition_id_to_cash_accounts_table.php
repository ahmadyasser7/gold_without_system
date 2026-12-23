<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * يمدّد جدول cash_accounts بعمود exhibition_id — صندوق نقدية خاص بمعرض يصير مجرد صف عادي
 * بنفس الجدول، فيشتغل تلقائيًا مع كل الخدمات الموجودة (ExhibitionSalePostingService،
 * ExhibitionExpenseService، سندات القبض/الصرف، التحويل بين صناديق) بدون أي تعديل على
 * منطقها الداخلي. restrictOnDelete لأن حذف المعرض لا يجب أن يترك صندوقًا يتيمًا.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_accounts', function (Blueprint $table) {
            $table->foreignId('exhibition_id')->nullable()->after('id')->constrained('exhibitions')->restrictOnDelete();
            $table->index('exhibition_id');
        });
    }

    public function down(): void
    {
        Schema::table('cash_accounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exhibition_id');
        });
    }
};
