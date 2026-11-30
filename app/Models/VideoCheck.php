<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoCheck extends Model
{
    public const GRUPOS = [
        'a_refaire' => 'À refaire',
        'decentre' => 'Décentré',
        'sans_personne' => 'Sans personne',
        'a_reviser' => 'À réviser',
        'ok' => 'Correct',
        'erreur' => 'Erreur',
    ];

    protected $fillable = [
        'video_theme_cloudinary_id', 'public_id', 'grupo', 'desviacion', 'desviacion_corregida',
        'frames_con_persona', 'frames_total', 'duracion', 'revisado',
    ];

    public function videoTheme(): BelongsTo
    {
        return $this->belongsTo(VideoTheme::class, 'video_theme_cloudinary_id');
    }

    protected $casts = [
        'desviacion' => 'float',
        'desviacion_corregida' => 'float',
        'duracion' => 'float',
        'revisado' => 'boolean',
    ];

    public function thumbnail(int $width = 360, string $offset = '50p'): string
    {
        $cloud = config('services.cloudinary.cloud_name');

        return "https://res.cloudinary.com/{$cloud}/video/upload/so_{$offset},{$this->framing($width, $this->videoTheme?->stillFraming())},f_jpg/{$this->public_id}.jpg";
    }

    public function videoUrl(): string
    {
        $cloud = config('services.cloudinary.cloud_name');

        return "https://res.cloudinary.com/{$cloud}/video/upload/{$this->framing(720, $this->videoTheme?->framing)}/{$this->public_id}.mp4";
    }

    /** The framing LSFBGo shows: the video's custom crop if it has one, else the shared one. */
    private function framing(int $width, ?string $custom): string
    {
        return $custom
            ? "{$custom}/c_scale,w_{$width},q_auto"
            : "c_crop,w_0.85,h_0.85/ar_5:4,c_fill,w_{$width},q_auto";
    }
}
