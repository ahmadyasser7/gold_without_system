<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_journal_entries', function (Blueprint $table) {
            $table->boolean('is_imbalance_exception')->default(false)->after('status');
            $table->text('imbalance_exception_reason')->nullable()->after('is_imbalance_exception');
            $table->decimal('imbalance_exception_difference', 18, 2)->nullable()->after('imbalance_exception_reason');
            $table->unsignedBigInteger('imbalance_exception_approved_by_employee_id')->nullable()->after('imbalance_exception_difference');
            $table->dateTime('imbalance_exception_approved_at')->nullable()->after('imbalance_exception_approved_by_employee_id');

            $table->foreign('imbalance_exception_approved_by_employee_id', 'aje_imbalance_approved_by_fk')
                ->references('id')->on('employees')->nullOnDelete();
            $table->index('is_imbalance_exception', 'aje_imbalance_exception_idx');
        });
    }

    public function down(): void
    {
        Schema::table('accounting_journal_entries', function (Blueprint $table) {
            $table->dropForeign('aje_imbalance_approved_by_fk');
            $table->dropIndex('aje_imbalance_exception_idx');
            $table->dropColumn([
                'is_imbalance_exception',
                'imbalance_exception_reason',
                'imbalance_exception_difference',
                'imbalance_exception_approved_by_employee_id',
                'imbalance_exception_approved_at',
            ]);
        });
    }
};
