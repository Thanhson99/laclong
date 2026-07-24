<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\AccountUsageCheckResult;
use App\Enums\AccountUsageStatus;
use App\Models\AccountEvent;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountUsageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountUsageServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_probe_records_snapshot_without_fabricating_quota(): void
    {
        $account = ProviderAccount::factory()->connected()->create();

        $snapshot = app(AccountUsageService::class)->record($account, new AccountUsageCheckResult(
            status: 'AVAILABLE',
            probeSucceeded: true,
            usedPercent: null,
            remainingValue: null,
            limitType: null,
            resetAt: null,
            retryAt: null,
            source: 'codex_cli',
            errorCode: null,
            safeMessage: 'Codex account is currently usable.',
        ));

        $account->refresh();

        $this->assertSame(AccountUsageStatus::Available, $account->usage_status);
        $this->assertNull($snapshot->used_value);
        $this->assertNull($snapshot->used_percent);
        $this->assertNull($snapshot->remaining_value);
        $this->assertSame('codex_probe', $snapshot->limit_type);
        $this->assertSame('USAGE_AVAILABLE', AccountEvent::query()->latest()->firstOrFail()->event_type);
    }

    public function test_rate_limit_result_stores_retry_time_and_safe_metadata_only(): void
    {
        $account = ProviderAccount::factory()->connected()->create();

        $snapshot = app(AccountUsageService::class)->record($account, new AccountUsageCheckResult(
            status: 'RATE_LIMITED',
            probeSucceeded: false,
            usedPercent: null,
            remainingValue: null,
            limitType: 'codex_usage',
            resetAt: null,
            retryAt: '2026-08-14T11:54:00+07:00',
            source: 'codex_cli',
            errorCode: 'CODEX_USAGE_LIMIT_REACHED',
            safeMessage: 'Codex usage limit reached.',
        ));

        $account->refresh();

        $this->assertSame(AccountUsageStatus::RateLimited, $account->usage_status);
        $this->assertSame('2026-08-14 11:54:00', $account->usage_retry_at?->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s'));
        $this->assertSame('CODEX_USAGE_LIMIT_REACHED', $snapshot->raw_metadata['error_code']);
        $this->assertStringNotContainsString('access_token', json_encode($snapshot->raw_metadata, JSON_THROW_ON_ERROR));
        $this->assertSame('USAGE_RATE_LIMITED', AccountEvent::query()->latest()->firstOrFail()->event_type);
    }
}
