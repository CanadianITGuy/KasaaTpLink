<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink\Tests\Unit;

use CanadianITGuy\KasaaTpLink\Data\Device;
use PHPUnit\Framework\TestCase;

final class DeviceTest extends TestCase
{
    public function test_from_array_maps_kasa_fields(): void
    {
        $raw = [
            'deviceId' => '8006A1B2345678',
            'alias' => 'Living Room Plug',
            'status' => 1,
            'model' => 'HS100',
        ];

        $device = Device::fromArray($raw);

        self::assertSame('8006A1B2345678', $device->id);
        self::assertSame('Living Room Plug', $device->alias);
        self::assertSame(1, $device->status);
        self::assertTrue($device->isOn());
        self::assertSame($raw, $device->toArray());
    }

    public function test_from_array_defaults_missing_fields(): void
    {
        $device = Device::fromArray([]);

        self::assertSame('', $device->id);
        self::assertSame('', $device->alias);
        self::assertSame(0, $device->status);
        self::assertFalse($device->isOn());
    }

    public function test_from_array_casts_string_status(): void
    {
        self::assertTrue(Device::fromArray(['status' => '1'])->isOn());
    }
}
