<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $addArchivedAt = ! Schema::connection('central')->hasColumn('workspaces', 'archived_at');
        $addPurgeAfter = ! Schema::connection('central')->hasColumn('workspaces', 'purge_after');

        if ($addArchivedAt) {
            Schema::connection('central')->table('workspaces', fn (Blueprint $table) => $table->timestamp('archived_at')->nullable()->after('is_active'));
        }

        if ($addPurgeAfter) {
            Schema::connection('central')->table('workspaces', fn (Blueprint $table) => $table->timestamp('purge_after')->nullable()->index()->after('archived_at'));
        }
    }

    public function down(): void
    {
        if (Schema::connection('central')->hasColumn('workspaces', 'purge_after')) {
            Schema::connection('central')->table('workspaces', function (Blueprint $table) {
                $table->dropIndex(['purge_after']);
                $table->dropColumn('purge_after');
            });
        }

        if (Schema::connection('central')->hasColumn('workspaces', 'archived_at')) {
            Schema::connection('central')->table('workspaces', fn (Blueprint $table) => $table->dropColumn('archived_at'));
        }
    }
};
