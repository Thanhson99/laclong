<?php

declare(strict_types=1);

namespace App\Data;

final readonly class AccountWorkerResult
{
    public function __construct(
        public string $status,
        public ?string $sessionStatus,
        public ?bool $authenticated,
        public ?string $verificationType,
        public ?string $errorCode,
        public string $message,
        public ?string $retryAt = null,
    ) {}

    public static function fromArray(array $payload): self
    {
        return new self(
            (string) ($payload['status'] ?? 'FAILED'),
            isset($payload['sessionStatus']) ? (string) $payload['sessionStatus'] : null,
            isset($payload['authenticated']) ? (bool) $payload['authenticated'] : null,
            isset($payload['verificationType']) ? (string) $payload['verificationType'] : null,
            isset($payload['errorCode']) ? (string) $payload['errorCode'] : null,
            (string) ($payload['safeMessage'] ?? $payload['message'] ?? 'Worker account action completed.'),
            isset($payload['retryAt']) ? (string) $payload['retryAt'] : null,
        );
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'sessionStatus' => $this->sessionStatus,
            'authenticated' => $this->authenticated,
            'verificationType' => $this->verificationType,
            'errorCode' => $this->errorCode,
            'message' => $this->message,
            'retryAt' => $this->retryAt,
        ];
    }
}
