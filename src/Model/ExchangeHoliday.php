<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class ExchangeHoliday
{
    public function __construct(
        public readonly string $date,
        public readonly string $name
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            date: (string) ($data['date'] ?? ''),
            name: (string) ($data['name'] ?? '')
        );
    }
}
