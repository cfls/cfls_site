<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Size of the original video on Cloudinary, filled by videos:auto-center.
     * Null means 1920×1080, the size of nearly every video.
     */
    public function up(): void
    {
        Schema::table('video_themes_cloudinary', function (Blueprint $table) {
            if (! Schema::hasColumn('video_themes_cloudinary', 'source_width')) {
                $table->unsignedSmallInteger('source_width')->nullable();
            }

            if (! Schema::hasColumn('video_themes_cloudinary', 'source_height')) {
                $table->unsignedSmallInteger('source_height')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('video_themes_cloudinary', function (Blueprint $table) {
            $table->dropColumn(['source_width', 'source_height']);
        });
    }
};
