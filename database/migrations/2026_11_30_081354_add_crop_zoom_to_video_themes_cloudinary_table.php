<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Zoom-out for custom framings, in percent of the full-height 5:4 crop.
     * Already-adjusted videos move to 115 % and drop their X/Y: Cloudinary
     * ignored those offsets until now, so applying them would shift signers
     * off-centre. Touching updated_at makes LSFBGo re-sync the new framing.
     */
    public function up(): void
    {
        Schema::table('video_themes_cloudinary', function (Blueprint $table) {
            if (! Schema::hasColumn('video_themes_cloudinary', 'crop_zoom')) {
                $table->unsignedSmallInteger('crop_zoom')->default(115);
            }
        });

        DB::table('video_themes_cloudinary')
            ->where('custom_crop', true)
            ->update(['crop_zoom' => 115, 'crop_x' => 0, 'crop_y' => 0, 'updated_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('video_themes_cloudinary', function (Blueprint $table) {
            $table->dropColumn('crop_zoom');
        });
    }
};
