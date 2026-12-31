<?php

use Database\Seeders\PopularSaasSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** The 104 products added in 000400 went live before their icons (public/brand-logos) were bundled. */
    public function up(): void
    {
        PopularSaasSeeder::addMissingLogos();
    }

    public function down(): void
    {
        // Nothing to undo: the icons are ordinary listing data by now.
    }
};
