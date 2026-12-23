<?php

use Illuminate\Database\Migrations\Migration;

// حسابات المعارض صارت تُزرع من AccountingAccountSeeder مباشرة (بأكواد 6120/612001-612013/2106)
// بدل هذه الـ migration، لتفادي تعارض بين ما تنشئه الـ migration وما ينشئه السييدر.
return new class extends Migration
{
    public function up(): void {}

    public function down(): void {}
};
