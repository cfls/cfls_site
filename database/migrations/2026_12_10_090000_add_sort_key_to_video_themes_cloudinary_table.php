<?php

use App\Support\FrenchSort;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Clave de orden alfabético francés (ver App\Support\FrenchSort): MySQL
     * ordena el diccionario paginado por ella. El título no se modifica.
     */
    public function up(): void
    {
        Schema::table('video_themes_cloudinary', function (Blueprint $table) {
            $table->binary('sort_key', length: FrenchSort::KEY_LENGTH)->nullable()->after('title')->index();
        });

        DB::table('video_themes_cloudinary')->select('id', 'title')->orderBy('id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('video_themes_cloudinary')
                        ->where('id', $row->id)
                        ->update(['sort_key' => FrenchSort::key($row->title)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('video_themes_cloudinary', function (Blueprint $table) {
            $table->dropColumn('sort_key');
        });
    }
};
