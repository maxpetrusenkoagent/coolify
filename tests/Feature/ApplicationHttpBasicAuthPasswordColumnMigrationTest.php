<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('http basic auth password column is widened to text by its migration', function () {
    // The repo's default test connection is SQLite :memory: backed by the
    // pre-generated schema file, which does not enforce varchar lengths and
    // already declares this column as TEXT. To actually guard the production
    // migration (issue #9643), run it against a scratch database and assert
    // the resulting declared column type.
    $connection = 'migration_scratch';
    config()->set("database.connections.{$connection}", [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]);

    Schema::connection($connection)->create('applications', function ($table) {
        $table->id();
        // Mirrors the original column definition from
        // 2025_04_17_110026_add_application_http_basic_auth_fields.php.
        $table->string('http_basic_auth_password')->nullable();
    });

    Artisan::call('migrate', [
        '--database' => $connection,
        '--path' => 'database/migrations/2026_09_02_000000_change_http_basic_auth_password_to_text_on_applications_table.php',
        '--force' => true,
    ]);

    $columns = DB::connection($connection)->select('PRAGMA table_info(applications)');
    $passwordColumn = collect($columns)->firstWhere('name', 'http_basic_auth_password');

    expect($passwordColumn)->not->toBeNull()
        ->and(strtolower($passwordColumn->type))->toBe('text');

    // down() must revert the widening, not silently no-op.
    Artisan::call('migrate:rollback', [
        '--database' => $connection,
        '--step' => 1,
        '--force' => true,
    ]);

    $columns = DB::connection($connection)->select('PRAGMA table_info(applications)');
    $passwordColumn = collect($columns)->firstWhere('name', 'http_basic_auth_password');

    expect(strtolower($passwordColumn->type))->toBe('varchar');
});
