<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Illuminate\Session\DatabaseSessionHandler يكتب دائمًا لعمود اسمه 'user_id' بالضبط
 * (غير قابل للتخصيص) — لازم يبقى بهذا الاسم حرفيًا حتى لو الموديل عندنا اسمه Account.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);

        if ($schema->hasColumn('sessions', 'account_id') && ! $schema->hasColumn('sessions', 'user_id')) {
            $schema->table('sessions', function (Blueprint $table) {
                $table->renameColumn('account_id', 'user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('sessions', function (Blueprint $table) {
            $table->renameColumn('user_id', 'account_id');
        });
    }
};
