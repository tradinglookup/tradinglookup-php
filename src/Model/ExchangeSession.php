<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class ExchangeSession
{
    public function __construct(
        public readonly string $name,
        public readonly string $open,
        public readonly string $close,
        public readonly ?string $days = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) ($data['name'] ?? ''),
            open: (string) ($data['open'] ?? ''),
            close: (string) ($data['close'] ?? ''),
            days: isset($data['days']) && is_string($data['days']) ? $data['days'] : null
        );
    }
}
