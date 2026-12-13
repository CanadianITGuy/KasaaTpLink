<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink\Tests\Feature;

use CanadianITGuy\KasaaTpLink\Facades\Kasa;
use CanadianITGuy\KasaaTpLink\KasaApiClientInterface;
use CanadianITGuy\KasaaTpLink\KasaClient;
use CanadianITGuy\KasaaTpLink\KasaaTpLinkServiceProvider;
use Orchestra\Testbench\TestCase;

final class ServiceProviderTest extends TestCase
{
    /**
     * @param \Illuminate\Foundation\Application $app
     *
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [KasaaTpLinkServiceProvider::class];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     *
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return ['Kasa' => Kasa::class];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('kasa.email', 'me@example.test');
        $app['config']->set('kasa.password', 'secret');
        $app['config']->set('kasa.device_id', 'DEV1');
    }

    public function test_client_and_api_are_bound_as_singletons(): void
    {
        $client = $this->app->make(KasaClient::class);
        $api = $this->app->make(KasaApiClientInterface::class);

        self::assertInstanceOf(KasaClient::class, $client);
        self::assertInstanceOf(KasaApiClientInterface::class, $api);
        self::assertSame($client, $this->app->make(KasaClient::class));
        self::assertSame($api, $this->app->make(KasaApiClientInterface::class));
        self::assertSame($client, $this->app->make('kasa'));
    }

    public function test_facade_resolves_the_client(): void
    {
        self::assertInstanceOf(KasaClient::class, Kasa::getFacadeRoot());
    }

    public function test_default_config_is_merged(): void
    {
        self::assertSame(15, $this->app['config']->get('kasa.timeout'));
        self::assertTrue($this->app['config']->get('kasa.verify_ssl'));
        self::assertSame('us', $this->app['config']->get('kasa.region'));
    }
}
