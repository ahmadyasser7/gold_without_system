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
        Schema::create('opening_entry_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opening_entry_id')->constrained('opening_entries')->cascadeOnDelete();
            // سيُربط بجدول accounting_accounts عند بناء قسم الحسابات (لا يوجد FK حاليًا لأن الجدول غير موجود بعد)
            $table->unsignedBigInteger('accounting_account_id')->nullable();
            $table->enum('party_type', ['customer', 'supplier']);
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->cascadeOnDelete();
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opening_entry_lines');
    }
};
