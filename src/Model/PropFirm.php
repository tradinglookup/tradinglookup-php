<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class PropFirm
{
    /**
     * @param list<string> $platforms
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly string $market,
        public readonly ?string $website,
        public readonly ?string $factsPage,
        public readonly ?string $checked,
        public readonly ?string $profitSplit,
        public readonly ?string $drawdown,
        public readonly ?string $consistencyRule,
        public readonly ?string $timeLimit,
        public readonly ?string $usResidents,
        public readonly bool $hasOnchainPayoutProof,
        public readonly array $platforms,
        public readonly array $raw
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $platforms = [];
        if (isset($data['platforms']) && is_array($data['platforms'])) {
            foreach ($data['platforms'] as $item) {
                if (is_string($item) && $item !== '') {
                    $platforms[] = $item;
                }
            }
        }

        return new self(
            slug: (string) ($data['slug'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            market: (string) ($data['market'] ?? ''),
            website: isset($data['website']) && is_string($data['website']) ? $data['website'] : null,
            factsPage: isset($data['facts_page']) && is_string($data['facts_page']) ? $data['facts_page'] : null,
            checked: isset($data['checked']) && is_string($data['checked']) ? $data['checked'] : null,
            profitSplit: isset($data['profit_split']) && is_string($data['profit_split']) ? $data['profit_split'] : null,
            drawdown: isset($data['drawdown']) && is_string($data['drawdown']) ? $data['drawdown'] : null,
            consistencyRule: isset($data['consistency_rule']) && is_string($data['consistency_rule']) ? $data['consistency_rule'] : null,
            timeLimit: isset($data['time_limit']) && is_string($data['time_limit']) ? $data['time_limit'] : null,
            usResidents: isset($data['us_residents']) && is_string($data['us_residents']) ? $data['us_residents'] : null,
            hasOnchainPayoutProof: (bool) ($data['has_onchain_payout_proof'] ?? false),
            platforms: $platforms,
            raw: $data
        );
    }
}
