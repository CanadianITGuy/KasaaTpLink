<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink\Exceptions;

final class AuthenticationException extends KasaException
{
    public static function missingCredentials(): self
    {
        return new self('Kasa credentials are missing. Set KASA_EMAIL and KASA_PASSWORD.');
    }

    public static function errorCode(int $code): self
    {
        return new self(sprintf('Kasa login rejected (error_code: %d).', $code));
    }

    public static function noToken(): self
    {
        return new self('Kasa login did not return a token.');
    }
}
