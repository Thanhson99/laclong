<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Enums\AccountJobStatus;
use App\Enums\AccountJobType;
use App\Enums\AccountSessionStatus;
use App\Models\ProviderAccount;

class AccountBulkActionService
{
    public function __construct(
        private readonly AccountLoginService $loginService,
        private readonly ProviderAccountService $accounts,
    ) {}

    /** Applies a bulk action while skipping disabled accounts and accounts with active jobs. */
    public function run(array $accountIds, string $action): array
    {
        $summary = ['queued' => 0, 'skipped' => 0, 'failed' => 0];
        ProviderAccount::query()->whereIn('id', $accountIds)->orderedByPriority()->get()
            ->each(function (ProviderAccount $account) use ($action, &$summary): void {
                if ($action === 'enable') {
                    $this->accounts->enable($account);
                    $summary['queued']++;

                    return;
                }

                if ($action === 'disable') {
                    $this->accounts->disable($account);
                    $summary['queued']++;

                    return;
                }

                if (! $account->enabled || $this->hasActiveJob($account)) {
                    $summary['skipped']++;

                    return;
                }

                if ($action === 'usage' && $this->sessionStatus($account->getAttribute('session_status')) !== AccountSessionStatus::Healthy) {
                    $summary['skipped']++;

                    return;
                }

                $type = match ($action) {
                    'check' => AccountJobType::CheckSession,
                    'usage' => AccountJobType::CheckUsage,
                    default => null,
                };

                if ($type) {
                    try {
                        $this->loginService->queue($account, $type);
                        $summary['queued']++;
                    } catch (\RuntimeException) {
                        $summary['failed']++;
                    }
                }
            });

        return $summary;
    }

    private function hasActiveJob(ProviderAccount $account): bool
    {
        return $account->loginJobs()->whereIn('status', [
            AccountJobStatus::Queued,
            AccountJobStatus::Dispatched,
            AccountJobStatus::Running,
            AccountJobStatus::WaitingForUser,
        ])->exists();
    }

    private function sessionStatus(mixed $value): AccountSessionStatus
    {
        return $value instanceof AccountSessionStatus ? $value : AccountSessionStatus::from((string) $value);
    }
}
