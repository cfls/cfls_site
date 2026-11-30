<?php

use App\Filament\Resources\VideoThemeResource;
use App\Filament\Resources\VideoThemeResource\Pages\CreateVideoTheme;
use App\Filament\Resources\VideoThemeResource\Pages\EditVideoTheme;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('denies the edit page to non-admin users', function () {
    $video = makeFramingVideo();

    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->get(VideoThemeResource::getUrl('edit', ['record' => $video]))
        ->assertForbidden();
});

it('creates new videos with the adjustment off', function () {
    Livewire::test(CreateVideoTheme::class)
        ->assertSuccessful()
        ->assertFormSet(['custom_crop' => false])
        ->assertFormFieldIsHidden('crop_x');
});

it('shows X and Y only while the adjustment is on', function () {
    $video = makeFramingVideo();

    Livewire::test(EditVideoTheme::class, ['record' => $video->getRouteKey()])
        ->assertFormSet(['custom_crop' => false])
        ->assertFormFieldIsHidden('crop_x')
        ->fillForm(['custom_crop' => true])
        ->assertFormFieldIsVisible('crop_x')
        ->assertFormFieldIsVisible('crop_y')
        ->assertFormFieldIsVisible('crop_zoom');
});

it('saves the zoom of the edited video', function () {
    $video = makeFramingVideo();

    Livewire::test(EditVideoTheme::class, ['record' => $video->getRouteKey()])
        ->fillForm(['custom_crop' => true, 'crop_x' => 0, 'crop_y' => 0, 'crop_zoom' => 125])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($video->refresh()->framing)->toBe('c_crop,w_1688,h_1080,g_center,x_0,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1688,h_40,g_north,x_0,y_0/c_scale,w_720,h_116/fl_layer_apply,g_north');
});

it('rejects a zoom outside the range', function (int $zoom) {
    $video = makeFramingVideo();

    Livewire::test(EditVideoTheme::class, ['record' => $video->getRouteKey()])
        ->fillForm(['custom_crop' => true, 'crop_zoom' => $zoom])
        ->call('save')
        ->assertHasFormErrors(['crop_zoom']);
})->with([99, 131]);

it('saves the adjustment of the edited video only', function () {
    $video = makeFramingVideo();
    $other = makeFramingVideo();

    Livewire::test(EditVideoTheme::class, ['record' => $video->getRouteKey()])
        ->fillForm(['custom_crop' => true, 'crop_x' => 80, 'crop_y' => 0])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($video->refresh()->framing)->toBe('c_crop,w_1553,h_1080,g_center,x_80,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_80,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north')
        ->and($other->refresh()->framing)->toBeNull()
        ->and($other->signVideoUrl())->toBe(
            'https://res.cloudinary.com/dmhdsjmzf/video/upload/c_crop,w_0.85,h_0.85/ar_5:4,c_fill,w_720,q_auto/v1/Assiette_r2ecfb.mp4'
        );
});

it('rejects coordinates outside the range or not whole numbers', function (mixed $value) {
    $video = makeFramingVideo();

    Livewire::test(EditVideoTheme::class, ['record' => $video->getRouteKey()])
        ->fillForm(['custom_crop' => true, 'crop_x' => $value, 'crop_y' => $value])
        ->call('save')
        ->assertHasFormErrors(['crop_x', 'crop_y']);

    expect($video->refresh()->custom_crop)->toBeFalse();
})->with([
    'too far right' => 281,
    'too far left' => -281,
    'decimal' => 12.5,
]);

it('previews the corrected video without saving it', function () {
    $video = makeFramingVideo();

    Livewire::test(EditVideoTheme::class, ['record' => $video->getRouteKey()])
        ->fillForm(['custom_crop' => true, 'crop_x' => -120, 'crop_y' => 0])
        ->callFormComponentAction('previewFramingAction', 'previewFraming')
        ->assertFormSet(['preview_framing' => 'c_crop,w_1553,h_1080,g_center,x_-120,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_-120,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north'])
        ->assertSee('https://res.cloudinary.com/dmhdsjmzf/video/upload/c_crop,w_1553,h_1080,g_center,x_-120,y_0/c_pad,w_720,h_576,g_south,b_black/l_video:Assiette_r2ecfb,c_crop,w_1553,h_40,g_north,x_-120,y_0/c_scale,w_720,h_76/fl_layer_apply,g_north/c_scale,w_720,q_auto/v1/Assiette_r2ecfb.mp4', false);

    expect($video->refresh()->custom_crop)->toBeFalse();
});

it('resets the framing back to the shared one', function () {
    $video = makeFramingVideo(['custom_crop' => true, 'crop_x' => 80, 'crop_y' => 20]);

    Livewire::test(EditVideoTheme::class, ['record' => $video->getRouteKey()])
        ->callFormComponentAction('resetFramingAction', 'resetFraming')
        ->assertFormSet(['custom_crop' => false, 'crop_x' => 0, 'crop_y' => 0, 'preview_framing' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    $video->refresh();

    expect($video->framing)->toBeNull()
        ->and([$video->crop_x, $video->crop_y])->toBe([0, 0])
        ->and($video->signVideoUrl())->toBe(
            'https://res.cloudinary.com/dmhdsjmzf/video/upload/c_crop,w_0.85,h_0.85/ar_5:4,c_fill,w_720,q_auto/v1/Assiette_r2ecfb.mp4'
        );
});
