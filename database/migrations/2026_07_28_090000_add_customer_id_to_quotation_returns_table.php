<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotation_returns', function (Blueprint $table) {
            if (! Schema::hasColumn('quotation_returns', 'customer_id')) {
                $table->foreignId('customer_id')->nullable()->after('return_no')->constrained('customers')->restrictOnDelete();
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE quotation_returns MODIFY quotation_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        Schema::table('quotation_returns', function (Blueprint $table) {
            if (Schema::hasColumn('quotation_returns', 'customer_id')) {
                $table->dropConstrainedForeignId('customer_id');
            }
        });
    }
};
