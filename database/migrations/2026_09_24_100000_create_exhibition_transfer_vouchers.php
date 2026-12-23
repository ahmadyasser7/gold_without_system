<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibition_transfer_vouchers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('exhibition_id')->constrained('exhibitions')->restrictOnDelete();
            $table->string('voucher_type', 20)->default('transfer');
            $table->string('voucher_no');
            $table->date('voucher_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workspace_id', 'voucher_no']);
            $table->index(['workspace_id', 'exhibition_id']);
        });

        Schema::create('exhibition_transfer_voucher_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('exhibition_transfer_voucher_id');
            $table->unsignedBigInteger('exhibition_product_id');
            $table->decimal('exhibition_price', 12, 2)->default(0);
            $table->decimal('declared_value', 12, 2)->nullable();
            $table->timestamps();

            $table->foreign('exhibition_transfer_voucher_id', 'etvi_voucher_fk')
                ->references('id')->on('exhibition_transfer_vouchers')->cascadeOnDelete();
            $table->foreign('exhibition_product_id', 'etvi_product_fk')
                ->references('id')->on('exhibition_products')->restrictOnDelete();
        });

        Schema::table('exhibition_products', function (Blueprint $table) {
            $table->unsignedBigInteger('transfer_voucher_id')->nullable()->after('exhibition_id');
            $table->foreign('transfer_voucher_id', 'ep_transfer_voucher_fk')
                ->references('id')->on('exhibition_transfer_vouchers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('exhibition_products', function (Blueprint $table) {
            $table->dropForeign('ep_transfer_voucher_fk');
            $table->dropColumn('transfer_voucher_id');
        });

        Schema::dropIfExists('exhibition_transfer_voucher_items');
        Schema::dropIfExists('exhibition_transfer_vouchers');
    }
};
