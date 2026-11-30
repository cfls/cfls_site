<?php

use App\Models\VideoTheme;

it('leaves new and existing videos without a custom framing', function () {
    $video = makeFramingVideo();

    expect($video->custom_crop)->toBeFalse()
        ->and($video->crop_x)->toBe(0)
        ->and($video->crop_y)->toBe(0)
        ->and($video->framing)->toBeNull();
});

it('keeps the framing null while the adjustment is off, whatever X and Y hold', function () {
    $video = makeFramingVideo(['custom_crop' => false, 'crop_x' => 80, 'crop_y' => 20]);

    expect($video->framing)->toBeNull();
});

it('builds the crop for a positive horizontal offset', function () {
    $video = makeFramingVideo(['custom_crop' => true, 'crop_x' => 80]);

    expect($video->framing)->toBe('c_crop,w_1553,h_1080,g_center,x_80,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_80,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north');
});

it('builds the crop for a negative horizontal offset', function () {
    $video = makeFramingVideo(['custom_crop' => true, 'crop_x' => -120]);

    expect($video->framing)->toBe('c_crop,w_1553,h_1080,g_center,x_-120,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_-120,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north');
});

it('ignores the vertical offset, since the crop already uses the full height', function () {
    $video = makeFramingVideo(['custom_crop' => true, 'crop_y' => -40]);

    expect($video->framing)->toBe('c_crop,w_1553,h_1080,g_center,x_0,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_0,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north');
});

it('zooms out by 15 % by default', function () {
    $video = makeFramingVideo(['custom_crop' => true]);

    expect($video->crop_zoom)->toBe(115)
        ->and($video->framing)->toBe('c_crop,w_1553,h_1080,g_center,x_0,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_0,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north');
});

it('widens the crop with the zoom', function (int $zoom, string $framing) {
    $video = makeFramingVideo(['custom_crop' => true, 'crop_zoom' => $zoom]);

    expect($video->framing)->toBe($framing);
})->with([
    'no zoom' => [100, 'c_crop,w_1350,h_1080,g_center,x_0,y_0'],
    'maximum' => [130, 'c_crop,w_1755,h_1080,g_center,x_0,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1755,h_40,g_north,x_0,y_0/c_scale,w_720,h_133/fl_layer_apply,g_north'],
]);

it('keeps the crop inside the source', function () {
    expect(VideoTheme::framingFor(280, 0, 115, 'Assiette_r2ecfb'))
        ->toBe('c_crop,w_1553,h_1080,g_center,x_183,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_183,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north')
        ->and(VideoTheme::framingFor(0, 0, 200, 'Assiette_r2ecfb'))
        ->toBe('c_crop,w_1755,h_1080,g_center,x_0,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1755,h_40,g_north,x_0,y_0/c_scale,w_720,h_133/fl_layer_apply,g_north');
});

it('drops the framing again once the adjustment is reset', function () {
    $video = makeFramingVideo(['custom_crop' => true, 'crop_x' => 80]);

    $video->update(['custom_crop' => false, 'crop_x' => 0, 'crop_y' => 0]);

    expect($video->refresh()->framing)->toBeNull();
});

it('fills the band with the video\'s own top rows, using its encoded public id', function () {
    $video = makeFramingVideo([
        'custom_crop' => true,
        'crop_x' => 72,
        'url' => 'https://res.cloudinary.com/dmhdsjmzf/video/upload/v1774809431/Argent%C3%A9_qqknwr.mp4',
    ]);

    expect($video->publicId())->toBe('Argent%C3%A9_qqknwr')
        ->and($video->framing)->toContain('/l_video:Argent%C3%A9_qqknwr,c_crop,w_1553,h_40,g_north,x_72,y_0/');
});

it('pads still frames with b_auto, since video layers do not apply to images', function () {
    $video = makeFramingVideo(['custom_crop' => true, 'crop_x' => 80]);

    expect($video->stillFraming())->toBe('c_crop,w_1553,h_1080,g_center,x_80,y_0/c_pad,w_720,h_576,g_south,b_auto')
        ->and(makeFramingVideo()->stillFraming())->toBeNull();
});
