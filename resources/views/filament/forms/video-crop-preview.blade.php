{{-- Side-by-side check of a video's framing: what LSFBGo shows today vs the previewed crop. --}}
@if (! $currentUrl)
    <p style="font-size: 0.875rem; opacity: 0.7;">Aucune URL Cloudinary : enregistrez d'abord l'URL de la vidéo.</p>
@else
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
        <figure>
            <figcaption style="font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Actuel</figcaption>
            <video wire:key="crop-current-{{ md5($currentUrl) }}" src="{{ $currentUrl }}" controls loop muted playsinline preload="metadata"
                style="width: 100%; aspect-ratio: 5 / 4; background: #000; border-radius: 0.5rem;"></video>
        </figure>

        <figure>
            <figcaption style="font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Corrigé</figcaption>
            @if ($correctedUrl)
                <video wire:key="crop-corrected-{{ md5($correctedUrl) }}" src="{{ $correctedUrl }}" controls loop muted playsinline preload="metadata"
                    style="width: 100%; aspect-ratio: 5 / 4; background: #000; border-radius: 0.5rem;"></video>
            @else
                <p style="font-size: 0.875rem; opacity: 0.7;">Activez « Ajuster le cadrage », réglez X et le zoom arrière puis cliquez sur « Prévisualiser la vidéo ».</p>
            @endif
        </figure>
    </div>

    <p style="font-size: 0.75rem; opacity: 0.7; margin-top: 0.5rem;">
        Regardez la vidéo en entier : le visage et les mains doivent rester visibles pendant tout le signe.
        Un recadrage ne peut pas récupérer ce qui a été coupé à l'enregistrement.
    </p>
@endif
