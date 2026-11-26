<?php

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

    expect($video->framing)->toBe('c_crop,ar_5:4,g_center,x_80,y_0');
});

it('builds the crop for a negative horizontal offset', function () {
    $video = makeFramingVideo(['custom_crop' => true, 'crop_x' => -120]);

    expect($video->framing)->toBe('c_crop,ar_5:4,g_center,x_-120,y_0');
});

it('builds the crop for a vertical offset', function () {
    $video = makeFramingVideo(['custom_crop' => true, 'crop_y' => -40]);

    expect($video->framing)->toBe('c_crop,ar_5:4,g_center,x_0,y_-40');
});

it('drops the framing again once the adjustment is reset', function () {
    $video = makeFramingVideo(['custom_crop' => true, 'crop_x' => 80]);

    $video->update(['custom_crop' => false, 'crop_x' => 0, 'crop_y' => 0]);

    expect($video->refresh()->framing)->toBeNull();
});
