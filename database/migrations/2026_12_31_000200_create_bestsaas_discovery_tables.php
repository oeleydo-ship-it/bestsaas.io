<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One checked answer per product and need (config/needs.php). No row means "not known".
        Schema::create('product_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40);
            $table->boolean('supported');
            $table->string('note', 160)->nullable();
            $table->string('source_url', 2048);
            $table->date('checked_at');
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['product_id', 'key']);
            $table->index(['key', 'supported']);
        });

        // Reviewed comparisons. Only published ones are offered to search engines.
        Schema::create('comparisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_a_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_b_id')->constrained('products')->cascadeOnDelete();
            $table->text('summary');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['product_a_id', 'product_b_id']);
        });
        // Lowest id first, so a pair can exist only once.
        DB::statement('ALTER TABLE comparisons ADD CONSTRAINT comparisons_pair_order CHECK (product_a_id < product_b_id)');

        Schema::table('product_alternatives', function (Blueprint $table) {
            $table->string('reason', 300)->nullable();
        });

        // What our editors think, kept apart from facts: {best_for, pros[], cons[], faq[{question, answer}], reviewed_at}.
        Schema::table('products', function (Blueprint $table) {
            $table->jsonb('editorial')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('editorial'));
        Schema::table('product_alternatives', fn (Blueprint $table) => $table->dropColumn('reason'));
        Schema::dropIfExists('comparisons');
        Schema::dropIfExists('product_facts');
    }
};
