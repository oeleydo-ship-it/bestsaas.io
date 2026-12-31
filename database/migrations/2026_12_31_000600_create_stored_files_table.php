<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /** Images of listings, the blog and the forum on servers without object storage (App\Support\Storage\DatabaseFilesystem). */
    public function up(): void
    {
        Schema::create('stored_files', function (Blueprint $table) {
            $table->string('path')->primary();
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->binary('contents');
            $table->timestampTz('updated_at');
        });

        if (config('screenshots.disk') !== 'database') {
            return;
        }
        // Until now these servers used the local disk: bring along whatever this machine still has.
        $local = Storage::disk('local');
        foreach (['submissions', 'products', 'blog', 'forum'] as $directory) {
            foreach ($local->allFiles($directory) as $path) {
                if ($local->size($path) <= 20 * 1024 * 1024) {
                    Storage::disk('database')->put($path, (string) $local->get($path));
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stored_files');
    }
};
