<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CentralMigrationsIdempotencyTest extends TestCase
{
    public function test_central_migrations_accept_existing_shared_tables(): void
    {
        config()->set('database.connections.central.database', ':memory:');
        DB::purge('central');

        $schema = Schema::connection('central');
        $schema->create('password_reset_tokens', fn (Blueprint $table) => $table->string('email')->primary());
        $schema->create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable();
        });
        $schema->create('cache', fn (Blueprint $table) => $table->string('key')->primary());
        $schema->create('cache_locks', fn (Blueprint $table) => $table->string('key')->primary());
        $schema->create('jobs', fn (Blueprint $table) => $table->id());
        $schema->create('job_batches', fn (Blueprint $table) => $table->string('id')->primary());
        $schema->create('failed_jobs', fn (Blueprint $table) => $table->id());
        $schema->create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('db_database');
            $table->string('db_host')->nullable();
            $table->string('db_port')->nullable();
            $table->string('db_username')->nullable();
            $table->string('db_password')->nullable();
        });

        foreach ([
            '2026_08_19_200002_create_central_sessions_table.php',
            '2026_08_19_200003_create_central_cache_table.php',
            '2026_08_19_200004_create_central_jobs_table.php',
            '2026_08_20_010000_rename_account_id_to_user_id_on_sessions.php',
            '2026_08_23_090004_drop_connection_fields_from_workspaces_table.php',
        ] as $migrationFile) {
            (require database_path('migrations/central/'.$migrationFile))->up();
        }

        $this->assertTrue($schema->hasColumn('sessions', 'user_id'));
        $this->assertFalse($schema->hasColumn('sessions', 'account_id'));
        $this->assertFalse($schema->hasColumn('workspaces', 'db_database'));
        $this->assertFalse($schema->hasColumn('workspaces', 'db_password'));
    }
}
