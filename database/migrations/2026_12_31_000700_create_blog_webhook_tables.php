<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Articles sent in by a writing tool (docs/BLOG_WEBHOOK.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_webhook_connections', function (Blueprint $table) {
            $table->id();
            $table->boolean('singleton')->default(true)->unique();
            $table->boolean('enabled')->default(true);
            $table->boolean('always_draft')->default(false);
            $table->string('token_hash', 64)->nullable(); // SHA-256; the token itself is shown once and never stored
            $table->string('token_hint', 8)->nullable();
            $table->timestamp('token_created_at')->nullable();
            $table->timestamp('last_rejected_at')->nullable();
            $table->timestamps();
        });

        Schema::create('blog_webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('result', 20); // created | updated | test | refused
            $table->string('title', 240)->nullable();
            $table->string('message', 500)->nullable();
            $table->json('fields')->nullable(); // names of the fields received, never their values
            $table->foreignId('blog_post_id')->nullable()->constrained('blog_posts')->nullOnDelete();
            $table->timestamp('created_at');
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            // The sender's id: sending the same article again updates it instead of adding a second one.
            $table->string('webhook_external_id', 191)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('blog_posts', fn (Blueprint $table) => $table->dropColumn('webhook_external_id'));
        Schema::dropIfExists('blog_webhook_deliveries');
        Schema::dropIfExists('blog_webhook_connections');
    }
};
