<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink\Exceptions;

final class InvalidDeviceException extends KasaException
{
    public static function missing(): self
    {
        return new self('No Kasa device id configured. Set KASA_DEVICE_ID or pass a device id explicitly.');
    }
}
