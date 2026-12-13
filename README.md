# Kasaa TpLink

Control TP-Link Kasa smart plugs through the Kasa Cloud API from PHP.

Two implementations are available:

| Option | Path | Requirements | Use case |
|---|---|---|---|
| Standalone controller | `PHP_8/KasaController` | PHP 8+, cURL | A single framework-free file, called from a browser or the CLI |
| Laravel package | [`laravel/`](laravel/README.md) | Laravel 11/12, PHP 8.2+ | Configuration via `.env`, dependency injection, facade, exceptions and tests |

The former PHP 5.4 controller has been removed. Use the PHP 8 file or the
Laravel package instead.

## Features

- Authenticate with Kasa Cloud and retrieve a token.
- List every device linked to the Kasa account.
- Turn a smart plug ON or OFF.
- Fall back to `listDevices` when no `deviceId` is configured.

## Repository layout

| Path | Content |
|---|---|
| `PHP_8/KasaController` | Standalone PHP 8 controller with a simple `?action=` router |
| `laravel/` | Installable Laravel package (config, service provider, facade, DTO, exceptions, tests) |
| `LICENSE` | MIT license for this repository |

## Standalone controller (PHP 8)

### Requirements

- PHP 8.0 or later
- `ext-curl` enabled
- A TP-Link Kasa account and at least one smart plug

### Configuration

Edit the properties at the top of `PHP_8/KasaController`:

```php
private string $email = "your-kasa-email";
private string $password = "your-kasa-password";
private string $url = "https://use1-wap.tplinkcloud.com";
private ?string $deviceId = null; // null lists devices first
```

`deviceId` is optional. When it is empty, `turnOn()` and `turnOff()` list the
devices instead of switching one. Credentials live directly in the source file:
for a real deployment prefer the Laravel package, which reads them from `.env`.

### Cloud endpoints

| Region | URL |
|---|---|
| North America (US, CA) | `https://use1-wap.tplinkcloud.com` |
| Europe | `https://euw1-wap.tplinkcloud.com` |
| Asia-Pacific | `https://aps1-wap.tplinkcloud.com` |
| Global fallback | `https://wap.tplinkcloud.com` |

### Usage

The file includes a small router at the bottom. Call it from a browser or the
CLI:

```text
http://yourserver/KasaController?action=listDevices
http://yourserver/KasaController?action=turnOn
http://yourserver/KasaController?action=turnOff
```

### Example responses

List devices:

```json
{
  "error_code": 0,
  "result": {
    "deviceList": [
      { "deviceId": "8006A1B2345678", "alias": "Living Room Plug", "status": 1 }
    ]
  }
}
```

Turn ON / OFF (simplified):

```json
{
  "message": "Device turned ON successfully",
  "datetime": "2025-10-04 12:30:00",
  "result": { "error_code": 0 }
}
```

### Notes

- TLS verification is enabled in the PHP 8 controller.
- The router dispatches any public method named by `$_GET['action']`. Do not
  expose it on the public internet: put it behind authentication or an IP
  allowlist, or call the Laravel package from your own controller instead.
- This targets the legacy `tplinkcloud.com` API. TP-Link may change or retire
  it without notice.

## Laravel package

The package lives in [`laravel/`](laravel/README.md). It is not published on
Packagist; add it to your Laravel application as a path repository:

```json
{
  "repositories": [
    { "type": "path", "url": "../KasaaTpLink/laravel" }
  ]
}
```

```bash
composer require canadianitguy/kasaa-tplink:@dev
php artisan vendor:publish --tag=kasa-config
```

Set `KASA_EMAIL`, `KASA_PASSWORD`, `KASA_REGION` and optionally `KASA_DEVICE_ID`
in `.env`, then use the facade or inject `KasaClient`:

```php
use CanadianITGuy\KasaaTpLink\Facades\Kasa;

$devices = Kasa::listDevices();
Kasa::turnOn('8006A1B2345678');
Kasa::turnOff('8006A1B2345678');
```

The test suite (PHPUnit + Orchestra Testbench) is included, but **no tests have
been executed** yet: PHP and Composer were unavailable when it was written.
See [`laravel/README.md`](laravel/README.md#status) for details.

## Security

- Never commit real Kasa credentials. Use environment variables.
- Keep TLS verification enabled in production.
- Restrict access to anything that can switch a device on or off.
- Gamban-style third-party blockers or VPNs on the same machine may interfere
  with the cloud endpoint; check DNS and network rules if calls fail.

## License

This project is free to use and modify, under the MIT License. See [LICENSE](LICENSE).
