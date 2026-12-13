<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class EconomicRelease
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $eventId,
        public readonly string $date,
        public readonly ?string $timeLocal,
        public readonly ?string $timezone,
        public readonly ?string $datetimeUtc,
        public readonly string $eventSlug,
        public readonly string $eventName,
        public readonly ?string $shortName,
        public readonly ?string $agency,
        public readonly ?string $country,
        public readonly ?string $currency,
        public readonly ?string $impact,
        public readonly ?string $period,
        public readonly ?string $officialSourceUrl,
        public readonly ?string $pageUrl,
        public readonly ?string $checked,
        public readonly array $raw
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            eventId: (string) ($data['event_id'] ?? ''),
            date: (string) ($data['date'] ?? ''),
            timeLocal: isset($data['time_local']) && is_string($data['time_local']) ? $data['time_local'] : null,
            timezone: isset($data['tz']) && is_string($data['tz']) ? $data['tz'] : null,
            datetimeUtc: isset($data['datetime_utc']) && is_string($data['datetime_utc']) ? $data['datetime_utc'] : null,
            eventSlug: (string) ($data['event_slug'] ?? ''),
            eventName: (string) ($data['event_name'] ?? ''),
            shortName: isset($data['short']) && is_string($data['short']) ? $data['short'] : null,
            agency: isset($data['agency']) && is_string($data['agency']) ? $data['agency'] : null,
            country: isset($data['country']) && is_string($data['country']) ? $data['country'] : null,
            currency: isset($data['currency']) && is_string($data['currency']) ? $data['currency'] : null,
            impact: isset($data['impact']) && is_string($data['impact']) ? $data['impact'] : null,
            period: isset($data['period']) && is_string($data['period']) ? $data['period'] : null,
            officialSourceUrl: isset($data['official_source_url']) && is_string($data['official_source_url'])
                ? $data['official_source_url']
                : null,
            pageUrl: isset($data['page_url']) && is_string($data['page_url']) ? $data['page_url'] : null,
            checked: isset($data['checked']) && is_string($data['checked']) ? $data['checked'] : null,
            raw: $data
        );
    }
}
