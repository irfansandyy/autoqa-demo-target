<?php

namespace App\Providers;

use App\Http\Middleware\ApplyUiPreferences;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->useLangPath($this->app->resourcePath('lang'));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Livewire::addPersistentMiddleware([ApplyUiPreferences::class]);

        $trustedProxies = config('app.trusted_proxies');
        if (is_array($trustedProxies)) {
            $proxies = array_values(array_filter(array_map('trim', $trustedProxies)));
            if ($proxies !== []) {
                TrustProxies::at($proxies);
            }
        } elseif (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $proxies = trim($trustedProxies) === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxies))));

            if ($proxies !== []) {
                TrustProxies::at($proxies);
            }
        }

        if (str_starts_with(strtolower((string) config('app.url')), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
