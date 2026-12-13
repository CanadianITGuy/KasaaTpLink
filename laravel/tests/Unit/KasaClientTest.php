<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink\Tests\Unit;

use CanadianITGuy\KasaaTpLink\Exceptions\ApiException;
use CanadianITGuy\KasaaTpLink\Exceptions\AuthenticationException;
use CanadianITGuy\KasaaTpLink\Exceptions\InvalidDeviceException;
use CanadianITGuy\KasaaTpLink\KasaApiClientInterface;
use CanadianITGuy\KasaaTpLink\KasaClient;
use CanadianITGuy\KasaaTpLink\Tests\Support\RecordingApiClient;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class KasaClientTest extends TestCase
{
    private const URL = 'https://example.test';

    public function test_authenticate_sends_expected_login_payload_and_returns_token(): void
    {
        $api = $this->createMock(KasaApiClientInterface::class);

        $api->expects($this->once())
            ->method('post')
            ->with(
                self::URL,
                $this->callback(function (array $payload): bool {
                    self::assertSame('login', $payload['method']);
                    self::assertSame('Kasa_Android', $payload['params']['appType']);
                    self::assertSame('me@example.test', $payload['params']['cloudUserName']);
                    self::assertSame('secret', $payload['params']['cloudPassword']);
                    self::assertMatchesRegularExpression(
                        '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
                        $payload['params']['terminalUUID']
                    );

                    return true;
                }),
                null
            )
            ->willReturn(['error_code' => 0, 'result' => ['token' => 'tok']]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL);

        self::assertSame('tok', $client->authenticate());
    }

    public function test_authenticate_rejects_login_error_code(): void
    {
        $api = $this->createMock(KasaApiClientInterface::class);
        $api->method('post')->willReturn(['error_code' => 1001, 'result' => []]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('error_code: 1001');

        $client->authenticate();
    }

    public function test_authenticate_rejects_missing_token(): void
    {
        $api = $this->createMock(KasaApiClientInterface::class);
        $api->method('post')->willReturn(['error_code' => 0, 'result' => []]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('did not return a token');

        $client->authenticate();
    }

    public function test_authenticate_rejects_missing_credentials_without_network_call(): void
    {
        $api = $this->createMock(KasaApiClientInterface::class);
        $api->expects($this->never())->method('post');

        $client = new KasaClient($api, '', '', self::URL);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('KASA_EMAIL');

        $client->authenticate();
    }

    public function test_list_devices_maps_dtos_and_reuses_token(): void
    {
        $api = new RecordingApiClient([
            ['error_code' => 0, 'result' => ['token' => 'tok']],
            [
                'error_code' => 0,
                'result' => [
                    'deviceList' => [
                        ['deviceId' => 'A1', 'alias' => 'Living room', 'status' => 1],
                        ['deviceId' => 'B2', 'alias' => 'Kitchen', 'status' => 0],
                    ],
                ],
            ],
        ]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL);
        $devices = $client->listDevices();

        self::assertCount(2, $devices);
        self::assertSame('A1', $devices[0]->id);
        self::assertSame('Living room', $devices[0]->alias);
        self::assertTrue($devices[0]->isOn());
        self::assertFalse($devices[1]->isOn());
        self::assertSame('getDeviceList', $api->calls[1]['payload']['method']);
        self::assertSame('tok', $api->calls[1]['token']);
        self::assertSame(self::URL, $api->calls[1]['url']);
    }

    public function test_list_devices_handles_empty_device_list(): void
    {
        $api = new RecordingApiClient([
            ['error_code' => 0, 'result' => ['token' => 'tok']],
            ['error_code' => 0, 'result' => ['deviceList' => []]],
        ]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL);

        self::assertSame([], $client->listDevices());
    }

    public function test_list_devices_propagates_api_error(): void
    {
        $api = new RecordingApiClient([
            ['error_code' => 0, 'result' => ['token' => 'tok']],
            ['error_code' => -1001, 'result' => []],
        ]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('getDeviceList failed');

        $client->listDevices();
    }

    public function test_turn_on_uses_default_device_and_sends_state_one(): void
    {
        $api = new RecordingApiClient([
            ['error_code' => 0, 'result' => ['token' => 'tok']],
            [
                'error_code' => 0,
                'result' => [
                    'responseData' => json_encode([
                        'system' => ['set_relay_state' => ['err_code' => 0]],
                    ]),
                ],
            ],
        ]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL, 'DEV1');
        $result = $client->turnOn();

        $payload = $api->calls[1]['payload'];
        self::assertSame('passthrough', $payload['method']);
        self::assertSame('DEV1', $payload['params']['deviceId']);
        self::assertSame(
            ['system' => ['set_relay_state' => ['state' => 1]]],
            json_decode($payload['params']['requestData'], true)
        );
        self::assertSame('tok', $api->calls[1]['token']);
        self::assertSame(0, $result['system']['set_relay_state']['err_code']);
    }

    public function test_turn_off_accepts_explicit_device_id_and_sends_state_zero(): void
    {
        $api = new RecordingApiClient([
            ['error_code' => 0, 'result' => ['token' => 'tok']],
            [
                'error_code' => 0,
                'result' => [
                    'responseData' => json_encode([
                        'system' => ['set_relay_state' => ['err_code' => 0]],
                    ]),
                ],
            ],
        ]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL, 'DEFAULT');
        $client->turnOff('OVERRIDE');

        self::assertSame('OVERRIDE', $api->calls[1]['payload']['params']['deviceId']);
        self::assertSame(
            ['system' => ['set_relay_state' => ['state' => 0]]],
            json_decode($api->calls[1]['payload']['params']['requestData'], true)
        );
    }

    public function test_set_relay_state_requires_a_device_id(): void
    {
        $api = $this->createMock(KasaApiClientInterface::class);
        $api->expects($this->never())->method('post');

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL);

        $this->expectException(InvalidDeviceException::class);
        $this->expectExceptionMessage('KASA_DEVICE_ID');

        $client->setRelayState(true);
    }

    public function test_set_relay_state_detects_nested_error_code(): void
    {
        $api = new RecordingApiClient([
            ['error_code' => 0, 'result' => ['token' => 'tok']],
            [
                'error_code' => 0,
                'result' => [
                    'responseData' => json_encode([
                        'system' => ['set_relay_state' => ['err_code' => -1]],
                    ]),
                ],
            ],
        ]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL, 'DEV1');

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('set_relay_state failed');

        $client->setRelayState(true);
    }

    public function test_set_relay_state_tolerates_missing_response_data(): void
    {
        $api = new RecordingApiClient([
            ['error_code' => 0, 'result' => ['token' => 'tok']],
            ['error_code' => 0, 'result' => []],
        ]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL, 'DEV1');

        self::assertSame([], $client->setRelayState(true));
    }

    public function test_set_relay_state_accepts_object_response_data(): void
    {
        $api = new RecordingApiClient([
            ['error_code' => 0, 'result' => ['token' => 'tok']],
            [
                'error_code' => 0,
                'result' => [
                    'responseData' => [
                        'system' => ['set_relay_state' => ['err_code' => 0]],
                    ],
                ],
            ],
        ]);

        $client = new KasaClient($api, 'me@example.test', 'secret', self::URL, 'DEV1');

        self::assertSame(0, $client->turnOn()['system']['set_relay_state']['err_code']);
    }

    public function test_url_for_region_maps_known_regions(): void
    {
        self::assertSame('https://use1-wap.tplinkcloud.com', KasaClient::urlForRegion('us'));
        self::assertSame('https://euw1-wap.tplinkcloud.com', KasaClient::urlForRegion('EU'));
        self::assertSame('https://aps1-wap.tplinkcloud.com', KasaClient::urlForRegion('apac'));
        self::assertSame('https://wap.tplinkcloud.com', KasaClient::urlForRegion('global'));
    }

    public function test_url_for_region_rejects_unknown_region(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown Kasa region');

        KasaClient::urlForRegion('mars');
    }
}
