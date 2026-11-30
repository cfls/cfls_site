<?php

use App\Models\VideoCheck;

function makeVideoCheck(array $videoAttributes = []): VideoCheck
{
    config(['services.cloudinary.cloud_name' => 'dmhdsjmzf']);
    $video = makeFramingVideo($videoAttributes);

    return VideoCheck::create([
        'video_theme_cloudinary_id' => $video->id,
        'public_id' => 'Assiette_r2ecfb',
        'grupo' => 'decentre',
        'desviacion' => 0.1,
    ]);
}

it('shows the shared framing for a video without a custom crop', function () {
    $check = makeVideoCheck();

    expect($check->videoUrl())->toBe('https://res.cloudinary.com/dmhdsjmzf/video/upload/c_crop,w_0.85,h_0.85/ar_5:4,c_fill,w_720,q_auto/Assiette_r2ecfb.mp4')
        ->and($check->thumbnail())->toBe('https://res.cloudinary.com/dmhdsjmzf/video/upload/so_50p,c_crop,w_0.85,h_0.85/ar_5:4,c_fill,w_360,q_auto,f_jpg/Assiette_r2ecfb.jpg');
});

it('shows the corrected framing once a custom crop is set', function () {
    $check = makeVideoCheck(['custom_crop' => true, 'crop_x' => 136]);

    expect($check->videoUrl())->toBe('https://res.cloudinary.com/dmhdsjmzf/video/upload/c_crop,w_1553,h_1080,g_center,x_136,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_136,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north/c_scale,w_720,q_auto/Assiette_r2ecfb.mp4')
        ->and($check->thumbnail())->toBe('https://res.cloudinary.com/dmhdsjmzf/video/upload/so_50p,c_crop,w_1553,h_1080,g_center,x_136,y_0/c_pad,w_720,h_576,g_south,b_auto/c_scale,w_360,q_auto,f_jpg/Assiette_r2ecfb.jpg');
});
