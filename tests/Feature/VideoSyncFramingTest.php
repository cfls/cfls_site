<?php

use Illuminate\Support\Carbon;

it('keeps the existing sync fields unchanged and adds a null framing for centred videos', function () {
    $video = makeFramingVideo();

    $item = $this->getJson('/api/v1/videos/sync')->assertOk()->json('data.0');

    expect(array_keys($item))->toBe([
        'id', 'title', 'slug', 'type', 'theme_id', 'syllabu_id', 'url', 'active', 'updated_at', 'framing',
    ])
        ->and($item['url'])->toBe($video->url)
        ->and($item['framing'])->toBeNull();
});

it('sends the crop of an adjusted video without exposing the raw fields', function () {
    makeFramingVideo(['custom_crop' => true, 'crop_x' => 80]);

    $item = $this->getJson('/api/v1/videos/sync')->assertOk()->json('data.0');

    expect($item['framing'])->toBe('c_crop,w_1553,h_1080,g_center,x_80,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_80,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north')
        ->and($item)->not->toHaveKeys(['custom_crop', 'crop_x', 'crop_y']);
});

it('returns only the re-framed video to an incremental sync', function () {
    $lastSync = Carbon::parse('2026-01-01 10:00:00');
    $centred = makeFramingVideo(['updated_at' => $lastSync->copy()->subDay()]);
    $adjusted = makeFramingVideo(['updated_at' => $lastSync->copy()->subDay()]);

    $adjusted->update(['custom_crop' => true, 'crop_x' => -120]);

    $items = $this->getJson('/api/v1/videos/sync?desde='.urlencode($lastSync->toIso8601String()).'&desde_id='.$centred->id)
        ->assertOk()
        ->json('data');

    expect($items)->toHaveCount(1)
        ->and($items[0]['id'])->toBe($adjusted->id)
        ->and($items[0]['framing'])->toBe('c_crop,w_1553,h_1080,g_center,x_-120,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_-120,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north');
});
