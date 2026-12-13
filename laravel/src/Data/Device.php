<?php

declare(strict_types=1);

namespace CanadianITGuy\KasaaTpLink\Data;

final class Device
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $alias,
        public readonly int $status,
        public readonly array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['deviceId'] ?? ''),
            alias: (string) ($data['alias'] ?? ''),
            status: (int) ($data['status'] ?? 0),
            raw: $data,
        );
    }

    public function isOn(): bool
    {
        return $this->status === 1;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw;
    }
}
