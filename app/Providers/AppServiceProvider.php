<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Ленивые загрузки и опечатки в атрибутах ловим в разработке, а не в проде.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Ключ доступа к заявке: только латиница, цифры и дефис.
        Route::pattern('order', '[A-Za-z0-9-]{8,64}');

        // X-Forwarded-* принимаем только от известных прокси: иначе любой клиент
        // подставит себе новый IP в заголовке и обойдёт ограничение частоты.
        $proxies = trim((string) config('app.trusted_proxies'));
        if ($proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Ограничение частоты заодно мешает перебирать ключи доступа.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(
            (int) config('app.api_rate_limit', 60),
        )->by($request->ip()));
    }
}
