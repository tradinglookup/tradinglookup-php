<?php

declare(strict_types=1);

namespace TradingLookup\Transport;

use TradingLookup\Exception\TradingLookupException;

final class NativeHttpTransport implements TransportInterface
{
    /**
     * @param array<string, string> $headers
     */
    public function send(
        string $method,
        string $url,
        array $headers = [],
        float $timeoutSeconds = 15.0
    ): Response {
        if (function_exists('curl_init')) {
            return $this->sendWithCurl($method, $url, $headers, $timeoutSeconds);
        }

        return $this->sendWithStream($method, $url, $headers, $timeoutSeconds);
    }

    /**
     * @param array<string, string> $headers
     */
    private function sendWithCurl(
        string $method,
        string $url,
        array $headers,
        float $timeoutSeconds
    ): Response {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new TradingLookupException(
                sprintf('Unable to initialize cURL session for %s.', $url),
                null,
                $url
            );
        }

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        $responseHeaders = [];
        $timeoutMs = max(1, (int) round($timeoutSeconds * 1000.0));

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min($timeoutMs, 10000),
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$responseHeaders): int {
                $length = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $length;
            },
        ]);

        $body = curl_exec($ch);
        if ($body === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new TradingLookupException(
                sprintf('Network error requesting %s: %s', $url, $error !== '' ? $error : 'unknown cURL error'),
                null,
                $url
            );
        }

        $statusCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return new Response($statusCode, is_string($body) ? $body : '', $responseHeaders);
    }

    /**
     * @param array<string, string> $headers
     */
    private function sendWithStream(
        string $method,
        string $url,
        array $headers,
        float $timeoutSeconds
    ): Response {
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        $context = stream_context_create([
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headerLines),
                'timeout' => $timeoutSeconds,
                'ignore_errors' => true,
                'follow_location' => 1,
                'max_redirects' => 5,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $errorMessage = null;
        set_error_handler(static function (int $severity, string $message) use (&$errorMessage): bool {
            $errorMessage = $message;
            return true;
        });

        try {
            $body = file_get_contents($url, false, $context);
        } finally {
            restore_error_handler();
        }

        if ($body === false) {
            throw new TradingLookupException(
                sprintf('Network error requesting %s: %s', $url, $errorMessage ?? 'stream request failed'),
                null,
                $url
            );
        }

        /** @var list<string> $rawHeaders */
        $rawHeaders = $http_response_header ?? [];
        $statusCode = 0;
        $parsedHeaders = [];

        foreach ($rawHeaders as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $line, $matches) === 1) {
                $statusCode = (int) $matches[1];
                $parsedHeaders = [];
                continue;
            }
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $parsedHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
        }

        return new Response($statusCode, $body, $parsedHeaders);
    }
}
