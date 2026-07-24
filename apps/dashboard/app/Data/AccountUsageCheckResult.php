<?php

declare(strict_types=1);

namespace App\Data;

final readonly class AccountUsageCheckResult
{
    public function __construct(
        public string $status,
        public bool $probeSucceeded,
        public ?float $usedPercent,
        public ?float $remainingValue,
        public ?string $limitType,
        public ?string $resetAt,
        public ?string $retryAt,
        public string $source,
        public ?string $errorCode,
        public string $safeMessage,
    ) {}

    public static function fromArray(array $payload): self
    {
        return new self(
            (string) ($payload['status'] ?? 'ERROR'),
            (bool) ($payload['probeSucceeded'] ?? false),
            isset($payload['usedPercent']) ? (float) $payload['usedPercent'] : null,
            isset($payload['remainingValue']) ? (float) $payload['remainingValue'] : null,
            isset($payload['limitType']) ? (string) $payload['limitType'] : null,
            isset($payload['resetAt']) ? (string) $payload['resetAt'] : null,
            isset($payload['retryAt']) ? (string) $payload['retryAt'] : null,
            (string) ($payload['source'] ?? 'codex_cli'),
            isset($payload['errorCode']) ? (string) $payload['errorCode'] : null,
            (string) ($payload['safeMessage'] ?? 'Usage check completed.'),
        );
    }

    public function metadata(): array
    {
        return [
            'status' => $this->status,
            'probe_succeeded' => $this->probeSucceeded,
            'error_code' => $this->errorCode,
            'safe_message' => $this->safeMessage,
        ];
    }
}
