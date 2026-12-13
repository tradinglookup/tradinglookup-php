<?php

declare(strict_types=1);

namespace TradingLookup\Tests;

use TradingLookup\Exception\TradingLookupException;
use TradingLookup\Transport\Response;
use TradingLookup\Transport\TransportInterface;

final class MockTransport implements TransportInterface
{
    /** @var array<string, Response> */
    private array $routes = [];

    /** @var list<array{method: string, url: string, headers: array<string, string>}> */
    public array $requests = [];

    public function register(string $url, Response $response): void
    {
        $this->routes[$url] = $response;
    }

    /**
     * @param array<string, string> $headers
     */
    public function send(
        string $method,
        string $url,
        array $headers = [],
        float $timeoutSeconds = 15.0
    ): Response {
        $this->requests[] = [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
        ];

        if (!isset($this->routes[$url])) {
            throw new TradingLookupException(sprintf('No mock route registered for %s.', $url), 404, $url);
        }

        return $this->routes[$url];
    }
}
