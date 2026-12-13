<?php

declare(strict_types=1);

namespace TradingLookup\Tests;

use PHPUnit\Framework\TestCase;
use TradingLookup\Client;
use TradingLookup\Exception\HttpException;
use TradingLookup\Exception\InvalidArgumentException;
use TradingLookup\Exception\TradingLookupException;
use TradingLookup\Transport\Response;

final class ClientTest extends TestCase
{
    public function testGetPropFirmsFiltersByFirmAndAccountSize(): void
    {
        $transport = new MockTransport();
        $transport->register(
            'https://tradinglookup.com/data/agent/prop-plans/futures.json',
            new Response(200, (string) json_encode([
                'about' => 'Futures prop firm plans read by TradingLookup.',
                'licence' => 'CC BY 4.0 (https://creativecommons.org/licenses/by/4.0/).',
                'market' => 'futures',
                'updated' => '2026-12-08',
                'firms' => [
                    'alpha-futures' => [
                        'slug' => 'alpha-futures',
                        'name' => 'Alpha Futures',
                        'market' => 'futures',
                        'website' => 'https://alpha-futures.com/',
                        'facts_page' => 'https://tradinglookup.com/prop-firms/alpha-futures/',
                        'checked' => '2026-12-08',
                        'profit_split' => '90%',
                        'platforms' => ['ProjectX', 'Tradovate'],
                    ],
                    'ftmo-futures' => [
                        'slug' => 'ftmo-futures',
                        'name' => 'FTMO Futures',
                        'market' => 'futures',
                        'checked' => '2026-12-08',
                    ],
                ],
                'plans' => [
                    [
                        'firm' => 'alpha-futures',
                        'plan' => 'Standard 50K',
                        'account_size_usd' => 50000,
                        'price_usd' => 99,
                        'activation_fee_usd' => 0,
                        'cost_to_funded_usd' => 99,
                        'billing' => 'monthly',
                        'drawdown' => 'EOD trailing, $2,000',
                        'profit_split' => '90%',
                        'steps' => '1-step',
                    ],
                    [
                        'firm' => 'alpha-futures',
                        'plan' => 'Standard 100K',
                        'account_size_usd' => 100000,
                        'price_usd' => 199,
                        'activation_fee_usd' => 0,
                        'cost_to_funded_usd' => 199,
                    ],
                ],
            ], JSON_THROW_ON_ERROR))
        );

        $client = new Client($transport);
        $dataset = $client->getPropFirms('futures', 'alpha', 50000);

        self::assertSame('futures', $dataset->market);
        self::assertSame('2026-12-08', $dataset->updated);
        self::assertCount(1, $dataset->firms);
        self::assertArrayHasKey('alpha-futures', $dataset->firms);
        self::assertCount(1, $dataset->plans);
        self::assertSame('Standard 50K', $dataset->plans[0]->plan);
        self::assertSame(99.0, $dataset->plans[0]->costToFundedUsd);
    }

    public function testGetPropFirmsRejectsUnknownMarket(): void
    {
        $client = new Client(new MockTransport());
        $this->expectException(InvalidArgumentException::class);
        $client->getPropFirms('options');
    }

    public function testGetCfdLossRatesPreservesRiskWarningAndFilters(): void
    {
        $transport = new MockTransport();
        $transport->register(
            'https://tradinglookup.com/data/agent/cfd-loss-rates.json',
            new Response(200, (string) json_encode([
                'about' => 'Retail CFD account loss rates.',
                'risk_warning' => 'CFDs are complex instruments and come with a high risk of losing money rapidly due to leverage',
                'licence' => 'CC BY 4.0',
                'updated' => '2026-10-13',
                'source_page' => 'https://tradinglookup.com/brokers/cfd-loss-rates/',
                'count' => 2,
                'brokers' => [
                    [
                        'broker' => 'IG',
                        'slug' => 'ig',
                        'loss_pct' => 70,
                        'legal_entity' => 'IG Markets Ltd',
                        'entity_confirmed' => true,
                        'regulator' => 'FCA',
                        'warning_text' => '70% of retail investor accounts lose money when trading spread bets and CFDs with this provider',
                        'checked' => '2026-10-06',
                        'source_url' => 'https://www.ig.com/uk/cfd-trading',
                        'page_url' => 'https://tradinglookup.com/brokers/cfd-loss-rates/ig/',
                    ],
                    [
                        'broker' => 'eToro',
                        'slug' => 'etoro',
                        'loss_pct' => 51,
                        'legal_entity' => 'eToro (UK) Ltd',
                        'entity_confirmed' => false,
                        'regulator' => 'CySEC',
                    ],
                ],
            ], JSON_THROW_ON_ERROR))
        );

        $client = new Client($transport);
        $dataset = $client->getCfdLossRates(regulator: 'FCA');

        self::assertSame(Client::CFD_RISK_WARNING, $dataset->riskWarning);
        self::assertSame(1, $dataset->count);
        self::assertSame('ig', $dataset->brokers[0]->slug);
        self::assertSame(70.0, $dataset->brokers[0]->lossPct);
    }

    public function testGetEconomicCalendarFiltersCorrectly(): void
    {
        $transport = new MockTransport();
        $transport->register(
            'https://tradinglookup.com/data/agent/economic-releases.json',
            new Response(200, (string) json_encode([
                'updated' => '2026-12-08',
                'source_page' => 'https://tradinglookup.com/economic-calendar/',
                'count' => 2,
                'releases' => [
                    [
                        'event_id' => 'fomc-2026-12-16',
                        'date' => '2026-12-16',
                        'time_local' => '14:00',
                        'tz' => 'America/New_York',
                        'datetime_utc' => '2026-12-16T19:00Z',
                        'event_slug' => 'fomc',
                        'event_name' => 'FOMC interest rate decision',
                        'short' => 'Fed rate decision',
                        'agency' => 'Federal Reserve',
                        'country' => 'US',
                        'currency' => 'USD',
                        'impact' => 'high',
                    ],
                    [
                        'event_id' => 'ecb-2026-12-17',
                        'date' => '2026-12-17',
                        'event_slug' => 'ecb',
                        'event_name' => 'ECB rate decision',
                        'currency' => 'EUR',
                        'impact' => 'high',
                    ],
                ],
            ], JSON_THROW_ON_ERROR))
        );

        $client = new Client($transport);
        $dataset = $client->getEconomicCalendar(currency: 'USD', impact: 'high', event: 'fomc', fromDate: '2026-12-01', limit: 5);

        self::assertSame(1, $dataset->count);
        self::assertSame('fomc-2026-12-16', $dataset->releases[0]->eventId);
        self::assertSame('Federal Reserve', $dataset->releases[0]->agency);
    }

    public function testGetMarketHoursFiltersByExchange(): void
    {
        $transport = new MockTransport();
        $transport->register(
            'https://tradinglookup.com/data/market-hours.json',
            new Response(200, (string) json_encode([
                'as_of' => '2026-12-01',
                'exchanges' => [
                    [
                        'slug' => 'nyse',
                        'name' => 'New York Stock Exchange',
                        'short' => 'NYSE',
                        'country' => 'US',
                        'tz' => 'America/New_York',
                        'hours_note' => '',
                        'weekdays' => '',
                        'sessions' => [
                            ['name' => 'Core trading session', 'open' => '09:30', 'close' => '16:00'],
                        ],
                        'holidays' => [
                            ['date' => '2026-12-25', 'name' => 'Christmas Day'],
                        ],
                    ],
                    [
                        'slug' => 'lse',
                        'name' => 'London Stock Exchange',
                        'short' => 'LSE',
                        'country' => 'GB',
                        'tz' => 'Europe/London',
                        'sessions' => [
                            ['name' => 'Core trading session', 'open' => '08:00', 'close' => '16:30'],
                        ],
                        'holidays' => [],
                    ],
                ],
            ], JSON_THROW_ON_ERROR))
        );

        $client = new Client($transport);
        $dataset = $client->getMarketHours('NYSE');

        self::assertSame('2026-12-01', $dataset->asOf);
        self::assertCount(1, $dataset->exchanges);
        self::assertSame('nyse', $dataset->exchanges[0]->slug);
        self::assertSame('09:30', $dataset->exchanges[0]->sessions[0]->open);
        self::assertSame('2026-12-25', $dataset->exchanges[0]->holidays[0]->date);
    }

    public function testGetUkCryptoLicenceTrackerCombinesSummaryAndCsv(): void
    {
        $transport = new MockTransport();
        $transport->register(
            'https://tradinglookup.com/data/crypto-licence-uk-summary.json',
            new Response(200, (string) json_encode([
                'title' => 'UK Crypto Licence Tracker',
                'as_of' => '2026-12-08',
                'headline_short' => '26 of 54 crypto platforms used in the UK are on the FCA cryptoasset register (8 December 2026).',
                'count' => 54,
                'fca_registered' => 26,
                'not_on_fca_register' => 28,
                'fca_warning_list' => 8,
                'licence' => 'CC BY 4.0',
            ], JSON_THROW_ON_ERROR))
        );

        $csv = implode("\n", [
            'firm_slug,firm_name,platform_type,tracker_label,tracker_label_code,fca_mlr_status,fca_mlr_entity,fca_frn,fca_register_url,fca_warning,fca_warning_url,approver,checked_at',
            'coinbase,Coinbase,exchange,"On the FCA cryptoasset register (MLRs)",registered,registered,"CB Payments Ltd",900635,https://register.fca.org.uk/s/firm?id=001b000003O1uMmAAJ,none_found,,,2026-12-08',
            'example-unreg,Example Exchange,exchange,Not on the FCA register,not_registered,not_registered,,, ,none_found,,,2026-12-08',
        ]);

        $transport->register(
            'https://tradinglookup.com/data/crypto-licence-uk.csv',
            new Response(200, $csv)
        );

        $client = new Client($transport);
        $dataset = $client->getUkCryptoLicenceTracker(firm: 'coinbase', statusCode: 'registered');

        self::assertSame(54, $dataset->totalCount);
        self::assertSame(26, $dataset->fcaRegisteredCount);
        self::assertCount(1, $dataset->records);
        self::assertSame('900635', $dataset->records[0]->fcaFrn);
        self::assertSame('CB Payments Ltd', $dataset->records[0]->fcaMlrEntity);
    }

    public function testThrowsHttpExceptionOnNon2xxResponse(): void
    {
        $transport = new MockTransport();
        $transport->register(
            'https://tradinglookup.com/data/catalog.json',
            new Response(503, 'Service unavailable')
        );

        $client = new Client($transport);
        $this->expectException(HttpException::class);
        $client->getCatalog();
    }

    public function testThrowsTradingLookupExceptionOnInvalidJson(): void
    {
        $transport = new MockTransport();
        $transport->register(
            'https://tradinglookup.com/data/catalog.json',
            new Response(200, '{invalid-json')
        );

        $client = new Client($transport);
        $this->expectException(TradingLookupException::class);
        $client->getCatalog();
    }
}
