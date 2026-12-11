<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use App\Services\ClosurePeriod;
use App\Support\FrenchSort;
use Illuminate\Support\Collection;
use App\View\Composers\LayoutComposer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ClosurePeriod::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::unguard();

        View::composer('components.layout', LayoutComposer::class);

        // Orden alfabético francés: $words->sortByFrench() o $videos->sortByFrench('title')
        Collection::macro('sortByFrench', function (string|callable|null $by = null) {
            $value = fn ($item) => match (true) {
                $by === null => $item,
                is_callable($by) => $by($item),
                default => data_get($item, $by),
            };

            return $this->sort(fn ($a, $b) => FrenchSort::compare($value($a), $value($b)));
        });
    }
}
