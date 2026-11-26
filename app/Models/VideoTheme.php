<?php

namespace App\Models;

use Cloudinary\Asset\Video;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VideoTheme extends Model
{
    protected $table = 'video_themes_cloudinary';

    protected $casts = [
        'custom_crop' => 'boolean',
        'crop_x' => 'integer',
        'crop_y' => 'integer',
    ];

    /** The framing LSFBGo's signVideo() gives every sign video (720 px wide). */
    public const SIGN_VIDEO_TRANSFORM = 'c_crop,w_0.85,h_0.85/ar_5:4,c_fill,w_720,q_auto';

    /** Valid range, in pixels of a 1920×1080 source, for crop_x and crop_y. */
    public const CROP_LIMIT = 280;

    /**
     * Cloudinary crop for a mis-centred video, or null to keep the shared
     * framing. LSFBGo prepends it to "c_scale,w_{width},q_auto".
     */
    protected function framing(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->custom_crop
            ? self::framingFor($this->crop_x, $this->crop_y)
            : null);
    }

    public static function framingFor(int $x, int $y): string
    {
        return "c_crop,ar_5:4,g_center,x_{$x},y_{$y}";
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
