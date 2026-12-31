<?php

namespace App\Support;

use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;

/**
 * The schema and many queries use PostgreSQL features (partial indexes, ON CONFLICT, RETURNING, advisory locks).
 * Stops a deployment on another database before its first table, instead of halfway through with a syntax error.
 */
final class RequirePostgres
{
    public static function register(): void
    {
        Event::listen(MigrationsStarted::class, fn () => self::check(DB::connection()->getDriverName()));
    }

    public static function check(string $driver): void
    {
        if ($driver !== 'pgsql') {
            throw new RuntimeException("BestSaaS needs PostgreSQL, but this environment is set to use \"{$driver}\". "
                .'Create a PostgreSQL database, set DB_CONNECTION=pgsql, DB_PORT=5432 and the other DB_* values, '
                .'run "php artisan config:clear" and then migrate again. See docs/bestsaas/DEPLOYMENT.md.');
        }
    }
}
