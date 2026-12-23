<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('direction', ['outbound_webhook', 'inbound_api'])->default('outbound_webhook');
            $table->string('event');
            $table->json('payload')->nullable();
            $table->enum('status', ['success', 'failed'])->default('success');
            $table->unsignedSmallInteger('response_code')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_sync_logs');
    }
};
