<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink;

use CanadianITGuy\KasaaTpLink\Exceptions\ApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;

final class HttpKasaApiClient implements KasaApiClientInterface
{
    public function __construct(
        private readonly Factory $http,
        private readonly int $timeout = 15,
        private readonly bool $verifySsl = true,
    ) {
    }

    public function post(string $url, array $payload, ?string $token = null): array
    {
        try {
            $response = $this->request($token)->post($url, $payload);
        } catch (ConnectionException $exception) {
            throw ApiException::transport($exception->getMessage(), $exception);
        }

        if (! $response->successful()) {
            throw ApiException::http($response->status(), $url);
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw ApiException::invalidJson($url);
        }

        return $json;
    }

    private function request(?string $token): PendingRequest
    {
        $request = $this->http
            ->asJson()
            ->acceptJson()
            ->timeout($this->timeout);

        if (! $this->verifySsl) {
            $request->withoutVerifying();
        }

        if ($token !== null && $token !== '') {
            $request->withQuery(['token' => $token]);
        }

        return $request;
    }
}
