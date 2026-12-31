<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Structured list prices with their source. products.starting_price stays as free text and is never calculated with. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('plan', 120);
            $table->string('kind', 20);
            $table->string('interval', 10)->nullable();
            // Smallest currency unit; per seat when kind is per_seat. Null means the price is not known.
            $table->unsignedInteger('amount_minor')->nullable();
            $table->char('currency', 3)->nullable();
            $table->unsignedInteger('min_seats')->nullable();
            $table->unsignedInteger('max_seats')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->date('checked_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['product_id', 'sort_order']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE product_pricing_rules
                ADD CONSTRAINT pricing_rules_kind CHECK (kind IN ('free', 'flat', 'per_seat', 'custom')),
                ADD CONSTRAINT pricing_rules_interval CHECK ("interval" IN ('month', 'year')),
                ADD CONSTRAINT pricing_rules_amount CHECK (amount_minor IS NULL OR (amount_minor > 0 AND kind IN ('flat', 'per_seat'))),
                ADD CONSTRAINT pricing_rules_currency CHECK (currency ~ '^[A-Z]{3}$'),
                ADD CONSTRAINT pricing_rules_seats CHECK (min_seats >= 1 AND max_seats >= COALESCE(min_seats, 1))
            SQL);
        DB::statement('CREATE UNIQUE INDEX pricing_rules_plan_unique ON product_pricing_rules (product_id, lower(plan), COALESCE("interval", \'\'))');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_pricing_rules');
    }
};
