<?php

namespace App\Console\Commands;

use App\Models\VideoTheme;
use App\Support\FrenchSort;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FixVideoTitleSeparators extends Command
{
    use ConfirmableTrait;

    protected $signature = 'videos:fix-title-separators
                            {--dry-run : Muestra los cambios sin guardarlos}
                            {--force : Ejecuta en producción sin pedir confirmación}';

    protected $description = 'Unifica el separador de sinónimos en los títulos de vídeos ("Canapé - Divan" → "Canapé / Divan")';

    /** Títulos con guion sin espacios que también son pares de sinónimos. */
    private const EXACT = [
        'Épouse-femme' => 'Épouse / femme',
        'Époux-mari'   => 'Époux / mari',
    ];

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        if (! $dryRun && ! $this->confirmToProceed()) {
            return 1;
        }

        // Tabla principal: save() del modelo recalcula sort_key.
        $total = 0;
        foreach ($this->candidates(VideoTheme::query())->get() as $video) {
            $new = $this->fix($video->title);
            $this->line("[video_themes_cloudinary] {$video->id}: {$video->title} → {$new}");

            if (! $dryRun) {
                $video->title = $new;
                $video->save();
            }
            $total++;
        }

        // Tabla _version: si existe, para que videos:migrate-themes-version no revierta los títulos.
        $version = 'video_themes_cloudinary_version';
        if (Schema::hasTable($version)) {
            $hasSortKey = Schema::hasColumn($version, 'sort_key');

            foreach ($this->candidates(DB::table($version))->get(['id', 'title']) as $row) {
                $new = $this->fix($row->title);
                $this->line("[{$version}] {$row->id}: {$row->title} → {$new}");

                if (! $dryRun) {
                    $data = ['title' => $new];
                    if ($hasSortKey) {
                        $data['sort_key'] = FrenchSort::key($new);
                    }
                    DB::table($version)->where('id', $row->id)->update($data);
                }
                $total++;
            }
        }

        $this->info(($dryRun ? 'Dry run: ' : '') . "{$total} títulos " . ($dryRun ? 'por cambiar.' : 'cambiados.'));

        return 0;
    }

    private function candidates($query)
    {
        return $query->where(fn ($q) => $q
            ->where('title', 'like', '% - %')
            ->orWhereIn('title', array_keys(self::EXACT)));
    }

    private function fix(string $title): string
    {
        return self::EXACT[$title] ?? str_replace(' - ', ' / ', $title);
    }
}
