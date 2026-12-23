<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('name');
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->decimal('area', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('workspace_id');
        });

        Schema::create('shop_branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 10)->default('owned'); // owned | rented
            $table->decimal('area', 10, 2)->nullable();
            // مستطيل الفرع على لوحة الرسم (وحدات رسم، لا أمتار)
            $table->unsignedSmallInteger('x')->default(0);
            $table->unsignedSmallInteger('y')->default(0);
            $table->unsignedSmallInteger('w')->default(100);
            $table->unsignedSmallInteger('h')->default(100);
            // مساحة العمل المرتبطة (اختياري، للمملوك) — في القاعدة المركزية فلا مفتاح أجنبي
            $table->unsignedBigInteger('linked_workspace_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('workspace_id');
            $table->index(['shop_id', 'type']);
        });

        Schema::create('shop_leases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('shop_branch_id')->constrained('shop_branches')->cascadeOnDelete();
            $table->string('tenant_name');
            $table->string('tenant_phone', 40)->nullable();
            $table->decimal('monthly_rent', 12, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedTinyInteger('due_day')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('workspace_id');
        });

        Schema::create('shop_lease_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('shop_lease_id')->constrained('shop_leases')->cascadeOnDelete();
            $table->date('due_date');
            $table->decimal('amount', 12, 2);
            $table->date('paid_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index('workspace_id');
            $table->index(['shop_lease_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_lease_payments');
        Schema::dropIfExists('shop_leases');
        Schema::dropIfExists('shop_branches');
        Schema::dropIfExists('shops');
    }
};
