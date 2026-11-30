<?php

use App\Services\CloudinaryVideoSizes;
use App\Services\SignerCentre;
use Illuminate\Support\Facades\Http;

/**
 * Stands in for the Cloudinary Admin API.
 *
 * @param  array<string, array{0: int, 1: int}>  $sizes
 */
function fakeVideoSizes(array $sizes = ['Assiette_r2ecfb' => [1920, 1080]]): void
{
    app()->instance(CloudinaryVideoSizes::class, new class($sizes) extends CloudinaryVideoSizes
    {
        /** @param  array<string, array{0: int, 1: int}>  $sizes */
        public function __construct(private array $sizes) {}

        public function all(): array
        {
            return $this->sizes;
        }
    });
}

beforeEach(fn () => fakeVideoSizes());

/** A 480×270 frame: blue backdrop with a dark signer centred at $centreX. */
function signerFrame(?int $centreX): string
{
    $image = imagecreatetruecolor(480, 270);
    imagefill($image, 0, 0, imagecolorallocate($image, 25, 90, 200));

    if ($centreX !== null) {
        imagefilledrectangle($image, $centreX - 50, 40, $centreX + 50, 269, imagecolorallocate($image, 15, 15, 20));
    }

    ob_start();
    imagejpeg($image, null, 90);

    return ob_get_clean();
}

it('measures how far the signer is from the centre', function () {
    $centre = new SignerCentre;

    expect($centre->offset(signerFrame(240)))->toEqualWithDelta(0.0, 0.01)
        ->and($centre->offset(signerFrame(258)))->toEqualWithDelta(18 / 480, 0.01)
        ->and($centre->offset(signerFrame(200)))->toEqualWithDelta(-40 / 480, 0.01)
        ->and($centre->offset(signerFrame(null)))->toBeNull()
        ->and($centre->offset('not a jpeg'))->toBeNull();
});

it('shows the computed crop_x without saving it in dry-run', function () {
    Http::fake(['res.cloudinary.com/*' => Http::response(signerFrame(258))]);
    $video = makeFramingVideo(['custom_crop' => true]);

    $this->artisan('videos:auto-center', ['--dry-run' => true])
        ->expectsOutputToContain('dry-run')
        ->assertSuccessful();

    expect($video->refresh()->crop_x)->toBe(0);
    Http::assertSent(fn ($request): bool => str_contains($request->url(), '/upload/so_50p,c_scale,w_480/v1/Assiette_r2ecfb.jpg'));
});

it('saves the median offset, in source pixels, of videos with a custom framing only', function () {
    Http::fake([
        '*so_10p*' => Http::response(signerFrame(250)),
        '*so_50p*' => Http::response(signerFrame(258)),
        '*so_90p*' => Http::response(signerFrame(400)),
    ]);
    $video = makeFramingVideo(['custom_crop' => true]);
    $untouched = makeFramingVideo();

    $this->artisan('videos:auto-center')->assertSuccessful();

    expect($video->refresh()->crop_x)->toEqualWithDelta(72, 8)
        ->and($video->framing)->toContain('x_'.$video->crop_x.',')
        ->and($untouched->refresh()->crop_x)->toBe(0);
});

it('turns on the custom framing of every video with --all', function () {
    Http::fake(['res.cloudinary.com/*' => Http::response(signerFrame(258))]);
    $shared = makeFramingVideo();
    $adjusted = makeFramingVideo(['custom_crop' => true]);

    $this->artisan('videos:auto-center', ['--all' => true])->assertSuccessful();

    expect($shared->refresh()->custom_crop)->toBeTrue()
        ->and($shared->crop_x)->toEqualWithDelta(72, 8)
        ->and($shared->framing)->toContain('w_1553')
        ->and($adjusted->refresh()->crop_x)->toEqualWithDelta(72, 8);
});

it('leaves the shared framing alone in dry-run with --all', function () {
    Http::fake(['res.cloudinary.com/*' => Http::response(signerFrame(240))]);
    $shared = makeFramingVideo();

    $this->artisan('videos:auto-center', ['--all' => true, '--dry-run' => true])
        ->expectsOutputToContain('común')
        ->assertSuccessful();

    expect($shared->refresh()->custom_crop)->toBeFalse();
});

it('keeps crop_x inside the crop range', function () {
    Http::fake(['res.cloudinary.com/*' => Http::response(signerFrame(420))]);
    $video = makeFramingVideo(['custom_crop' => true]);

    $this->artisan('videos:auto-center')->assertSuccessful();

    expect($video->refresh()->crop_x)->toBe(183);
});

it('leaves a video alone when no frame shows anyone', function () {
    Http::fake(['res.cloudinary.com/*' => Http::sequence()
        ->push('', 404)
        ->push(signerFrame(null))
        ->push(signerFrame(null)),
    ]);
    $video = makeFramingVideo(['custom_crop' => true, 'crop_x' => 40]);

    $this->artisan('videos:auto-center')
        ->expectsOutputToContain('omitidos: 1')
        ->assertSuccessful();

    expect($video->refresh()->crop_x)->toBe(40);
});

it('only processes the given ids', function () {
    Http::fake(['res.cloudinary.com/*' => Http::response(signerFrame(258))]);
    $chosen = makeFramingVideo(['custom_crop' => true]);
    $other = makeFramingVideo(['custom_crop' => true]);

    $this->artisan('videos:auto-center', ['--id' => [$chosen->id]])->assertSuccessful();

    expect($chosen->refresh()->crop_x)->not->toBe(0)
        ->and($other->refresh()->crop_x)->toBe(0);
});

it('stores the real size of the video and frames it from that', function () {
    fakeVideoSizes(['Assiette_r2ecfb' => [1920, 1056]]);
    Http::fake(['res.cloudinary.com/*' => Http::response(signerFrame(240))]);
    $video = makeFramingVideo(['custom_crop' => true]);

    $this->artisan('videos:auto-center')->assertSuccessful();

    expect($video->refresh()->only(['source_width', 'source_height']))->toBe(['source_width' => 1920, 'source_height' => 1056])
        ->and($video->framing)->toStartWith('c_crop,w_1518,h_1056,g_center,x_0,y_0/')
        ->and($video->framing)->toContain('c_scale,w_720,h_76/');
});

it('shows a source already in 5:4 whole, with no band', function () {
    fakeVideoSizes(['Assiette_r2ecfb' => [720, 576]]);
    Http::fake(['res.cloudinary.com/*' => Http::response(signerFrame(258))]);
    $video = makeFramingVideo(['custom_crop' => true]);

    $this->artisan('videos:auto-center')->assertSuccessful();

    expect($video->refresh()->framing)->toBe('c_crop,w_720,h_576,g_center,x_0,y_0')
        ->and($video->stillFraming())->toBe('c_crop,w_720,h_576,g_center,x_0,y_0');
});

it('stores the size of an already centred video without making the app re-sync it', function () {
    Http::fake(['res.cloudinary.com/*' => Http::response(signerFrame(240))]);
    $video = makeFramingVideo(['custom_crop' => true]);
    $video->timestamps = false;
    $video->forceFill(['updated_at' => now()->subWeek()])->save();
    $updatedAt = $video->refresh()->updated_at;

    $this->artisan('videos:auto-center')->assertSuccessful();

    expect($video->refresh()->source_width)->toBe(1920)
        ->and((string) $video->updated_at)->toBe((string) $updatedAt);
});
