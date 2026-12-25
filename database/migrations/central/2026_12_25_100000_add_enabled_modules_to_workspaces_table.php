<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** وحدات مساحة العمل: تجاوزات تفعيل/إطفاء الوحدات الإضافية فوق افتراضي النوع (JSON: {وحدة: true|false}). null = افتراضي النوع. */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        if (Schema::connection('central')->hasColumn('workspaces', 'enabled_modules')) {
            return;
        }

        Schema::connection('central')->table('workspaces', function (Blueprint $table) {
            $table->json('enabled_modules')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('workspaces', function (Blueprint $table) {
            $table->dropColumn('enabled_modules');
        });
    }
};
