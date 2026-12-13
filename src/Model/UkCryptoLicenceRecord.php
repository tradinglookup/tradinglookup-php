<?php

declare(strict_types=1);

namespace TradingLookup\Model;

final class UkCryptoLicenceRecord
{
    /**
     * @param array<string, string> $raw
     */
    public function __construct(
        public readonly string $firmSlug,
        public readonly string $firmName,
        public readonly string $platformType,
        public readonly string $trackerLabel,
        public readonly string $trackerLabelCode,
        public readonly string $fcaMlrStatus,
        public readonly string $fcaMlrEntity,
        public readonly string $fcaFrn,
        public readonly string $fcaRegisterUrl,
        public readonly string $fcaWarning,
        public readonly string $fcaWarningUrl,
        public readonly string $approver,
        public readonly string $checkedAt,
        public readonly array $raw
    ) {
    }

    /**
     * @param array<string, string> $row
     */
    public static function fromCsvRow(array $row): self
    {
        return new self(
            firmSlug: (string) ($row['firm_slug'] ?? ''),
            firmName: (string) ($row['firm_name'] ?? ''),
            platformType: (string) ($row['platform_type'] ?? ''),
            trackerLabel: (string) ($row['tracker_label'] ?? ''),
            trackerLabelCode: (string) ($row['tracker_label_code'] ?? ''),
            fcaMlrStatus: (string) ($row['fca_mlr_status'] ?? ''),
            fcaMlrEntity: (string) ($row['fca_mlr_entity'] ?? ''),
            fcaFrn: (string) ($row['fca_frn'] ?? ''),
            fcaRegisterUrl: (string) ($row['fca_register_url'] ?? ''),
            fcaWarning: (string) ($row['fca_warning'] ?? ''),
            fcaWarningUrl: (string) ($row['fca_warning_url'] ?? ''),
            approver: (string) ($row['approver'] ?? ''),
            checkedAt: (string) ($row['checked_at'] ?? ''),
            raw: $row
        );
    }
}
