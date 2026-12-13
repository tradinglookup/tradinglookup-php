<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class ExchangeSchedule
{
    /**
     * @param list<ExchangeSession> $sessions
     * @param list<ExchangeHoliday> $holidays
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly string $shortName,
        public readonly string $country,
        public readonly string $timezone,
        public readonly string $hoursNote,
        public readonly string $weekdays,
        public readonly array $sessions,
        public readonly array $holidays,
        public readonly array $raw
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $sessions = [];
        if (isset($data['sessions']) && is_array($data['sessions'])) {
            foreach ($data['sessions'] as $row) {
                if (is_array($row)) {
                    $sessions[] = ExchangeSession::fromArray($row);
                }
            }
        }

        $holidays = [];
        if (isset($data['holidays']) && is_array($data['holidays'])) {
            foreach ($data['holidays'] as $row) {
                if (is_array($row)) {
                    $holidays[] = ExchangeHoliday::fromArray($row);
                }
            }
        }

        return new self(
            slug: (string) ($data['slug'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            shortName: (string) ($data['short'] ?? ''),
            country: (string) ($data['country'] ?? ''),
            timezone: (string) ($data['tz'] ?? ''),
            hoursNote: (string) ($data['hours_note'] ?? ''),
            weekdays: (string) ($data['weekdays'] ?? ''),
            sessions: $sessions,
            holidays: $holidays,
            raw: $data
        );
    }
}
