<?php

namespace App\Console\Commands;

use App\Models\VideoTheme;
use App\Services\CloudinaryVideoSizes;
use App\Services\SignerCentre;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class AutoCenterVideos extends Command
{
    protected $signature = 'videos:auto-center
        {--dry-run : Muestra el crop_x calculado sin guardarlo}
        {--id=* : Solo estos ids de video_themes_cloudinary}
        {--all : Incluye también los vídeos sin encuadre personalizado y se lo activa al guardar}';

    protected $description = 'Calcula crop_x centrando a la persona en 3 fotogramas y guarda el tamaño real de cada vídeo (por defecto solo los vídeos con encuadre personalizado)';

    /** Points of the video sampled, so a single gesture doesn't decide the centre. */
    private const OFFSETS = ['10p', '50p', '90p'];

    /** Frames are measured at this width: plenty to find the signer, light to download. */
    private const FRAME_WIDTH = 480;

    public function handle(SignerCentre $centre, CloudinaryVideoSizes $sizes): int
    {
        $videos = VideoTheme::query()
            ->unless($this->option('all'), fn ($query) => $query->where('custom_crop', true))
            ->whereNotNull('url')
            ->when($this->option('id'), fn ($query, array $ids) => $query->whereIn('id', $ids))
            ->orderBy('id')
            ->get();

        if ($videos->isEmpty()) {
            $this->info('No hay vídeos con encuadre personalizado.');

            return self::SUCCESS;
        }

        $this->info('Leyendo el tamaño de los vídeos en Cloudinary…');
        $sourceSizes = $sizes->all();

        $dryRun = (bool) $this->option('dry-run');
        $rows = [];
        $changed = 0;
        $skipped = 0;

        $this->withProgressBar($videos, function (VideoTheme $video) use ($centre, $sourceSizes, $dryRun, &$rows, &$changed, &$skipped): void {
            $before = ['crop_x' => $video->crop_x, 'framing' => $video->custom_crop ? $video->framing : null];

            [$width, $height] = $sourceSizes[rawurldecode((string) $video->publicId())] ?? [null, null];
            $video->forceFill(['source_width' => $width, 'source_height' => $height]);

            $x = $this->measure($video, $centre);

            if ($x === null) {
                $rows[] = [$video->id, $video->title, $this->size($video), $before['crop_x'], '—', 'sin persona / error'];
                $skipped++;
                $this->saveSizeOnly($video, $dryRun);

                return;
            }

            $video->forceFill(['custom_crop' => true, 'crop_x' => $x]);

            if ($video->framing === $before['framing']) {
                $this->saveSizeOnly($video, $dryRun);

                return;
            }

            $rows[] = [$video->id, $video->title, $this->size($video), $before['framing'] ? $before['crop_x'] : 'común', $x, $dryRun ? 'dry-run' : 'guardado'];
            $changed++;

            if (! $dryRun) {
                $video->save();
            }
        });

        $this->newLine(2);

        if ($rows !== []) {
            $this->table(['id', 'title', 'origen', 'crop_x actual', 'crop_x nuevo', 'estado'], $rows);
        }

        $this->info("Vídeos: {$videos->count()} · cambian: {$changed} · omitidos: {$skipped}");

        if ($dryRun) {
            $this->warn('Modo dry-run: no se guardó nada.');
        }

        return self::SUCCESS;
    }

    /**
     * Median offset of the signer over the sampled frames, in source pixels,
     * kept inside the crop's range. Null when no frame shows anyone.
     */
    private function measure(VideoTheme $video, SignerCentre $centre): ?int
    {
        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn (string $offset) => $pool->timeout(30)->get($this->frameUrl($video->url, $offset)),
            self::OFFSETS,
        ));

        $offsets = collect($responses)
            ->filter(fn ($response): bool => $response instanceof Response && $response->successful())
            ->map(fn (Response $response): ?float => $centre->offset($response->body()))
            ->filter(fn (?float $offset): bool => $offset !== null)
            ->sort()
            ->values();

        if ($offsets->isEmpty()) {
            return null;
        }

        $limit = VideoTheme::maxCropX($video->crop_zoom ?? VideoTheme::ZOOM_DEFAULT, $video->sourceWidth(), $video->sourceHeight());
        $x = (int) round($offsets->median() * $video->sourceWidth());

        return max(-$limit, min($limit, $x));
    }

    /**
     * Stores the measured size without touching updated_at: the framing LSFBGo
     * plays is the same, so it has nothing to re-sync.
     */
    private function saveSizeOnly(VideoTheme $video, bool $dryRun): void
    {
        if ($dryRun || ! $video->isDirty(['source_width', 'source_height'])) {
            return;
        }

        VideoTheme::whereKey($video->getKey())->toBase()->update([
            'source_width' => $video->source_width,
            'source_height' => $video->source_height,
        ]);
    }

    private function size(VideoTheme $video): string
    {
        return "{$video->sourceWidth()}×{$video->sourceHeight()}";
    }

    private function frameUrl(string $url, string $offset): string
    {
        $frame = str_replace('/upload/', '/upload/so_'.$offset.',c_scale,w_'.self::FRAME_WIDTH.'/', $url);

        return preg_replace('/\.\w+$/', '.jpg', $frame);
    }
}
