<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_edit_requests', function (Blueprint $table) {
            // The live values when the change was proposed: shown as "before", and compared again on approval.
            $table->json('before')->nullable();
            $table->string('reason', 500)->nullable();
        });

        // What a person saw when they opened a link. Nothing is fetched automatically.
        Schema::create('product_link_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('url', 2048);
            $table->boolean('works');
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
            $table->index(['product_id', 'id']);
        });

        // Pairs a person has looked at and found to be different products.
        Schema::create('product_duplicate_dismissals', function (Blueprint $table) {
            $table->foreignId('product_a_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_b_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('dismissed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
            $table->primary(['product_a_id', 'product_b_id']);
        });
        DB::statement('ALTER TABLE product_duplicate_dismissals ADD CONSTRAINT dismissals_pair_order CHECK (product_a_id < product_b_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_duplicate_dismissals');
        Schema::dropIfExists('product_link_checks');
        Schema::table('product_edit_requests', fn (Blueprint $table) => $table->dropColumn(['before', 'reason']));
    }
};
