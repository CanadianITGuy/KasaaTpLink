<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;

class KasaaTpLinkServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/kasa.php', 'kasa');

        $this->app->singleton(KasaApiClientInterface::class, static function (Application $app): KasaApiClientInterface {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('kasa', []);

            return new HttpKasaApiClient(
                $app->make(Factory::class),
                (int) ($config['timeout'] ?? 15),
                (bool) ($config['verify_ssl'] ?? true),
            );
        });

        $this->app->singleton(KasaClient::class, static function (Application $app): KasaClient {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('kasa', []);

            $configuredUrl = $config['url'] ?? null;
            $url = is_string($configuredUrl) && $configuredUrl !== ''
                ? $configuredUrl
                : KasaClient::urlForRegion((string) ($config['region'] ?? 'us'));

            $configuredDevice = $config['device_id'] ?? null;
            $deviceId = ($configuredDevice === null || $configuredDevice === '')
                ? null
                : (string) $configuredDevice;

            return new KasaClient(
                $app->make(KasaApiClientInterface::class),
                (string) ($config['email'] ?? ''),
                (string) ($config['password'] ?? ''),
                $url,
                $deviceId,
                (string) ($config['app_type'] ?? 'Kasa_Android'),
            );
        });

        $this->app->alias(KasaClient::class, 'kasa');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/kasa.php' => config_path('kasa.php'),
            ], 'kasa-config');
        }
    }
}
