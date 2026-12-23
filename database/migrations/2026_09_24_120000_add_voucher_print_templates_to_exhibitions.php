<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exhibitions', function (Blueprint $table) {
            $table->foreignId('transfer_voucher_template_id')->nullable()->after('return_template_id')->constrained('print_templates')->nullOnDelete();
            $table->foreignId('transfer_voucher_illustrated_template_id')->nullable()->after('transfer_voucher_template_id')->constrained('print_templates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exhibitions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('transfer_voucher_template_id');
            $table->dropConstrainedForeignId('transfer_voucher_illustrated_template_id');
        });
    }
};
