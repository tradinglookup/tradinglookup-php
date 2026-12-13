<?php

declare(strict_types=1);

namespace TradingLookup\Exception;

use RuntimeException;
use Throwable;

class TradingLookupException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $statusCode = null,
        public readonly ?string $url = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode ?? 0, $previous);
    }
}
