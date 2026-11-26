<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-video framing adjustment. Additive only: existing rows keep
     * custom_crop = false, so their URLs and transformations are unchanged.
     * No after(): appending keeps the MySQL 8 ALTER instant.
     */
    public function up(): void
    {
        Schema::table('video_themes_cloudinary', function (Blueprint $table) {
            if (! Schema::hasColumn('video_themes_cloudinary', 'custom_crop')) {
                $table->boolean('custom_crop')->default(false);
            }

            if (! Schema::hasColumn('video_themes_cloudinary', 'crop_x')) {
                $table->smallInteger('crop_x')->default(0);
            }

            if (! Schema::hasColumn('video_themes_cloudinary', 'crop_y')) {
                $table->smallInteger('crop_y')->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('video_themes_cloudinary', function (Blueprint $table) {
            $table->dropColumn(['custom_crop', 'crop_x', 'crop_y']);
        });
    }
};
