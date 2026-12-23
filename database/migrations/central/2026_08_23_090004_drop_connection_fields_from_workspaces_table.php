<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * حقول اتصال قاعدة بيانات الشركة المنفصلة (db_database, db_host...) صارت بلا معنى
 * بعد إلغاء التبديل الديناميكي لاتصال workspace — كل الشركات تتشارك قاعدة واحدة
 * وتُعزَل بعمود workspace_id بجداولها التشغيلية بدل قاعدة منفصلة لكل شركة.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);
        $columns = array_values(array_filter(
            ['db_database', 'db_host', 'db_port', 'db_username', 'db_password'],
            fn (string $column) => $schema->hasColumn('workspaces', $column),
        ));

        if ($columns !== []) {
            $schema->table('workspaces', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->string('db_database')->default('');
            $table->string('db_host')->nullable();
            $table->string('db_port')->nullable();
            $table->string('db_username')->nullable();
            $table->string('db_password')->nullable();
        });
    }
};
