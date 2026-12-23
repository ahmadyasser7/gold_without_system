<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('opening_entry_lines', function (Blueprint $table) {
            $table->foreign('accounting_account_id')->references('id')->on('accounting_accounts')->restrictOnDelete();
        });

        Schema::table('opening_entries', function (Blueprint $table) {
            $table->foreignId('journal_entry_id')->nullable()->unique()->after('status')
                ->constrained('accounting_journal_entries')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('opening_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('journal_entry_id');
        });

        Schema::table('opening_entry_lines', function (Blueprint $table) {
            $table->dropForeign(['accounting_account_id']);
        });
    }
};
