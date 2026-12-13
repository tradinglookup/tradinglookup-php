<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class CfdBrokerLossRate
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $broker,
        public readonly string $slug,
        public readonly ?float $lossPct,
        public readonly ?string $legalEntity,
        public readonly bool $entityConfirmed,
        public readonly ?string $regulator,
        public readonly ?string $warningText,
        public readonly ?string $checked,
        public readonly ?string $sourceUrl,
        public readonly ?string $pageUrl,
        public readonly array $raw
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            broker: (string) ($data['broker'] ?? ''),
            slug: (string) ($data['slug'] ?? ''),
            lossPct: isset($data['loss_pct']) && is_numeric($data['loss_pct'])
                ? (float) $data['loss_pct']
                : null,
            legalEntity: isset($data['legal_entity']) && is_string($data['legal_entity'])
                ? $data['legal_entity']
                : null,
            entityConfirmed: (bool) ($data['entity_confirmed'] ?? false),
            regulator: isset($data['regulator']) && is_string($data['regulator']) ? $data['regulator'] : null,
            warningText: isset($data['warning_text']) && is_string($data['warning_text'])
                ? $data['warning_text']
                : null,
            checked: isset($data['checked']) && is_string($data['checked']) ? $data['checked'] : null,
            sourceUrl: isset($data['source_url']) && is_string($data['source_url']) ? $data['source_url'] : null,
            pageUrl: isset($data['page_url']) && is_string($data['page_url']) ? $data['page_url'] : null,
            raw: $data
        );
    }
}
