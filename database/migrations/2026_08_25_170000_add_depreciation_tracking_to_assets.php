<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('accumulated_depreciation_account_id')->nullable()->after('accounting_account_id')
                ->constrained('accounting_accounts')->restrictOnDelete();
            $table->foreignId('depreciation_expense_account_id')->nullable()->after('accumulated_depreciation_account_id')
                ->constrained('accounting_accounts')->restrictOnDelete();
            $table->decimal('residual_value', 12, 2)->default(0)->after('cost');
        });

        Schema::create('asset_depreciations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->date('depreciation_date');
            $table->unsignedSmallInteger('period_year');
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['draft', 'posted'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('accounting_journal_entries')->nullOnDelete();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('posted_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->timestamps();

            $table->index('workspace_id');
            $table->unique(['workspace_id', 'asset_id', 'period_year'], 'asset_depr_workspace_asset_year_unique');
            $table->index(['asset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_depreciations');

        Schema::table('assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('depreciation_expense_account_id');
            $table->dropConstrainedForeignId('accumulated_depreciation_account_id');
            $table->dropColumn('residual_value');
        });
    }
};
