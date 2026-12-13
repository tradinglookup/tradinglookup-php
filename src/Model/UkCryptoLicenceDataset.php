<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class UkCryptoLicenceDataset
{
    /**
     * @param list<UkCryptoLicenceRecord> $records
     * @param array<string, mixed> $summary
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $asOf,
        public readonly ?string $headlineShort,
        public readonly int $totalCount,
        public readonly int $fcaRegisteredCount,
        public readonly int $notOnFcaRegisterCount,
        public readonly int $fcaWarningListCount,
        public readonly string $license,
        public readonly string $canonicalUrl,
        public readonly array $records,
        public readonly array $summary
    ) {
    }
}
