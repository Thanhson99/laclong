<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\AccountJobStatus;
use App\Enums\AccountJobType;
use App\Enums\AccountLoginMode;
use App\Enums\AccountLoginStatus;
use App\Models\AccountLoginJob;
use App\Services\Accounts\AccountCredentialService;
use App\Services\Accounts\AccountLoginService;
use App\Services\Accounts\AccountStateTransitionService;
use App\Services\Accounts\AccountUsageService;
use App\Services\Workers\AccountWorkerClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DispatchAccountLogin implements ShouldQueue
{
    use Queueable;

    public int $tries;

    public int $timeout;

    public function __construct(public readonly int $accountLoginJobId)
    {
        $this->tries = (int) config('accounts.job_max_attempts');
        $this->timeout = (int) config('accounts.login_timeout');
    }

    public function handle(
        AccountWorkerClient $worker,
        AccountCredentialService $credentials,
        AccountLoginService $loginService,
        AccountStateTransitionService $states,
        AccountUsageService $usageService,
    ): void {
        $job = AccountLoginJob::query()->with('providerAccount.provider')->findOrFail($this->accountLoginJobId);
        $account = $job->providerAccount;
        $type = $this->jobType($job->getAttribute('type'));
        $metadata = is_array($job->getAttribute('metadata')) ? $job->getAttribute('metadata') : [];
        $mode = $this->loginMode($metadata['login_mode'] ?? AccountLoginMode::Manual->value);
        $job->forceFill(['status' => AccountJobStatus::Running, 'started_at' => now()])->save();

        if (in_array($type, [AccountJobType::Login, AccountJobType::Reconnect], true)) {
            $states->login($account, AccountLoginStatus::LoginRunning, $job);
        }

        $credential = $mode === AccountLoginMode::StoredCredential && in_array($type, [AccountJobType::Login, AccountJobType::Reconnect], true)
            ? $credentials->retrieve($account)
            : null;

        $result = match ($type) {
            AccountJobType::Login => $worker->login($account, $mode, $credential),
            AccountJobType::Reconnect => $worker->reconnect($account, $mode, $credential),
            AccountJobType::ContinueVerification => $worker->continueVerification($account),
            AccountJobType::CheckSession => $worker->checkSession($account),
            AccountJobType::TestCodex => $worker->testCodex($account),
            AccountJobType::CheckUsage => null,
            AccountJobType::Logout => $worker->checkSession($account),
            AccountJobType::Validate => $worker->checkSession($account),
        };

        unset($credential);

        if ($type === AccountJobType::CheckUsage) {
            $usageResult = $worker->checkUsage($account);
            $usageService->record($account, $usageResult);
            $loginService->handleWorkerResult($job, [
                'status' => 'SUCCEEDED',
                'message' => $usageResult->safeMessage,
            ]);

            return;
        }

        $loginService->handleWorkerResult($job, $result->toArray());
    }

    private function jobType(mixed $value): AccountJobType
    {
        return $value instanceof AccountJobType ? $value : AccountJobType::from((string) $value);
    }

    private function loginMode(mixed $value): AccountLoginMode
    {
        return $value instanceof AccountLoginMode ? $value : AccountLoginMode::from((string) $value);
    }
}
