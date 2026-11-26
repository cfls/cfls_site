<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `url` was added to video_themes_cloudinary by hand, never by a migration,
     * so only databases built from migrations (the test database) lack it.
     * No-op wherever the column already exists (local, production).
     */
    public function up(): void
    {
        if (Schema::hasColumn('video_themes_cloudinary', 'url')) {
            return;
        }

        Schema::table('video_themes_cloudinary', function (Blueprint $table) {
            $table->string('url', 500)->nullable();
        });
    }

    /**
     * Intentionally empty: on production the column predates this migration
     * and holds every video URL, so a rollback must never drop it.
     */
    public function down(): void
    {
        //
    }
};
