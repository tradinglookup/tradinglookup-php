<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class PropFirmsDataset
{
    /**
     * @param array<string, PropFirm> $firms
     * @param list<PropPlan> $plans
     */
    public function __construct(
        public readonly string $market,
        public readonly ?string $updated,
        public readonly ?string $about,
        public readonly string $license,
        public readonly string $canonicalUrl,
        public readonly array $firms,
        public readonly array $plans
    ) {
    }
}
