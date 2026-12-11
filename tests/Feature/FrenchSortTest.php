<?php

use App\Livewire\Dictionary;
use App\Models\Syllabu;
use App\Models\Theme;
use App\Models\VideoTheme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

const FRENCH_ORDER = ['Père', 'Petit (hiérarchie)', 'Petite-fille', 'Petit-fils', 'Poisson', "Quelqu'un"];

function seedFrenchWords(): Theme
{
    $syllabu = new Syllabu();
    $syllabu->title = 'Syllabus';
    $syllabu->slug = 'syllabus-' . uniqid();
    $syllabu->save();

    $theme = Theme::create(['title' => 'Thème', 'slug' => 'theme-' . uniqid(), 'syllabu_id' => $syllabu->id]);

    foreach (array_reverse(FRENCH_ORDER) as $title) {
        $video = new VideoTheme();
        $video->title = $title;
        $video->slug = Str::slug($title) . '-' . uniqid();
        $video->theme_id = $theme->id;
        $video->syllabu_id = $syllabu->id;
        $video->active = true;
        $video->save();
    }

    return $theme;
}

it('guarda la clave de orden sin tocar el título', function () {
    seedFrenchWords();

    $video = VideoTheme::where('title', 'Petit-fils')->firstOrFail();

    expect($video->title)->toBe('Petit-fils')
        ->and($video->sort_key)->toBe(\App\Support\FrenchSort::key('Petit-fils'));

    $video->update(['title' => 'Petit-cousin']);

    expect($video->fresh()->sort_key)->toBe(\App\Support\FrenchSort::key('Petit-cousin'));
});

it('MySQL ordena por sort_key en orden francés', function () {
    $theme = seedFrenchWords();

    expect($theme->videos()->pluck('title')->all())->toBe(FRENCH_ORDER)
        ->and(DB::table('video_themes_cloudinary')->orderBy('sort_key')->pluck('title')->all())->toBe(FRENCH_ORDER);
});

it('el diccionario paginado respeta el orden francés', function () {
    seedFrenchWords();

    $component = new Dictionary();
    $method = new ReflectionMethod($component, 'query');

    expect($method->invoke($component)->pluck('display_title')->all())->toBe(FRENCH_ORDER);
});

it('la búsqueda sigue funcionando igual', function () {
    seedFrenchWords();

    $component = new Dictionary();
    $component->search = 'petit';
    $method = new ReflectionMethod($component, 'query');

    expect($method->invoke($component)->pluck('display_title')->all())
        ->toBe(['Petit (hiérarchie)', 'Petite-fille', 'Petit-fils']);
});

it('la macro sortByFrench ordena colecciones', function () {
    expect(collect(array_reverse(FRENCH_ORDER))->sortByFrench()->values()->all())->toBe(FRENCH_ORDER)
        ->and(collect(array_map(fn ($t) => ['title' => $t], array_reverse(FRENCH_ORDER)))
            ->sortByFrench('title')->pluck('title')->all())->toBe(FRENCH_ORDER);
});
