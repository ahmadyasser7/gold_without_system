<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_journal_entries', function (Blueprint $table) {
            $table->enum('status', ['draft', 'posted', 'canceled'])->default('draft')->change();
            $table->text('cancellation_reason')->nullable()->after('posted_at');
            $table->foreignId('canceled_by_employee_id')->nullable()->after('cancellation_reason')
                ->constrained('employees')->nullOnDelete();
            $table->dateTime('canceled_at')->nullable()->after('canceled_by_employee_id');
        });
    }

    public function down(): void
    {
        DB::table('accounting_journal_entries')->where('status', 'canceled')->update([
            'status' => 'draft',
        ]);

        Schema::table('accounting_journal_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('canceled_by_employee_id');
            $table->dropColumn(['cancellation_reason', 'canceled_at']);
            $table->enum('status', ['draft', 'posted'])->default('draft')->change();
        });
    }
};
