<?php

declare(strict_types=1);

namespace TradingLookup\Transport;

use TradingLookup\Exception\TradingLookupException;

interface TransportInterface
{
    /**
     * Execute an HTTP request and return the raw response.
     *
     * @param array<string, string> $headers
     * @throws TradingLookupException
     */
    public function send(
        string $method,
        string $url,
        array $headers = [],
        float $timeoutSeconds = 15.0
    ): Response;
}
