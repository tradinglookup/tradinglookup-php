<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class MarketHoursDataset
{
    /**
     * @param list<ExchangeSchedule> $exchanges
     */
    public function __construct(
        public readonly ?string $asOf,
        public readonly string $license,
        public readonly string $canonicalUrl,
        public readonly array $exchanges
    ) {
    }
}
