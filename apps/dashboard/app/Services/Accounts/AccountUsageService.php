<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Data\AccountUsageCheckResult;
use App\Enums\AccountEventSeverity;
use App\Enums\AccountJobType;
use App\Enums\AccountSessionStatus;
use App\Enums\AccountUsageStatus;
use App\Models\AccountUsageSnapshot;
use App\Models\ProviderAccount;
use Carbon\CarbonImmutable;
use RuntimeException;

class AccountUsageService
{
    public function __construct(
        private readonly AccountLoginService $loginService,
        private readonly AccountEventService $events,
    ) {}

    public function queue(ProviderAccount $account): void
    {
        if ($this->sessionStatus($account->getAttribute('session_status')) !== AccountSessionStatus::Healthy) {
            throw new RuntimeException('Usage checks require a healthy session.');
        }

        $this->loginService->queue($account, AccountJobType::CheckUsage);
        $this->events->record($account, 'USAGE_CHECK_STARTED', 'Usage check queued.');
    }

    public function record(ProviderAccount $account, AccountUsageCheckResult $result): AccountUsageSnapshot
    {
        $status = $this->usageStatus($result->status);
        $recordedAt = now();
        $resetAt = $this->dateOrNull($result->resetAt);
        $retryAt = $this->dateOrNull($result->retryAt);

        $snapshot = AccountUsageSnapshot::query()->create([
            'provider_account_id' => $account->id,
            'limit_type' => $result->limitType ?? 'codex_probe',
            'used_value' => null,
            'remaining_value' => $result->remainingValue,
            'used_percent' => $result->usedPercent,
            'reset_at' => $resetAt,
            'source' => $result->source,
            'raw_metadata' => $result->metadata(),
            'recorded_at' => $recordedAt,
        ]);

        $account->forceFill([
            'usage_status' => $status,
            'usage_checked_at' => $recordedAt,
            'usage_reset_at' => $resetAt,
            'usage_retry_at' => $retryAt,
            'usage_error_code' => $result->errorCode,
            'usage_message' => $result->safeMessage,
            'last_used_at' => $result->probeSucceeded ? $recordedAt : $account->last_used_at,
        ])->save();

        $eventType = match ($status) {
            AccountUsageStatus::Available => 'USAGE_AVAILABLE',
            AccountUsageStatus::Limited => 'USAGE_AVAILABLE',
            AccountUsageStatus::RateLimited => 'USAGE_RATE_LIMITED',
            AccountUsageStatus::Exhausted => 'USAGE_EXHAUSTED',
            AccountUsageStatus::Unsupported => 'USAGE_UNSUPPORTED',
            default => 'USAGE_CHECK_FAILED',
        };

        $this->events->record(
            $account,
            $eventType,
            $result->safeMessage,
            $status === AccountUsageStatus::Available ? AccountEventSeverity::Info : AccountEventSeverity::Warning,
            ['status' => $status->value, 'source' => $result->source, 'probe_succeeded' => $result->probeSucceeded],
        );

        return $snapshot;
    }

    private function usageStatus(string $status): AccountUsageStatus
    {
        return match ($status) {
            'AVAILABLE' => AccountUsageStatus::Available,
            'LIMITED' => AccountUsageStatus::Limited,
            'RATE_LIMITED' => AccountUsageStatus::RateLimited,
            'EXHAUSTED' => AccountUsageStatus::Exhausted,
            'UNSUPPORTED' => AccountUsageStatus::Unsupported,
            default => AccountUsageStatus::Error,
        };
    }

    private function sessionStatus(mixed $value): AccountSessionStatus
    {
        return $value instanceof AccountSessionStatus ? $value : AccountSessionStatus::from((string) $value);
    }

    private function dateOrNull(?string $value): ?CarbonImmutable
    {
        if (! $value) {
            return null;
        }

        return CarbonImmutable::parse($value)->setTimezone((string) config('app.timezone'));
    }
}
