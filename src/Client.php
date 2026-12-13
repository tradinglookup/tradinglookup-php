<?php

declare(strict_types=1);

namespace TradingLookup;

use JsonException;
use TradingLookup\Exception\HttpException;
use TradingLookup\Exception\InvalidArgumentException;
use TradingLookup\Exception\TradingLookupException;
use TradingLookup\Model\CfdBrokerLossRate;
use TradingLookup\Model\CfdLossRatesDataset;
use TradingLookup\Model\EconomicCalendarDataset;
use TradingLookup\Model\EconomicRelease;
use TradingLookup\Model\ExchangeSchedule;
use TradingLookup\Model\MarketHoursDataset;
use TradingLookup\Model\PropFirm;
use TradingLookup\Model\PropFirmsDataset;
use TradingLookup\Model\PropPlan;
use TradingLookup\Model\UkCryptoLicenceDataset;
use TradingLookup\Model\UkCryptoLicenceRecord;
use TradingLookup\Transport\NativeHttpTransport;
use TradingLookup\Transport\TransportInterface;

/**
 * Read-only client for TradingLookup CC BY 4.0 open financial datasets.
 *
 * Canonical open data hub: https://tradinglookup.com/data/
 * Model Context Protocol server: https://tradinglookup.com/mcp
 */
final class Client
{
    public const VERSION = '0.1.0';
    public const DEFAULT_BASE_URL = 'https://tradinglookup.com';
    public const CC_BY_4_0_LICENSE = 'https://creativecommons.org/licenses/by/4.0/';
    public const CFD_RISK_WARNING = 'CFDs are complex instruments and come with a high risk of losing money rapidly due to leverage.';

    /** @var list<string> */
    public const PROP_MARKETS = ['futures', 'forex', 'crypto'];

    private readonly string $baseUrl;
    private readonly TransportInterface $transport;
    private readonly float $timeoutSeconds;
    private readonly string $userAgent;

    public function __construct(
        ?TransportInterface $transport = null,
        string $baseUrl = self::DEFAULT_BASE_URL,
        float $timeoutSeconds = 15.0,
        ?string $userAgent = null
    ) {
        $trimmedBase = rtrim(trim($baseUrl), '/');
        if ($trimmedBase === '') {
            throw new InvalidArgumentException('Base URL must be a non-empty string.');
        }
        if ($timeoutSeconds <= 0.0) {
            throw new InvalidArgumentException('Timeout must be greater than zero.');
        }

        $this->baseUrl = $trimmedBase;
        $this->transport = $transport ?? new NativeHttpTransport();
        $this->timeoutSeconds = $timeoutSeconds;
        $this->userAgent = $userAgent ?? ('tradinglookup-php/' . self::VERSION);
    }

    /**
     * Fetch the master CC BY 4.0 dataset catalog from /data/catalog.json.
     *
     * @see https://tradinglookup.com/data/
     * @return array<string, mixed>
     */
    public function getCatalog(): array
    {
        return $this->getJson('/data/catalog.json');
    }

    /**
     * Fetch prop firm rules and plans from /data/agent/prop-plans/{market}.json.
     *
     * @see https://tradinglookup.com/prop-firms/
     * @see https://tradinglookup.com/prop-firms/tools/
     */
    public function getPropFirms(
        string $market = 'futures',
        ?string $firm = null,
        ?int $accountSizeUsd = null
    ): PropFirmsDataset {
        $normalizedMarket = strtolower(trim($market));
        if (!in_array($normalizedMarket, self::PROP_MARKETS, true)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Unsupported prop market "%s". Expected one of: %s.',
                    $market,
                    implode(', ', self::PROP_MARKETS)
                )
            );
        }

        $payload = $this->getJson('/data/agent/prop-plans/' . $normalizedMarket . '.json');

        $firms = [];
        $rawFirms = $payload['firms'] ?? [];
        if (is_array($rawFirms)) {
            foreach ($rawFirms as $slug => $record) {
                if (is_array($record)) {
                    $firmModel = PropFirm::fromArray($record);
                    $key = $firmModel->slug !== '' ? $firmModel->slug : (string) $slug;
                    $firms[$key] = $firmModel;
                }
            }
        }

        $plans = [];
        $rawPlans = $payload['plans'] ?? [];
        if (is_array($rawPlans)) {
            foreach ($rawPlans as $row) {
                if (is_array($row)) {
                    $plans[] = PropPlan::fromArray($row);
                }
            }
        }

        if ($firm !== null && trim($firm) !== '') {
            $needle = $this->normalize($firm);
            $firms = array_filter(
                $firms,
                fn (PropFirm $item): bool => str_contains($this->normalize($item->slug), $needle)
                    || str_contains($this->normalize($item->name), $needle)
            );
            $matchedSlugs = array_keys($firms);
            $plans = array_values(array_filter(
                $plans,
                static fn (PropPlan $plan): bool => in_array($plan->firm, $matchedSlugs, true)
            ));
        }

        if ($accountSizeUsd !== null) {
            $plans = array_values(array_filter(
                $plans,
                static fn (PropPlan $plan): bool => $plan->accountSizeUsd === $accountSizeUsd
            ));
        }

        $canonicalUrl = $normalizedMarket === 'futures'
            ? $this->baseUrl . '/prop-firms/'
            : $this->baseUrl . '/prop-firms/' . $normalizedMarket . '/';

        return new PropFirmsDataset(
            market: $normalizedMarket,
            updated: isset($payload['updated']) && is_string($payload['updated']) ? $payload['updated'] : null,
            about: isset($payload['about']) && is_string($payload['about']) ? $payload['about'] : null,
            license: isset($payload['licence']) && is_string($payload['licence'])
                ? $payload['licence']
                : self::CC_BY_4_0_LICENSE,
            canonicalUrl: $canonicalUrl,
            firms: $firms,
            plans: $plans
        );
    }

    /**
     * Fetch retail CFD account loss rates from /data/agent/cfd-loss-rates.json.
     *
     * Always preserves the verbatim FCA COBS 22.5 risk warning.
     *
     * @see https://tradinglookup.com/brokers/cfd-loss-rates/
     */
    public function getCfdLossRates(?string $broker = null, ?string $regulator = null): CfdLossRatesDataset
    {
        $payload = $this->getJson('/data/agent/cfd-loss-rates.json');

        $brokers = [];
        $rawBrokers = $payload['brokers'] ?? [];
        if (is_array($rawBrokers)) {
            foreach ($rawBrokers as $row) {
                if (is_array($row)) {
                    $brokers[] = CfdBrokerLossRate::fromArray($row);
                }
            }
        }

        if ($broker !== null && trim($broker) !== '') {
            $needle = $this->normalize($broker);
            $brokers = array_values(array_filter(
                $brokers,
                fn (CfdBrokerLossRate $item): bool => str_contains($this->normalize($item->broker), $needle)
                    || str_contains($this->normalize($item->slug), $needle)
                    || str_contains($this->normalize($item->legalEntity ?? ''), $needle)
            ));
        }

        if ($regulator !== null && trim($regulator) !== '') {
            $regNeedle = $this->normalize($regulator);
            $brokers = array_values(array_filter(
                $brokers,
                fn (CfdBrokerLossRate $item): bool => str_contains($this->normalize($item->regulator ?? ''), $regNeedle)
            ));
        }

        $rawWarning = isset($payload['risk_warning']) && is_string($payload['risk_warning'])
            ? trim($payload['risk_warning'])
            : '';
        $warningPrefix = 'CFDs are complex instruments and come with a high risk of losing money rapidly due to leverage';
        $riskWarning = ($rawWarning === '' || !str_contains($rawWarning, $warningPrefix) || $rawWarning === $warningPrefix)
            ? self::CFD_RISK_WARNING
            : $rawWarning;

        return new CfdLossRatesDataset(
            riskWarning: $riskWarning,
            updated: isset($payload['updated']) && is_string($payload['updated']) ? $payload['updated'] : null,
            about: isset($payload['about']) && is_string($payload['about']) ? $payload['about'] : null,
            license: isset($payload['licence']) && is_string($payload['licence'])
                ? $payload['licence']
                : self::CC_BY_4_0_LICENSE,
            sourcePage: isset($payload['source_page']) && is_string($payload['source_page'])
                ? $payload['source_page']
                : $this->baseUrl . '/brokers/cfd-loss-rates/',
            count: count($brokers),
            brokers: $brokers
        );
    }

    /**
     * Fetch scheduled central bank and macro releases from /data/agent/economic-releases.json.
     *
     * @see https://tradinglookup.com/economic-calendar/
     */
    public function getEconomicCalendar(
        ?string $currency = null,
        ?string $impact = null,
        ?string $event = null,
        ?string $fromDate = null,
        ?int $limit = null
    ): EconomicCalendarDataset {
        if ($fromDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate) !== 1) {
            throw new InvalidArgumentException('fromDate must use YYYY-MM-DD format.');
        }
        if ($limit !== null && $limit < 1) {
            throw new InvalidArgumentException('limit must be at least 1.');
        }

        $payload = $this->getJson('/data/agent/economic-releases.json');

        $releases = [];
        $rawReleases = $payload['releases'] ?? [];
        if (is_array($rawReleases)) {
            foreach ($rawReleases as $row) {
                if (is_array($row)) {
                    $releases[] = EconomicRelease::fromArray($row);
                }
            }
        }

        if ($currency !== null && trim($currency) !== '') {
            $curNeedle = strtoupper(trim($currency));
            $releases = array_values(array_filter(
                $releases,
                static fn (EconomicRelease $item): bool => strtoupper((string) ($item->currency ?? '')) === $curNeedle
            ));
        }

        if ($impact !== null && trim($impact) !== '') {
            $impNeedle = strtolower(trim($impact));
            $releases = array_values(array_filter(
                $releases,
                static fn (EconomicRelease $item): bool => strtolower((string) ($item->impact ?? '')) === $impNeedle
            ));
        }

        if ($event !== null && trim($event) !== '') {
            $evtNeedle = $this->normalize($event);
            $releases = array_values(array_filter(
                $releases,
                fn (EconomicRelease $item): bool => str_contains($this->normalize($item->eventSlug), $evtNeedle)
                    || str_contains($this->normalize($item->eventName), $evtNeedle)
                    || str_contains($this->normalize($item->shortName ?? ''), $evtNeedle)
                    || str_contains($this->normalize($item->agency ?? ''), $evtNeedle)
            ));
        }

        if ($fromDate !== null) {
            $releases = array_values(array_filter(
                $releases,
                static fn (EconomicRelease $item): bool => $item->date === '' || $item->date >= $fromDate
            ));
        }

        if ($limit !== null) {
            $releases = array_slice($releases, 0, $limit);
        }

        return new EconomicCalendarDataset(
            updated: isset($payload['updated']) && is_string($payload['updated']) ? $payload['updated'] : null,
            about: isset($payload['about']) && is_string($payload['about']) ? $payload['about'] : null,
            license: isset($payload['licence']) && is_string($payload['licence'])
                ? $payload['licence']
                : self::CC_BY_4_0_LICENSE,
            sourcePage: isset($payload['source_page']) && is_string($payload['source_page'])
                ? $payload['source_page']
                : $this->baseUrl . '/economic-calendar/',
            count: count($releases),
            releases: $releases
        );
    }

    /**
     * Fetch global stock exchange trading hours and holidays from /data/market-hours.json.
     *
     * @see https://tradinglookup.com/markets/
     * @see https://tradinglookup.com/market-hours/
     */
    public function getMarketHours(?string $exchange = null): MarketHoursDataset
    {
        $payload = $this->getJson('/data/market-hours.json');

        $exchanges = [];
        $rawExchanges = $payload['exchanges'] ?? [];
        if (is_array($rawExchanges)) {
            foreach ($rawExchanges as $row) {
                if (is_array($row)) {
                    $exchanges[] = ExchangeSchedule::fromArray($row);
                }
            }
        }

        if ($exchange !== null && trim($exchange) !== '') {
            $needle = $this->normalize($exchange);
            $exchanges = array_values(array_filter(
                $exchanges,
                fn (ExchangeSchedule $item): bool => str_contains($this->normalize($item->slug), $needle)
                    || str_contains($this->normalize($item->shortName), $needle)
                    || str_contains($this->normalize($item->name), $needle)
                    || str_contains($this->normalize($item->country), $needle)
            ));
        }

        return new MarketHoursDataset(
            asOf: isset($payload['as_of']) && is_string($payload['as_of']) ? $payload['as_of'] : null,
            license: self::CC_BY_4_0_LICENSE,
            canonicalUrl: $this->baseUrl . '/market-hours/',
            exchanges: $exchanges
        );
    }

    /**
     * Fetch UK FCA cryptoasset register status from /data/crypto-licence-uk-summary.json
     * and /data/crypto-licence-uk.csv.
     *
     * @see https://tradinglookup.com/crypto-exchanges/uk-licence-tracker/
     */
    public function getUkCryptoLicenceTracker(
        ?string $firm = null,
        ?string $statusCode = null
    ): UkCryptoLicenceDataset {
        $summary = $this->getJson('/data/crypto-licence-uk-summary.json');
        $rows = $this->fetchCsv('/data/crypto-licence-uk.csv');

        $records = [];
        foreach ($rows as $row) {
            $records[] = UkCryptoLicenceRecord::fromCsvRow($row);
        }

        if ($firm !== null && trim($firm) !== '') {
            $needle = $this->normalize($firm);
            $records = array_values(array_filter(
                $records,
                fn (UkCryptoLicenceRecord $item): bool => str_contains($this->normalize($item->firmSlug), $needle)
                    || str_contains($this->normalize($item->firmName), $needle)
                    || str_contains($this->normalize($item->fcaMlrEntity), $needle)
            ));
        }

        if ($statusCode !== null && trim($statusCode) !== '') {
            $codeNeedle = strtolower(trim($statusCode));
            $records = array_values(array_filter(
                $records,
                static fn (UkCryptoLicenceRecord $item): bool => strtolower($item->trackerLabelCode) === $codeNeedle
            ));
        }

        return new UkCryptoLicenceDataset(
            title: isset($summary['title']) && is_string($summary['title'])
                ? $summary['title']
                : 'UK Crypto Licence Tracker',
            asOf: isset($summary['as_of']) && is_string($summary['as_of']) ? $summary['as_of'] : null,
            headlineShort: isset($summary['headline_short']) && is_string($summary['headline_short'])
                ? $summary['headline_short']
                : null,
            totalCount: (int) ($summary['count'] ?? count($records)),
            fcaRegisteredCount: (int) ($summary['fca_registered'] ?? 0),
            notOnFcaRegisterCount: (int) ($summary['not_on_fca_register'] ?? 0),
            fcaWarningListCount: (int) ($summary['fca_warning_list'] ?? 0),
            license: isset($summary['licence']) && is_string($summary['licence'])
                ? $summary['licence']
                : self::CC_BY_4_0_LICENSE,
            canonicalUrl: $this->baseUrl . '/crypto-exchanges/uk-licence-tracker/',
            records: $records,
            summary: $summary
        );
    }

    /**
     * Download and parse a published TradingLookup CSV dataset into associative rows.
     *
     * @return list<array<string, string>>
     */
    public function fetchCsv(string $path): array
    {
        $url = $this->buildUrl($path);
        $response = $this->transport->send(
            'GET',
            $url,
            [
                'Accept' => 'text/csv, text/plain;q=0.9',
                'User-Agent' => $this->userAgent,
            ],
            $this->timeoutSeconds
        );

        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw new HttpException(
                sprintf('HTTP %d requesting %s.', $response->statusCode, $url),
                $response->statusCode,
                $url
            );
        }

        return $this->parseCsv($response->body);
    }

    /**
     * Fetch and decode a JSON endpoint relative to baseUrl.
     *
     * @return array<string, mixed>
     */
    public function getJson(string $path): array
    {
        $url = $this->buildUrl($path);
        $response = $this->transport->send(
            'GET',
            $url,
            [
                'Accept' => 'application/json',
                'User-Agent' => $this->userAgent,
            ],
            $this->timeoutSeconds
        );

        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw new HttpException(
                sprintf('HTTP %d requesting %s.', $response->statusCode, $url),
                $response->statusCode,
                $url
            );
        }

        try {
            $decoded = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new TradingLookupException(
                sprintf('Invalid JSON response from %s: %s', $url, $exception->getMessage()),
                $response->statusCode,
                $url,
                $exception
            );
        }

        if (!is_array($decoded)) {
            throw new TradingLookupException(
                sprintf('Expected JSON object from %s.', $url),
                $response->statusCode,
                $url
            );
        }

        return $decoded;
    }

    private function buildUrl(string $path): string
    {
        $trimmed = trim($path);
        if (str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, 'http://')) {
            return $trimmed;
        }
        return $this->baseUrl . '/' . ltrim($trimmed, '/');
    }

    private function normalize(string $value): string
    {
        $collapsed = preg_replace('/[^a-z0-9]+/i', ' ', strtolower($value));
        return trim($collapsed ?? '');
    }

    /**
     * @return list<array<string, string>>
     */
    private function parseCsv(string $csvText): array
    {
        $body = preg_replace('/^\xEF\xBB\xBF/', '', $csvText) ?? $csvText;
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new TradingLookupException('Unable to open temporary stream for CSV parsing.');
        }

        fwrite($stream, $body);
        rewind($stream);

        $headers = fgetcsv($stream, 0, ',', '"', '');
        if (!is_array($headers) || count($headers) === 0) {
            fclose($stream);
            return [];
        }

        $cleanHeaders = array_map(static fn ($col): string => trim((string) $col), $headers);
        $rows = [];

        while (($values = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            if ($values === [null] || count($values) === 0) {
                continue;
            }
            $row = [];
            foreach ($cleanHeaders as $idx => $name) {
                if ($name === '') {
                    continue;
                }
                $row[$name] = isset($values[$idx]) ? (string) $values[$idx] : '';
            }
            if ($row !== []) {
                $rows[] = $row;
            }
        }

        fclose($stream);
        return $rows;
    }
}
