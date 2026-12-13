<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink\Facades;

use CanadianITGuy\KasaaTpLink\KasaClient;
use Illuminate\Support\Facades\Facade;

/**
 * @method static string authenticate()
 * @method static array<int, \CanadianITGuy\KasaaTpLink\Data\Device> listDevices()
 * @method static array<string, mixed> turnOn(?string $deviceId = null)
 * @method static array<string, mixed> turnOff(?string $deviceId = null)
 * @method static array<string, mixed> setRelayState(bool $on, ?string $deviceId = null)
 *
 * @see KasaClient
 */
class Kasa extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return KasaClient::class;
    }
}
