<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AccountLoginJob;
use App\Models\ProviderAccount;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class AccountJobStatusController extends Controller
{
    public function show(ProviderAccount $account): JsonResponse
    {
        $job = $account->loginJobs()->latest()->first();

        return $this->jobPayload($account, $job);
    }

    public function job(ProviderAccount $account, AccountLoginJob $job): View
    {
        abort_unless($job->provider_account_id === $account->id, 404);

        return view('accounts.job', ['account' => $account, 'job' => $job]);
    }

    public function jobStatus(ProviderAccount $account, AccountLoginJob $job): JsonResponse
    {
        abort_unless($job->provider_account_id === $account->id, 404);

        return $this->jobPayload($account, $job);
    }

    private function jobPayload(ProviderAccount $account, ?AccountLoginJob $job): JsonResponse
    {
        return response()->json([
            'accountCode' => $account->account_code,
            'job' => $job ? [
                'uuid' => $job->job_uuid,
                'action' => $this->enumValue($job->type),
                'status' => $this->enumValue($job->status),
                'startedAt' => $this->date($job->started_at)?->toIso8601String(),
                'elapsedSeconds' => $this->date($job->started_at) ? (int) $this->date($job->started_at)->diffInSeconds($this->date($job->finished_at) ?? now()) : null,
                'verificationRequired' => $job->requires_user_action,
                'safeMessage' => $job->error_message ?? ($this->enumValue($job->status) === 'SUCCEEDED' ? 'Completed.' : 'Waiting for worker.'),
            ] : null,
            'account' => [
                'loginStatus' => $this->enumValue($account->login_status),
                'sessionStatus' => $this->enumValue($account->session_status),
                'verificationStatus' => $this->enumValue($account->verification_status),
                'usageStatus' => $this->enumValue($account->usage_status),
            ],
        ]);
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }

        return $value === null ? null : (string) $value;
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }

        return CarbonImmutable::parse($value);
    }
}
