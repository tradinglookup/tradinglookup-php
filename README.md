# tradinglookup/tradinglookup-php

Zero-dependency, read-only PHP 8.1+ client for [TradingLookup](https://tradinglookup.com/data/) open financial datasets published under CC BY 4.0.

- No API key or account required.
- Zero third-party runtime dependencies (requires PHP 8.1+ and `ext-json`; uses `ext-curl` when available and falls back to native PHP HTTP streams).
- Injectable `TransportInterface` for deterministic offline unit testing.
- Typed readonly value objects for prop firms, retail CFD loss rates, economic calendar releases, global market hours, and UK FCA cryptoasset register status.

## Installation

```bash
composer require tradinglookup/tradinglookup-php
```

## Quickstart

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use TradingLookup\Client;

$client = new Client();

// 1. Prop firms and plans (futures, forex, or crypto)
$propFirms = $client->getPropFirms(market: 'futures', accountSizeUsd: 50000);
foreach ($propFirms->plans as $plan) {
    echo sprintf("%s - %s: $%.2f\n", $plan->firm, $plan->plan, $plan->costToFundedUsd ?? 0.0);
}

// 2. Retail CFD loss rates (always includes the FCA COBS 22.5 risk warning)
$cfd = $client->getCfdLossRates(regulator: 'FCA');
echo $cfd->riskWarning . "\n";

// 3. Economic calendar releases
$calendar = $client->getEconomicCalendar(currency: 'USD', impact: 'high', limit: 10);

// 4. Global stock exchange market hours and holidays
$hours = $client->getMarketHours(exchange: 'NYSE');

// 5. UK FCA cryptoasset register tracker
$ukCrypto = $client->getUkCryptoLicenceTracker(statusCode: 'registered');
echo sprintf("%d of %d tracked platforms on the FCA register.\n", $ukCrypto->fcaRegisteredCount, $ukCrypto->totalCount);
```

## Datasets and Endpoints

| Method | Live Endpoint | Canonical Reference Page |
| --- | --- | --- |
| `getCatalog()` | `https://tradinglookup.com/data/catalog.json` | https://tradinglookup.com/data/ |
| `getPropFirms($market)` | `https://tradinglookup.com/data/agent/prop-plans/{market}.json` | https://tradinglookup.com/prop-firms/ |
| `getCfdLossRates()` | `https://tradinglookup.com/data/agent/cfd-loss-rates.json` | https://tradinglookup.com/brokers/cfd-loss-rates/ |
| `getEconomicCalendar()` | `https://tradinglookup.com/data/agent/economic-releases.json` | https://tradinglookup.com/economic-calendar/ |
| `getMarketHours()` | `https://tradinglookup.com/data/market-hours.json` | https://tradinglookup.com/market-hours/ |
| `getUkCryptoLicenceTracker()` | `https://tradinglookup.com/data/crypto-licence-uk-summary.json` and `https://tradinglookup.com/data/crypto-licence-uk.csv` | https://tradinglookup.com/crypto-exchanges/uk-licence-tracker/ |

## Canonical Study & Research Hubs

Direct links to verified TradingLookup studies, open datasets, calculators, and machine documentation:

| Study / Hub | Canonical URL | Scope |
| --- | --- | --- |
| Pass Probability Study | https://tradinglookup.com/prop-firms/pass-probability-study/ | 44.4M-path Monte Carlo pass and first-payout cost benchmarks |
| Retail CFD Loss Rates | https://tradinglookup.com/brokers/cfd-loss-rates/ | UK FCA and EU ESMA retail CFD account loss-rate disclosures (2018-2026) |
| State of Retail CFD Losses | https://tradinglookup.com/data/state-of-retail-cfd-losses/ | Longitudinal analysis of retail CFD investor loss persistence |
| Prop Firm Fine Print Index | https://tradinglookup.com/prop-firms/fine-print-index/ | Mechanical 16-term disclosure score and contract-clause audit |
| Prop Firm Payout Proof & Rules | https://tradinglookup.com/prop-firms/payout-proof/ | [Payout proof](https://tradinglookup.com/prop-firms/payout-proof/), [payout rules](https://tradinglookup.com/prop-firms/payout-rules/), and [pass/payout rates](https://tradinglookup.com/prop-firms/pass-and-payout-rates/) |
| Prop Firm Closures & Changes | https://tradinglookup.com/prop-firms/closures-register/ | [Closures register](https://tradinglookup.com/prop-firms/closures-register/) and [rule/fee changelog](https://tradinglookup.com/prop-firms/changes/) |
| Prop Firm Ledgers | https://tradinglookup.com/prop-firms/us-futures/ | [US Futures](https://tradinglookup.com/prop-firms/us-futures/), [Forex](https://tradinglookup.com/prop-firms/forex/), and [Crypto](https://tradinglookup.com/prop-firms/crypto/) prop firms |
| State of Prop Firms & Price Index | https://tradinglookup.com/data/state-of-prop-firms/ | [State of Prop Firms](https://tradinglookup.com/data/state-of-prop-firms/) and [Price Index (2026-12)](https://tradinglookup.com/data/prop-firm-price-index/2026-12/) |
| UK FCA Crypto License Tracker | https://tradinglookup.com/crypto-exchanges/uk-licence-tracker/ | FCA cryptoasset register status, [availability](https://tradinglookup.com/crypto-exchanges/availability/), [spot fees](https://tradinglookup.com/crypto-exchanges/fees/), and [perps](https://tradinglookup.com/crypto-exchanges/perps/) |
| Economic Calendar & Market Hours | https://tradinglookup.com/economic-calendar/ | [Central bank/macro calendar](https://tradinglookup.com/economic-calendar/), [market hours](https://tradinglookup.com/market-hours/), and [holidays](https://tradinglookup.com/market-hours/holidays/) |
| Interactive Calculators & Journals | https://tradinglookup.com/prop-firms/tools/true-cost-calculator/ | [True Cost](https://tradinglookup.com/prop-firms/tools/true-cost-calculator/), [Drawdown](https://tradinglookup.com/prop-firms/tools/drawdown-calculator/), [Consistency Rule](https://tradinglookup.com/prop-firms/tools/consistency-rule-calculator/), [Fee Curve](https://tradinglookup.com/trading-tools/fee-curve-calculator/), and [Trading Journals](https://tradinglookup.com/trading-tools/trading-journals/) |
| Open Data Catalog & MCP Server | https://tradinglookup.com/data/ | CC BY 4.0 datasets and read-only Streamable HTTP MCP endpoint (https://tradinglookup.com/mcp) |

## Testing

```bash
composer install
composer test
```

## CFD Risk Warning (FCA COBS 22.5)

Whenever you display or redistribute retail CFD loss-rate figures from TradingLookup, include the FCA COBS 22.5 risk warning verbatim:

> CFDs are complex instruments and come with a high risk of losing money rapidly due to leverage.

## License and Data Attribution

- **Package code:** MIT License (see [LICENSE](LICENSE)).
- **Data:** Creative Commons Attribution 4.0 International ([CC BY 4.0](https://creativecommons.org/licenses/by/4.0/)). When publishing or redistributing figures from TradingLookup, credit **TradingLookup** and link to the canonical dataset page (such as https://tradinglookup.com/data/).

Reference data only, not financial or trading advice. Every figure reflects what each firm or official body published on the check date shown.
