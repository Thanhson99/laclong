<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Enums\AccountEventSeverity;
use App\Enums\AccountJobStatus;
use App\Enums\AccountJobType;
use App\Enums\AccountLoginMode;
use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Enums\AccountVerificationStatus;
use App\Jobs\DispatchAccountLogin;
use App\Models\AccountLoginJob;
use App\Models\ProviderAccount;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AccountLoginService
{
    public function __construct(
        private readonly AccountStateTransitionService $states,
        private readonly AccountEventService $events,
    ) {}

    /** Creates a login-style job and dispatches the queue worker. */
    public function queue(
        ProviderAccount $account,
        AccountJobType $type = AccountJobType::Login,
        AccountLoginMode $mode = AccountLoginMode::Manual,
    ): AccountLoginJob {
        return DB::transaction(function () use ($account, $type, $mode): AccountLoginJob {
            $this->rejectDuplicateActiveJob($account);

            if (! $account->enabled) {
                throw new RuntimeException('Disabled accounts cannot be queued.');
            }

            if ($mode === AccountLoginMode::StoredCredential && ! $account->credential_reference) {
                throw new RuntimeException('Stored credential login requires a configured credential.');
            }

            $job = AccountLoginJob::query()->create([
                'provider_account_id' => $account->id,
                'job_uuid' => (string) Str::uuid(),
                'type' => $type,
                'status' => AccountJobStatus::Queued,
                'attempt' => 1,
                'metadata' => ['login_mode' => $mode->value],
            ]);

            $loginStatus = $this->loginStatus($account->getAttribute('login_status'));

            if ($type === AccountJobType::Reconnect && $loginStatus === AccountLoginStatus::Connected) {
                $this->states->login($account, AccountLoginStatus::ReauthRequired, $job);
                $account->refresh();
            }

            if (in_array($type, [AccountJobType::Login, AccountJobType::Reconnect], true)) {
                $this->states->login($account, AccountLoginStatus::LoginQueued, $job);
            }

            $this->events->record($account, 'ACCOUNT_JOB_QUEUED', "{$type->value} job queued.", job: $job);
            DispatchAccountLogin::dispatch($job->id);

            return $job;
        });
    }

    /** Marks an active job from a worker result payload. */
    public function handleWorkerResult(AccountLoginJob $job, array $result): void
    {
        $account = $job->providerAccount;
        $status = (string) ($result['status'] ?? 'FAILED');
        $type = $this->jobType($job->getAttribute('type'));

        if ($status === AccountLoginStatus::RateLimited->value) {
            $retryAt = $this->retryAt($result['retryAt'] ?? null);
            $message = 'Codex usage limit reached.';

            $job->forceFill([
                'status' => AccountJobStatus::Failed,
                'finished_at' => now(),
                'error_code' => $result['errorCode'] ?? 'CODEX_USAGE_LIMIT_REACHED',
                'error_message' => $message,
            ])->save();

            $account->forceFill([
                'login_status' => AccountLoginStatus::RateLimited,
                'cooldown_until' => $retryAt,
                'last_checked_at' => now(),
                'last_error_code' => $job->error_code,
                'last_error_message' => $message,
            ])->save();

            $this->events->record(
                $account,
                'ACCOUNT_RATE_LIMITED',
                $message,
                AccountEventSeverity::Warning,
                ['retry_at' => $retryAt?->toIso8601String(), 'source' => 'codex_cli'],
                $job,
            );

            return;
        }

        if ($status === AccountJobStatus::WaitingForUser->value) {
            $job->forceFill([
                'status' => AccountJobStatus::WaitingForUser,
                'requires_user_action' => true,
                'verification_type' => $result['verificationType'] ?? AccountVerificationStatus::Required->value,
                'error_message' => $result['message'] ?? null,
            ])->save();
            $this->states->verificationRequired(
                $account,
                AccountVerificationStatus::tryFrom((string) $job->verification_type) ?? AccountVerificationStatus::Required,
                $job,
            );
            $this->states->login($account, AccountLoginStatus::ReauthRequired, $job);

            return;
        }

        if ($status === AccountJobStatus::Succeeded->value) {
            $job->forceFill(['status' => AccountJobStatus::Succeeded, 'finished_at' => now()])->save();
            $account->forceFill(['last_success_at' => now(), 'last_checked_at' => now()])->save();

            if (in_array($type, [AccountJobType::Login, AccountJobType::Reconnect], true)) {
                $account->forceFill(['last_login_at' => now()])->save();
                $this->states->login($account, AccountLoginStatus::Connected, $job);
                $this->states->session($account, AccountSessionStatus::Healthy, $job);
                $this->states->verificationSucceeded($account, $job);
            }

            if (in_array($type, [AccountJobType::CheckSession, AccountJobType::TestCodex, AccountJobType::ContinueVerification, AccountJobType::Validate], true)) {
                $this->states->login($account, AccountLoginStatus::Connected, $job);
                $this->states->session($account, AccountSessionStatus::Healthy, $job);
                $account->forceFill(['last_success_at' => now(), 'last_checked_at' => now()])->save();
                $this->events->record($account, 'SESSION_HEALTHY', 'Session check returned healthy.', job: $job);
            }

            if ($type === AccountJobType::ContinueVerification) {
                $this->states->verificationSucceeded($account, $job);
            }

            return;
        }

        $jobStatus = $status === AccountJobStatus::TimedOut->value ? AccountJobStatus::TimedOut : AccountJobStatus::Failed;

        $job->forceFill([
            'status' => $jobStatus,
            'finished_at' => now(),
            'error_code' => $result['errorCode'] ?? 'WORKER_FAILED',
            'error_message' => $result['message'] ?? 'Worker account action failed.',
        ])->save();
        $account->forceFill([
            'last_error_code' => $job->error_code,
            'last_error_message' => $job->error_message,
        ])->save();
        if (($result['errorCode'] ?? null) === 'PASSWORD_INVALID') {
            $this->states->login($account, AccountLoginStatus::PasswordInvalid, $job);

            return;
        }

        $sessionStatus = $result['sessionStatus'] ?? null;
        if (($result['errorCode'] ?? null) === 'SESSION_REVOKED' || $sessionStatus === AccountSessionStatus::Revoked->value) {
            $this->states->login($account, AccountLoginStatus::ReauthRequired, $job);
            $this->states->sessionRevoked($account, $job);
            $this->events->record($account, 'SESSION_REVOKED', 'Session check returned revoked.', AccountEventSeverity::Warning, job: $job);

            return;
        }

        if (($result['errorCode'] ?? null) === 'SESSION_EXPIRED' || $sessionStatus === AccountSessionStatus::Expired->value) {
            $this->states->login($account, AccountLoginStatus::ReauthRequired, $job);
            $this->states->session($account, AccountSessionStatus::Expired, $job);
            $this->events->record($account, 'SESSION_EXPIRED', 'Session check returned expired.', AccountEventSeverity::Warning, job: $job);

            return;
        }

        if (($result['errorCode'] ?? null) === 'WORKER_UNAVAILABLE' || $sessionStatus === AccountSessionStatus::Unavailable->value) {
            $this->states->session($account, AccountSessionStatus::Unavailable, $job);

            return;
        }

        if (($result['errorCode'] ?? null) === 'SESSION_NOT_AUTHENTICATED' || $sessionStatus === AccountSessionStatus::Missing->value) {
            $this->states->login($account, AccountLoginStatus::ReauthRequired, $job);
            $this->states->session($account, AccountSessionStatus::Missing, $job);
            $this->events->record($account, 'SESSION_MISSING', 'Session check returned missing.', AccountEventSeverity::Warning, job: $job);

            return;
        }

        if (in_array($type, [AccountJobType::Login, AccountJobType::Reconnect], true)) {
            $this->states->login($account, AccountLoginStatus::Error, $job);
        }
    }

    private function rejectDuplicateActiveJob(ProviderAccount $account): void
    {
        $active = $account->loginJobs()
            ->whereIn('status', [
                AccountJobStatus::Queued,
                AccountJobStatus::Dispatched,
                AccountJobStatus::Running,
                AccountJobStatus::WaitingForUser,
            ])
            ->exists();

        if ($active) {
            throw new RuntimeException('Account already has an active job.');
        }
    }

    private function jobType(mixed $value): AccountJobType
    {
        return $value instanceof AccountJobType ? $value : AccountJobType::from((string) $value);
    }

    private function loginStatus(mixed $value): AccountLoginStatus
    {
        return $value instanceof AccountLoginStatus ? $value : AccountLoginStatus::from((string) $value);
    }

    private function retryAt(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return CarbonImmutable::parse($value)->setTimezone((string) config('app.timezone'));
    }
}
