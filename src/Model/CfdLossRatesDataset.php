<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class CfdLossRatesDataset
{
    /**
     * @param list<CfdBrokerLossRate> $brokers
     */
    public function __construct(
        public readonly string $riskWarning,
        public readonly ?string $updated,
        public readonly ?string $about,
        public readonly string $license,
        public readonly string $sourcePage,
        public readonly int $count,
        public readonly array $brokers
    ) {
    }
}
