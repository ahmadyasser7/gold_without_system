<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibition_customers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('exhibition_id')->constrained('exhibitions')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'exhibition_id']);
        });

        Schema::table('exhibitions', function (Blueprint $table) {
            $table->foreignId('customer_receivable_account_id')->nullable()->after('external_supplier_payable_account_id')->constrained('accounting_accounts')->nullOnDelete();
        });

        Schema::table('exhibition_sales', function (Blueprint $table) {
            $table->foreignId('exhibition_customer_id')->nullable()->after('customer_id')->constrained('exhibition_customers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exhibition_sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exhibition_customer_id');
        });

        Schema::table('exhibitions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_receivable_account_id');
        });

        Schema::dropIfExists('exhibition_customers');
    }
};
