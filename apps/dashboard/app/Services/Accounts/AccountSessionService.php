<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Enums\AccountJobType;
use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Models\ProviderAccount;
use Carbon\CarbonImmutable;

class AccountSessionService
{
    public function __construct(
        private readonly AccountLoginService $loginService,
        private readonly AccountStateTransitionService $states,
    ) {}

    /** Queues a session health check. */
    public function check(ProviderAccount $account): void
    {
        if ($this->cooldownActive($account)) {
            return;
        }

        $this->loginService->queue($account, AccountJobType::CheckSession);
    }

    /** Queues an optional Codex smoke test. */
    public function testCodex(ProviderAccount $account): void
    {
        if ($this->cooldownActive($account)) {
            return;
        }

        $this->loginService->queue($account, AccountJobType::TestCodex);
    }

    /** Marks the current session expired. */
    public function markExpired(ProviderAccount $account): void
    {
        $this->states->session($account, AccountSessionStatus::Expired);
    }

    /** Marks the current session healthy. */
    public function markHealthy(ProviderAccount $account): void
    {
        $this->states->session($account, AccountSessionStatus::Healthy);
    }

    private function cooldownActive(ProviderAccount $account): bool
    {
        $loginStatus = $account->getAttribute('login_status') instanceof AccountLoginStatus
            ? $account->getAttribute('login_status')
            : AccountLoginStatus::from((string) $account->getAttribute('login_status'));
        $cooldownUntil = $account->getAttribute('cooldown_until');

        return $loginStatus === AccountLoginStatus::RateLimited
            && $cooldownUntil !== null
            && CarbonImmutable::parse($cooldownUntil)->isFuture();
    }
}
