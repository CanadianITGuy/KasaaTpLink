# Kasaa TpLink (Laravel package)

Installable Laravel 11/12 package to control TP-Link Kasa smart plugs through
the Kasa cloud API. It is a clean rewrite of the standalone PHP 8 controller in
[`CanadianITGuy/KasaaTpLink`](https://github.com/CanadianITGuy/KasaaTpLink):
same API calls, but configuration via `config`/`.env`, dependency injection,
exceptions instead of `exit()`, and an automated test suite.

Requirements: PHP 8.2+, Laravel 11 or 12, `ext-curl` (used by Laravel HTTP client).

## Installation

```bash
composer require canadianitguy/kasaa-tplink
```

The service provider and `Kasa` facade are auto-discovered. Publish the config:

```bash
php artisan vendor:publish --tag=kasa-config
```

Then set your credentials in `.env`:

```dotenv
KASA_EMAIL=your-kasa-account@example.com
KASA_PASSWORD=your-password
KASA_REGION=us
KASA_DEVICE_ID=
KASA_URL=
KASA_TIMEOUT=15
KASA_VERIFY_SSL=true
```

| Setting | Meaning |
|---|---|
| `KASA_EMAIL` / `KASA_PASSWORD` | Kasa cloud account (required) |
| `KASA_REGION` | `us`, `eu`, `apac` or `global` |
| `KASA_URL` | Full endpoint override; wins over `KASA_REGION` |
| `KASA_DEVICE_ID` | Default plug id; leave empty to pass it per call |
| `KASA_TIMEOUT` | Request timeout in seconds |
| `KASA_VERIFY_SSL` | TLS verification; disable only as a temporary workaround |

Region endpoints:

| Region | URL |
|---|---|
| `us` | `https://use1-wap.tplinkcloud.com` |
| `eu` | `https://euw1-wap.tplinkcloud.com` |
| `apac` | `https://aps1-wap.tplinkcloud.com` |
| `global` | `https://wap.tplinkcloud.com` |

## Usage

Via the facade:

```php
use CanadianITGuy\KasaaTpLink\Facades\Kasa;

$devices = Kasa::listDevices();   // array<int, CanadianITGuy\KasaaTpLink\Data\Device>

foreach ($devices as $device) {
    echo $device->alias.' is '.($device->isOn() ? 'ON' : 'OFF').PHP_EOL;
}

Kasa::turnOn();                   // uses KASA_DEVICE_ID
Kasa::turnOff('8006A1B2345678');  // explicit device id
```

Via dependency injection (recommended, and what makes it testable):

```php
use CanadianITGuy\KasaaTpLink\KasaClient;

class PlugController
{
    public function __construct(private readonly KasaClient $kasa)
    {
    }

    public function __invoke()
    {
        return response()->json($this->kasa->turnOn('8006A1B2345678'));
    }
}
```

For several accounts, construct clients directly:

```php
use CanadianITGuy\KasaaTpLink\HttpKasaApiClient;
use CanadianITGuy\KasaaTpLink\KasaClient;

$api = new HttpKasaApiClient(app(\Illuminate\Http\Client\Factory::class));
$client = new KasaClient(
    api: $api,
    email: 'other@example.com',
    password: 'other-password',
    url: KasaClient::urlForRegion('eu'),
    deviceId: '8006A1B2345678',
);
```

### API

| Method | Returns | Description |
|---|---|---|
| `authenticate()` | `string` | Logs in and returns a fresh token |
| `listDevices()` | `array<int, Device>` | All devices on the account |
| `turnOn(?string $id = null)` | `array` | Sets relay state to 1 |
| `turnOff(?string $id = null)` | `array` | Sets relay state to 0 |
| `setRelayState(bool $on, ?string $id = null)` | `array` | Lower-level switch; returns the decoded passthrough result |

`Device` exposes `id`, `alias`, `status`, `isOn()` and `toArray()`.

### Exceptions

All extend `CanadianITGuy\KasaaTpLink\Exceptions\KasaException`:

- `AuthenticationException` — missing credentials, rejected login, no token.
- `ApiException` — transport error, HTTP error, invalid JSON/shape, cloud `error_code`.
- `InvalidDeviceException` — no device id available for a switch action.

Note: a token is requested on every action, as in the original script. There is
no token cache, so revoking a password takes effect immediately.

## Status

**No tests have been executed.** PHP and Composer were not available in the
authoring environment, so the suite below is written but has never been run.
Only static checks were performed: `composer.json` / `phpunit.xml` validity,
PSR-4 namespace-to-path mapping, and delimiter balance across all 15 PHP files.
Run the suite yourself before relying on this package in production.

## Tests

Unit tests mock `KasaApiClientInterface`, so they never contact the Kasa cloud.
Feature tests use Orchestra Testbench to check container bindings and the facade.

```bash
composer install
composer test
```

## Security notes

- Credentials stay in `.env`; no secret is stored in this package.
- TLS verification is **on** by default (the legacy standalone script disabled it).
- The package never calls `exit()`, so it works inside queues, commands, tests
  and HTTP controllers.
- This targets the legacy `tplinkcloud.com` API used by the original script.
  TP-Link may change or retire it; the `KASA_URL` override lets you adapt
  without changing code.

## License and permission

Copyright (c) 2026 CanadianITGuy

You are allowed to use and modify this code. Permission is hereby granted,
free of charge, to any person obtaining a copy of this software and associated
documentation files (the "Software"), to deal in the Software without
restriction, including without limitation the rights to use, copy, modify,
merge, publish, distribute, sublicense, and/or sell copies of the Software,
and to permit persons to whom the Software is furnished to do so, subject to
the following conditions: the above copyright notice and this permission
notice shall be included in all copies or substantial portions of the
Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.

This is the MIT License; the full text is in [LICENSE](LICENSE).
