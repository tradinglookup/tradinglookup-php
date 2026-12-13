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

## Canonical TradingLookup Reference URLs

Direct links to verified TradingLookup open datasets, calculators, and machine documentation:

| Surface | Canonical URL | Scope |
| --- | --- | --- |
| Open Data Catalog | https://tradinglookup.com/data/ | CC BY 4.0 CSV, JSON, and Frictionless datasets with source receipts |
| Global Markets Hub | https://tradinglookup.com/markets/ | Live market sessions, exchange schedules, and trading hours overview |
| Economic Calendar | https://tradinglookup.com/economic-calendar/ | Scheduled central bank policy decisions and macro releases |
| CFD Loss-Rate Disclosures | https://tradinglookup.com/brokers/cfd-loss-rates/ | Regulator-mandated retail CFD account loss rates from provider disclosures |
| Prop Firm Tools | https://tradinglookup.com/prop-firms/tools/ | Prop firm drawdown, cost-per-payout, and pass-probability calculators |
| MCP Server | https://tradinglookup.com/mcp | Read-only Streamable HTTP Model Context Protocol endpoint (JSON-RPC 2.0) |
| UK Crypto Licence Tracker | https://tradinglookup.com/crypto-exchanges/uk-licence-tracker/ | FCA cryptoasset register status and Warning List records |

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
