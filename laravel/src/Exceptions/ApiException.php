<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink\Exceptions;

use Throwable;

final class ApiException extends KasaException
{
    public static function transport(string $message, ?Throwable $previous = null): self
    {
        return new self('Kasa request failed: '.$message, 0, $previous);
    }

    public static function http(int $status, string $url): self
    {
        return new self(sprintf('Kasa request to %s returned HTTP %d.', $url, $status));
    }

    public static function invalidJson(string $context): self
    {
        return new self(sprintf('Kasa response for %s is not valid JSON.', $context));
    }

    public static function invalidShape(string $context): self
    {
        return new self(sprintf('Kasa response for %s has an unexpected shape.', $context));
    }

    public static function errorCode(int $code, string $context): self
    {
        return new self(sprintf('Kasa %s failed (error_code: %d).', $context, $code));
    }
}
