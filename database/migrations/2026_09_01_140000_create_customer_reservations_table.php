<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_reservations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('reservation_no');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('walk_in_name')->nullable();
            $table->string('walk_in_phone', 30)->nullable();
            $table->foreignId('jewelry_item_id')->constrained('jewelry_items')->restrictOnDelete();
            $table->enum('status', ['active', 'partially_refunded', 'purchased', 'refunded', 'canceled'])->default('active');
            $table->decimal('agreed_price', 12, 2);
            $table->decimal('deposit_amount', 12, 2);
            $table->decimal('deposit_applied', 12, 2)->default(0);
            $table->decimal('deposit_refunded', 12, 2)->default(0);
            $table->boolean('refundable')->default(true);
            $table->dateTime('expires_at');
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->enum('payment_method', ['cash', 'transfer', 'card'])->default('cash');
            $table->foreignId('receipt_voucher_id')->nullable()->unique()->constrained('receipt_vouchers')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->index('workspace_id');
            $table->unique(['workspace_id', 'reservation_no']);
            $table->index(['workspace_id', 'status', 'expires_at']);
        });

        Schema::create('customer_reservation_refunds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('customer_reservation_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->enum('method', ['cash', 'transfer', 'card'])->default('cash');
            $table->string('reason', 500)->nullable();
            $table->foreignId('payment_voucher_id')->unique()->constrained('payment_vouchers')->restrictOnDelete();
            $table->foreignId('refunded_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->dateTime('refunded_at');
            $table->timestamps();

            $table->index('workspace_id');
        });

        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->foreignId('customer_reservation_id')->nullable()->after('source_id')->constrained()->nullOnDelete();
            $table->decimal('deposit_applied', 12, 2)->default(0)->after('total');
            $table->index('customer_reservation_id');
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_reservation_id');
            $table->dropColumn('deposit_applied');
        });
        Schema::dropIfExists('customer_reservation_refunds');
        Schema::dropIfExists('customer_reservations');
    }
};
