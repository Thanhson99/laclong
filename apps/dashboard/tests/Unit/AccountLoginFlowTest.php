<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\AccountJobStatus;
use App\Enums\AccountJobType;
use App\Enums\AccountLoginMode;
use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Enums\AccountVerificationStatus;
use App\Http\Resources\ProviderAccountResource;
use App\Models\AccountEvent;
use App\Models\AccountLoginJob;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountLoginService;
use App\Services\Accounts\AccountSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class AccountLoginFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_login_job_creation_has_no_credential_payload(): void
    {
        Queue::fake();
        $account = ProviderAccount::factory()->pending()->create();

        $job = app(AccountLoginService::class)->queue($account, AccountJobType::Login, AccountLoginMode::Manual);

        $this->assertSame('manual', $job->metadata['login_mode']);
        $this->assertStringNotContainsString('password', json_encode($job->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_stored_credential_login_requires_credential_reference(): void
    {
        Queue::fake();
        $account = ProviderAccount::factory()->pending()->create(['credential_reference' => null]);

        $this->expectException(RuntimeException::class);

        app(AccountLoginService::class)->queue($account, AccountJobType::Login, AccountLoginMode::StoredCredential);
    }

    public function test_stored_credential_login_job_creation(): void
    {
        Queue::fake();
        $account = ProviderAccount::factory()->pending()->create(['credential_reference' => 'encrypted-file://openai-codex/ACC-000001']);

        $job = app(AccountLoginService::class)->queue($account, AccountJobType::Login, AccountLoginMode::StoredCredential);

        $this->assertSame('stored_credential', $job->metadata['login_mode']);
    }

    public function test_worker_success_mapping_updates_account_statuses(): void
    {
        $account = ProviderAccount::factory()->create([
            'login_status' => AccountLoginStatus::LoginRunning,
            'session_status' => AccountSessionStatus::Unknown,
            'verification_status' => AccountVerificationStatus::Unknown,
        ]);
        $job = $this->job($account);

        app(AccountLoginService::class)->handleWorkerResult($job, ['status' => 'SUCCEEDED', 'message' => 'ok']);

        $account->refresh();
        $job->refresh();
        $this->assertSame(AccountJobStatus::Succeeded, $job->status);
        $this->assertSame(AccountLoginStatus::Connected, $account->login_status);
        $this->assertSame(AccountSessionStatus::Healthy, $account->session_status);
        $this->assertSame(AccountVerificationStatus::Verified, $account->verification_status);
    }

    public function test_worker_verification_required_mapping(): void
    {
        $account = ProviderAccount::factory()->create(['login_status' => AccountLoginStatus::LoginRunning]);
        $job = $this->job($account);

        app(AccountLoginService::class)->handleWorkerResult($job, [
            'status' => 'WAITING_FOR_USER',
            'verificationType' => 'MFA_REQUIRED',
            'message' => 'Manual verification is required.',
        ]);

        $account->refresh();
        $job->refresh();
        $this->assertSame(AccountJobStatus::WaitingForUser, $job->status);
        $this->assertSame(AccountLoginStatus::ReauthRequired, $account->login_status);
        $this->assertSame(AccountVerificationStatus::MfaRequired, $account->verification_status);
    }

    public function test_worker_password_invalid_and_timeout_mapping(): void
    {
        $account = ProviderAccount::factory()->create(['login_status' => AccountLoginStatus::LoginRunning]);
        $job = $this->job($account);

        app(AccountLoginService::class)->handleWorkerResult($job, [
            'status' => 'FAILED',
            'errorCode' => 'PASSWORD_INVALID',
            'message' => 'Password invalid.',
        ]);

        $account->refresh();
        $this->assertSame(AccountLoginStatus::PasswordInvalid, $account->login_status);

        $account->forceFill(['login_status' => AccountLoginStatus::LoginRunning])->save();
        $timeoutJob = $this->job($account);
        app(AccountLoginService::class)->handleWorkerResult($timeoutJob, [
            'status' => 'TIMED_OUT',
            'errorCode' => 'CODEX_LOGIN_TIMED_OUT',
            'message' => 'Timed out.',
        ]);

        $timeoutJob->refresh();
        $account->refresh();
        $this->assertSame(AccountJobStatus::TimedOut, $timeoutJob->status);
        $this->assertSame(AccountLoginStatus::Error, $account->login_status);
    }

    public function test_worker_rate_limited_maps_to_account_cooldown_and_event(): void
    {
        $account = ProviderAccount::factory()->connected()->create();
        $job = $this->job($account, AccountJobType::TestCodex);

        app(AccountLoginService::class)->handleWorkerResult($job, [
            'status' => 'RATE_LIMITED',
            'errorCode' => 'CODEX_USAGE_LIMIT_REACHED',
            'retryAt' => '2026-08-14T11:54:00+07:00',
            'message' => 'Codex usage limit reached.',
            'raw' => 'usage limit access_token=secret',
        ]);

        $account->refresh();
        $job->refresh();

        $this->assertSame(AccountJobStatus::Failed, $job->status);
        $this->assertSame(AccountLoginStatus::RateLimited, $account->login_status);
        $this->assertSame('2026-08-14 11:54:00', $account->cooldown_until?->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s'));
        $this->assertSame('CODEX_USAGE_LIMIT_REACHED', $account->last_error_code);
        $this->assertSame('Codex usage limit reached.', $account->last_error_message);

        $event = AccountEvent::query()->where('event_type', 'ACCOUNT_RATE_LIMITED')->firstOrFail();
        $this->assertSame('WARNING', $event->severity->value);
        $this->assertSame(['retry_at' => '2026-08-14T11:54:00+07:00', 'source' => 'codex_cli'], $event->context);
        $this->assertStringNotContainsString('access_token', json_encode($event->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_rate_limited_account_is_unavailable_until_cooldown_expires(): void
    {
        $active = ProviderAccount::factory()->rateLimited()->create(['cooldown_until' => now()->addMinute()]);
        $expired = ProviderAccount::factory()->rateLimited()->create(['cooldown_until' => now()->subMinute()]);
        $connected = ProviderAccount::factory()->connected()->create();

        $availableIds = ProviderAccount::query()->available()->pluck('id')->all();

        $this->assertNotContains($active->id, $availableIds);
        $this->assertNotContains($expired->id, $availableIds);
        $this->assertContains($connected->id, $availableIds);
    }

    public function test_expired_cooldown_allows_recheck_but_active_cooldown_skips(): void
    {
        Queue::fake();
        $active = ProviderAccount::factory()->rateLimited()->create(['cooldown_until' => now()->addMinute()]);
        $expired = ProviderAccount::factory()->rateLimited()->create(['cooldown_until' => now()->subMinute()]);

        app(AccountSessionService::class)->check($active);
        app(AccountSessionService::class)->check($expired);

        $this->assertDatabaseMissing('account_login_jobs', ['provider_account_id' => $active->id]);
        $this->assertDatabaseHas('account_login_jobs', ['provider_account_id' => $expired->id, 'type' => AccountJobType::CheckSession->value]);
    }

    public function test_provider_account_resource_does_not_expose_raw_worker_output(): void
    {
        $account = ProviderAccount::factory()->rateLimited()->create([
            'last_error_code' => 'CODEX_USAGE_LIMIT_REACHED',
            'last_error_message' => 'Codex usage limit reached.',
        ]);

        $payload = (new ProviderAccountResource($account))->toArray(Request::create('/'));

        $this->assertSame('RATE_LIMITED', $payload['login_status']);
        $this->assertSame('CODEX_USAGE_LIMIT_REACHED', $payload['last_error_code']);
        $this->assertArrayHasKey('cooldown_until', $payload);
        $this->assertStringNotContainsString('usage limit access_token', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function job(ProviderAccount $account, AccountJobType $type = AccountJobType::Login): AccountLoginJob
    {
        return AccountLoginJob::query()->create([
            'provider_account_id' => $account->id,
            'job_uuid' => (string) Str::uuid(),
            'type' => $type,
            'status' => AccountJobStatus::Running,
            'metadata' => ['login_mode' => 'manual'],
        ]);
    }
}
