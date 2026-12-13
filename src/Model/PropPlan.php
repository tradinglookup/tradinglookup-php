<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class PropPlan
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $firm,
        public readonly string $plan,
        public readonly ?int $accountSizeUsd,
        public readonly ?float $priceUsd,
        public readonly ?float $activationFeeUsd,
        public readonly ?float $costToFundedUsd,
        public readonly ?string $billing,
        public readonly ?string $drawdown,
        public readonly ?string $profitSplit,
        public readonly ?string $steps,
        public readonly array $raw
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            firm: (string) ($data['firm'] ?? ''),
            plan: (string) ($data['plan'] ?? ''),
            accountSizeUsd: isset($data['account_size_usd']) && is_numeric($data['account_size_usd'])
                ? (int) $data['account_size_usd']
                : null,
            priceUsd: isset($data['price_usd']) && is_numeric($data['price_usd'])
                ? (float) $data['price_usd']
                : null,
            activationFeeUsd: isset($data['activation_fee_usd']) && is_numeric($data['activation_fee_usd'])
                ? (float) $data['activation_fee_usd']
                : null,
            costToFundedUsd: isset($data['cost_to_funded_usd']) && is_numeric($data['cost_to_funded_usd'])
                ? (float) $data['cost_to_funded_usd']
                : null,
            billing: isset($data['billing']) && is_string($data['billing']) ? $data['billing'] : null,
            drawdown: isset($data['drawdown']) && is_string($data['drawdown']) ? $data['drawdown'] : null,
            profitSplit: isset($data['profit_split']) && is_string($data['profit_split']) ? $data['profit_split'] : null,
            steps: isset($data['steps']) && is_string($data['steps']) ? $data['steps'] : null,
            raw: $data
        );
    }
}
