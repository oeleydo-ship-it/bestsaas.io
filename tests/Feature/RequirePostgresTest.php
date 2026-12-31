<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('stops migrations on another database before creating any app table', function () {
    config(['database.connections.wrong' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);

    expect(fn () => Artisan::call('migrate', ['--database' => 'wrong', '--force' => true]))
        ->toThrow(RuntimeException::class, 'BestSaaS needs PostgreSQL');
    expect(Schema::connection('wrong')->hasTable('users'))->toBeFalse();

    DB::purge('wrong');
});
