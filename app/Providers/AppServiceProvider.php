<?php

namespace App\Providers;

use App\Services\JwtService;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(JwtService::class, function ($app) {
            /** @var Repository $config */
            $config = $app['config'];

            $jwtConfig = $config->get('services.jwt', []);

            return new JwtService(
                (string) ($jwtConfig['secret'] ?? ''),
                (int) ($jwtConfig['ttl'] ?? 1440),
                (int) ($jwtConfig['invitation_ttl'] ?? 1440),
            );
        });
    }

    public function boot(): void
    {
    }
}
