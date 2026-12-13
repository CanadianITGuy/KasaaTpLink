<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink;

use CanadianITGuy\KasaaTpLink\Data\Device;
use CanadianITGuy\KasaaTpLink\Exceptions\ApiException;
use CanadianITGuy\KasaaTpLink\Exceptions\AuthenticationException;
use CanadianITGuy\KasaaTpLink\Exceptions\InvalidDeviceException;
use InvalidArgumentException;

final class KasaClient
{
    /** @var array<string, string> */
    public const REGIONS = [
        'us' => 'https://use1-wap.tplinkcloud.com',
        'eu' => 'https://euw1-wap.tplinkcloud.com',
        'apac' => 'https://aps1-wap.tplinkcloud.com',
        'global' => 'https://wap.tplinkcloud.com',
    ];

    public function __construct(
        private readonly KasaApiClientInterface $api,
        private readonly string $email,
        private readonly string $password,
        private readonly string $url = 'https://use1-wap.tplinkcloud.com',
        private readonly ?string $deviceId = null,
        private readonly string $appType = 'Kasa_Android',
    ) {
    }

    public static function urlForRegion(string $region): string
    {
        $key = strtolower($region);

        if (! isset(self::REGIONS[$key])) {
            throw new InvalidArgumentException(
                sprintf('Unknown Kasa region [%s]. Expected one of: %s.', $region, implode(', ', array_keys(self::REGIONS)))
            );
        }

        return self::REGIONS[$key];
    }

    /**
     * Log in and return a fresh token.
     *
     * @throws AuthenticationException
     * @throws ApiException
     */
    public function authenticate(): string
    {
        if ($this->email === '' || $this->password === '') {
            throw AuthenticationException::missingCredentials();
        }

        $response = $this->api->post($this->url, [
            'method' => 'login',
            'params' => [
                'appType' => $this->appType,
                'cloudUserName' => $this->email,
                'cloudPassword' => $this->password,
                'terminalUUID' => $this->terminalUuid(),
            ],
        ]);

        $code = (int) ($response['error_code'] ?? 0);

        if ($code !== 0) {
            throw AuthenticationException::errorCode($code);
        }

        $token = $response['result']['token'] ?? null;

        if (! is_string($token) || $token === '') {
            throw AuthenticationException::noToken();
        }

        return $token;
    }

    /**
     * @return array<int, Device>
     *
     * @throws AuthenticationException
     * @throws ApiException
     */
    public function listDevices(): array
    {
        $token = $this->authenticate();

        $response = $this->api->post($this->url, ['method' => 'getDeviceList'], $token);
        $this->guard($response, 'getDeviceList');

        $devices = $response['result']['deviceList'] ?? [];

        if (! is_array($devices)) {
            throw ApiException::invalidShape('getDeviceList');
        }

        return array_map(
            static fn (mixed $item): Device => Device::fromArray((array) $item),
            array_values($devices)
        );
    }

    /**
     * @return array<string, mixed> The decoded passthrough result.
     *
     * @throws AuthenticationException
     * @throws ApiException
     * @throws InvalidDeviceException
     */
    public function turnOn(?string $deviceId = null): array
    {
        return $this->setRelayState(true, $deviceId);
    }

    /**
     * @return array<string, mixed> The decoded passthrough result.
     *
     * @throws AuthenticationException
     * @throws ApiException
     * @throws InvalidDeviceException
     */
    public function turnOff(?string $deviceId = null): array
    {
        return $this->setRelayState(false, $deviceId);
    }

    /**
     * @return array<string, mixed> The decoded passthrough result.
     *
     * @throws AuthenticationException
     * @throws ApiException
     * @throws InvalidDeviceException
     */
    public function setRelayState(bool $on, ?string $deviceId = null): array
    {
        $id = $deviceId ?? $this->deviceId;

        if ($id === null || $id === '') {
            throw InvalidDeviceException::missing();
        }

        $token = $this->authenticate();

        $payload = [
            'method' => 'passthrough',
            'params' => [
                'deviceId' => $id,
                'requestData' => json_encode([
                    'system' => ['set_relay_state' => ['state' => $on ? 1 : 0]],
                ], JSON_THROW_ON_ERROR),
            ],
        ];

        $response = $this->api->post($this->url, $payload, $token);
        $this->guard($response, 'passthrough');

        $decoded = $this->decodeResponseData($response);

        $errorCode = $decoded['system']['set_relay_state']['err_code'] ?? null;

        if ($errorCode !== null && (int) $errorCode !== 0) {
            throw ApiException::errorCode((int) $errorCode, 'set_relay_state');
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed> $response
     */
    private function guard(array $response, string $context): void
    {
        $code = (int) ($response['error_code'] ?? 0);

        if ($code !== 0) {
            throw ApiException::errorCode($code, $context);
        }
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return array<string, mixed>
     */
    private function decodeResponseData(array $response): array
    {
        $raw = $response['result']['responseData'] ?? null;

        if ($raw === null || $raw === '') {
            return [];
        }

        // The API returns either a JSON string or an object, depending on
        // whether requestData was sent stringified or as a nested object.
        if (is_array($raw)) {
            return $raw;
        }

        if (! is_string($raw)) {
            throw ApiException::invalidShape('responseData');
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            throw ApiException::invalidJson('responseData');
        }

        return $decoded;
    }

    private function terminalUuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
