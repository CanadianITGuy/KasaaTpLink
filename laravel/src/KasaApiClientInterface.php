<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink;

use CanadianITGuy\KasaaTpLink\Exceptions\ApiException;

interface KasaApiClientInterface
{
    /**
     * POST a JSON payload to the Kasa cloud and return the decoded response.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     *
     * @throws ApiException
     */
    public function post(string $url, array $payload, ?string $token = null): array;
}
