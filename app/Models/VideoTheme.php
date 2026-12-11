<?php

namespace App\Models;

use App\Support\FrenchSort;
use Cloudinary\Asset\Video;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VideoTheme extends Model
{
    protected $table = 'video_themes_cloudinary';

    /** Clave binaria de orden (FrenchSort): no se puede pasar a JSON. */
    protected $hidden = ['sort_key'];

    protected $casts = [
        'custom_crop' => 'boolean',
        'crop_x' => 'integer',
        'crop_y' => 'integer',
        'crop_zoom' => 'integer',
        'source_width' => 'integer',
        'source_height' => 'integer',
    ];

    /** The framing LSFBGo's signVideo() gives every sign video (720 px wide). */
    public const SIGN_VIDEO_TRANSFORM = 'c_crop,w_0.85,h_0.85/ar_5:4,c_fill,w_720,q_auto';

    /** Valid range, in pixels of a 1920×1080 source, for crop_x and crop_y. */
    public const CROP_LIMIT = 280;

    /** Source size the custom framing is computed for. */
    public const SOURCE_WIDTH = 1920;

    public const SOURCE_HEIGHT = 1080;

    /** Zoom-out range, in percent of the full-height 5:4 crop (1350×1080). */
    public const ZOOM_MIN = 100;

    public const ZOOM_MAX = 130;

    public const ZOOM_DEFAULT = 115;

    protected static function booted(): void
    {
        static::saving(function (VideoTheme $video) {
            if ($video->isDirty('title') || $video->sort_key === null) {
                $video->sort_key = FrenchSort::key($video->title);
            }
        });
    }

    /** Output of the custom framing, before LSFBGo scales it down. */
    public const FRAME_WIDTH = 720;

    public const FRAME_HEIGHT = 576;

    /** Source rows, from the top, stretched to fill the band above the signer: only backdrop. */
    public const BACKDROP_ROWS = 40;

    /**
     * Cloudinary crop for a mis-centred video, or null to keep the shared
     * framing. LSFBGo prepends it to "c_scale,w_{width},q_auto".
     */
    protected function framing(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->custom_crop && $this->publicId()
            ? self::framingFor(
                $this->crop_x,
                $this->crop_y,
                $this->crop_zoom ?? self::ZOOM_DEFAULT,
                $this->publicId(),
                $this->sourceWidth(),
                $this->sourceHeight(),
            )
            : null);
    }

    /** The custom framing for a still frame (thumbnail), or null without one. */
    public function stillFraming(): ?string
    {
        return $this->custom_crop
            ? self::stillFramingFor(
                $this->crop_x,
                $this->crop_y,
                $this->crop_zoom ?? self::ZOOM_DEFAULT,
                $this->sourceWidth(),
                $this->sourceHeight(),
            )
            : null;
    }

    /** Width of the original video: nearly all are 1920 × 1080, so that is assumed until measured. */
    public function sourceWidth(): int
    {
        return $this->source_width ?: self::SOURCE_WIDTH;
    }

    public function sourceHeight(): int
    {
        return $this->source_height ?: self::SOURCE_HEIGHT;
    }

    /**
     * Crops a box {$zoom} % wider than the full-height 5:4 one, shifted by X/Y
     * (kept inside the source), and pads it back to 5:4 (720×576) at the top.
     * The band is filled with the video's own top rows, stretched: they only
     * hold backdrop, so it continues seamlessly (b_auto pads video in white and
     * b_blurred smears the signer's head into it). An explicit size is needed:
     * Cloudinary ignores X/Y on an aspect-ratio-only crop. A source no wider
     * than 5:4 can't be zoomed out: it is shown whole, with no band.
     */
    public static function framingFor(
        int $x,
        int $y,
        int $zoom,
        string $publicId,
        int $sourceWidth = self::SOURCE_WIDTH,
        int $sourceHeight = self::SOURCE_HEIGHT,
    ): string {
        [$crop, $width, $height, $x] = self::crop($x, $y, $zoom, $sourceWidth, $sourceHeight);
        $band = self::band($width, $height);

        if ($band === 0) {
            return $crop;
        }

        $rows = self::BACKDROP_ROWS;

        return "{$crop}/c_pad,w_".self::FRAME_WIDTH.',h_'.self::FRAME_HEIGHT.',g_south,b_black'
            ."/l_video:{$publicId},c_crop,w_{$width},h_{$rows},g_north,x_{$x},y_0"
            .'/c_scale,w_'.self::FRAME_WIDTH.",h_{$band}/fl_layer_apply,g_north";
    }

    /** Same framing for a still frame: video layers don't apply to images, b_auto does. */
    public static function stillFramingFor(
        int $x,
        int $y,
        int $zoom,
        int $sourceWidth = self::SOURCE_WIDTH,
        int $sourceHeight = self::SOURCE_HEIGHT,
    ): string {
        [$crop, $width, $height] = self::crop($x, $y, $zoom, $sourceWidth, $sourceHeight);

        if (self::band($width, $height) === 0) {
            return $crop;
        }

        return "{$crop}/c_pad,w_".self::FRAME_WIDTH.',h_'.self::FRAME_HEIGHT.',g_south,b_auto';
    }

    /**
     * The crop step and the width, height and X it settled on.
     *
     * @return array{0: string, 1: int, 2: int, 3: int}
     */
    private static function crop(int $x, int $y, int $zoom, int $sourceWidth, int $sourceHeight): array
    {
        $width = self::cropWidth($zoom, $sourceWidth, $sourceHeight);
        $height = min($sourceHeight, (int) round($width * 4 / 5));

        $maxX = intdiv($sourceWidth - $width, 2);
        $maxY = intdiv($sourceHeight - $height, 2);
        $x = max(-$maxX, min($maxX, $x));
        $y = max(-$maxY, min($maxY, $y));

        return ["c_crop,w_{$width},h_{$height},g_center,x_{$x},y_{$y}", $width, $height, $x];
    }

    /** Height, in output pixels, of the band above the scaled-down crop. */
    private static function band(int $width, int $height): int
    {
        return max(0, self::FRAME_HEIGHT - (int) floor($height * self::FRAME_WIDTH / $width));
    }

    /** Cloudinary public id, as written in the URL (encoded, no version or extension). */
    public function publicId(): ?string
    {
        if (blank($this->url) || ! preg_match('#/upload/(?:v\d+/)?(.+)\.\w+$#', $this->url, $matches)) {
            return null;
        }

        return str_replace('/', ':', $matches[1]);
    }

    /** Width, in source pixels, of the crop for the given zoom. */
    public static function cropWidth(int $zoom, int $sourceWidth = self::SOURCE_WIDTH, int $sourceHeight = self::SOURCE_HEIGHT): int
    {
        $zoom = max(self::ZOOM_MIN, min(self::ZOOM_MAX, $zoom));

        return min($sourceWidth, (int) round($sourceHeight * 5 / 4 * $zoom / 100));
    }

    /** Largest horizontal shift that keeps the crop inside the source. */
    public static function maxCropX(int $zoom, int $sourceWidth = self::SOURCE_WIDTH, int $sourceHeight = self::SOURCE_HEIGHT): int
    {
        return intdiv($sourceWidth - self::cropWidth($zoom, $sourceWidth, $sourceHeight), 2);
    }

    /**
     * The 720 px URL LSFBGo plays for this video: the shared framing, or the
     * given custom crop. Built like signVideo() in the app, for previews.
     */
    public function signVideoUrl(?string $framing = null): ?string
    {
        if (blank($this->url)) {
            return null;
        }

        $transform = $framing ? "{$framing}/c_scale,w_720,q_auto" : self::SIGN_VIDEO_TRANSFORM;

        return str_replace('/upload/', "/upload/{$transform}/", $this->url);
    }

    public function syllabus(): BelongsTo
    {
        return $this->belongsTo(Syllabu::class, 'syllabu_id');
    }

    public function themes(): BelongsTo
    {
        return $this->belongsTo(Theme::class, 'theme_id');
    }

    public function videos()
    {
        return $this->belongsTo(VideoTheme::class, 'theme_id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function synonyms(): HasMany
    {
        return $this->hasMany(Synonym::class, 'video_theme_cloudinary_id');
    }

    public function videoCheck(): HasOne
    {
        return $this->hasOne(VideoCheck::class, 'video_theme_cloudinary_id');
    }

    /**
     * SQL for the word a video belongs to in the dictionary: a "(<digit>"
     * anywhere marks a variant, so "Été (2 mains) (2)" -> "Été". The collation
     * keeps accents apart (Sale ≠ Salé) but matches an accent typed as two
     * characters (e + ´) with the single one, which unicode_ci does not.
     */
    public static function displayTitleSql(string $col = 'title'): string
    {
        return "TRIM(CASE WHEN {$col} REGEXP '[(][0-9]+' AND LOCATE(' (', {$col}) > 1"
            . " THEN SUBSTRING({$col}, 1, LOCATE(' (', {$col}) - 1)"
            . " ELSE {$col} END) COLLATE utf8mb4_0900_as_ci";
    }

    public function getDisplayTitleAttribute(): string
    {
        if (array_key_exists('display_title', $this->attributes)) {
            return $this->attributes['display_title'];
        }
        $title = $this->attributes['title'] ?? '';
        $pos = mb_strpos($title, ' (');
        if ($pos !== false && $pos > 0 && preg_match('/^\d/', mb_substr($title, $pos + 2))) {
            return trim(mb_substr($title, 0, $pos));
        }

        return $title;
    }
}
