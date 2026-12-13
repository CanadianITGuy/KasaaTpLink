<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink\Tests\Support;

use CanadianITGuy\KasaaTpLink\KasaApiClientInterface;
use LogicException;

final class RecordingApiClient implements KasaApiClientInterface
{
    /** @var array<int, array{url: string, payload: array<string, mixed>, token: string|null}> */
    public array $calls = [];

    /**
     * @param array<int, array<string, mixed>> $responses
     */
    public function __construct(private array $responses)
    {
    }

    public function post(string $url, array $payload, ?string $token = null): array
    {
        $this->calls[] = [
            'url' => $url,
            'payload' => $payload,
            'token' => $token,
        ];

        if ($this->responses === []) {
            throw new LogicException('No queued response left in RecordingApiClient.');
        }

        return array_shift($this->responses);
    }
}
