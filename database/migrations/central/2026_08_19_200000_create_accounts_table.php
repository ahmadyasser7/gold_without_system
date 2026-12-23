<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تُشغَّل على اتصال 'central' حصرًا (php artisan migrate --database=central
 * --path=database/migrations/central) — هوية الدخول الشخصية، منفصلة عن Employee
 * (اللي يبقى لكل شركة على حدة). راجع warm-honking-pelican.md لسياق القرار.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
