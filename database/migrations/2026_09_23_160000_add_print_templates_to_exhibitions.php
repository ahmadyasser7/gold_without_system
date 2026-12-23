<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exhibitions', function (Blueprint $table) {
            $table->foreignId('sale_template_id')->nullable()->after('customer_receivable_account_id')->constrained('print_templates')->nullOnDelete();
            $table->foreignId('return_template_id')->nullable()->after('sale_template_id')->constrained('print_templates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exhibitions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sale_template_id');
            $table->dropConstrainedForeignId('return_template_id');
        });
    }
};
