<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** نوع مساحة فرعية ثالث: «وزن بدون مخزون» — بيع بالوزن دون مشتريات ولا رصيد. */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->enum('sub_kind', ['pieces', 'weight', 'weight_no_stock'])->default('pieces')->change();
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->enum('sub_kind', ['pieces', 'weight'])->default('pieces')->change();
        });
    }
};
