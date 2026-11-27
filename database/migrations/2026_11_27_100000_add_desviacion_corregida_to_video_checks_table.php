<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Deviation expected after tools/encuadre/recadrer.py applied a crop.
     * Additive: desviacion keeps the original measurement.
     */
    public function up(): void
    {
        Schema::table('video_checks', function (Blueprint $table) {
            if (! Schema::hasColumn('video_checks', 'desviacion_corregida')) {
                $table->float('desviacion_corregida')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('video_checks', function (Blueprint $table) {
            $table->dropColumn('desviacion_corregida');
        });
    }
};
