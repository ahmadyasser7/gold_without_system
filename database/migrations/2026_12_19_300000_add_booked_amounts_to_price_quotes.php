<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // المبلغ المسجَّل حاليًا بقيود العروض (ذمم عروض الأسعار): يُحدَّث بقيود فروق عند كل بيع/مرتجع/حذف.
        Schema::table('price_quotes', function (Blueprint $table) {
            $table->decimal('booked_subtotal', 14, 2)->default(0)->after('total');
            $table->decimal('booked_tax', 14, 2)->default(0)->after('booked_subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('price_quotes', function (Blueprint $table) {
            $table->dropColumn(['booked_subtotal', 'booked_tax']);
        });
    }
};
