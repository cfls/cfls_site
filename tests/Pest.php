<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * A video (with its syllabu and theme) for the framing tests.
 *
 * @param  array<string, mixed>  $attributes
 */
function makeFramingVideo(array $attributes = []): App\Models\VideoTheme
{
    $syllabu = new App\Models\Syllabu;
    $syllabu->title = 'Test syllabu';
    $syllabu->slug = 'test-syllabu-'.uniqid();
    $syllabu->save();

    $theme = App\Models\Theme::create([
        'title' => 'Test theme',
        'slug' => 'test-theme-'.uniqid(),
        'syllabu_id' => $syllabu->id,
    ]);

    $video = new App\Models\VideoTheme;
    $video->title = 'Assiette';
    $video->slug = 'assiette-'.Illuminate\Support\Str::random(6);
    $video->theme_id = $theme->id;
    $video->syllabu_id = $syllabu->id;
    $video->url = 'https://res.cloudinary.com/dmhdsjmzf/video/upload/v1/Assiette_r2ecfb.mp4';
    $video->active = true;
    $video->forceFill($attributes)->save();

    return $video->refresh();
}
