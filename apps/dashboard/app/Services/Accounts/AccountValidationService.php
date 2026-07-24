<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Enums\AccountJobType;
use App\Enums\AccountSessionStatus;
use App\Models\ProviderAccount;
use RuntimeException;

class AccountValidationService
{
    public function __construct(private readonly AccountLoginService $logins) {}

    public function queue(ProviderAccount $account): void
    {
        if (! $account->enabled) {
            throw new RuntimeException('Disabled accounts cannot be validated.');
        }

        $this->logins->queue($account, AccountJobType::Validate);
    }

    /** @return array<string, string> */
    public function checklist(ProviderAccount $account): array
    {
        $loginStatus = $this->enumValue($account->getAttribute('login_status'));
        $sessionStatus = $this->enumValue($account->getAttribute('session_status'));
        $usageStatus = $this->enumValue($account->getAttribute('usage_status')) ?? 'NOT TESTED';

        return [
            'Account record created' => $account->exists ? 'PASS' : 'FAIL',
            'Browser profile created' => filled($account->browser_profile_path) ? 'PASS' : 'FAIL',
            'CODEX_HOME created' => filled($account->codex_home_path) ? 'PASS' : 'FAIL',
            'Codex login' => $loginStatus ?? 'UNKNOWN',
            'Session check' => $sessionStatus === AccountSessionStatus::Healthy->value ? 'PASS' : ($sessionStatus ?? 'UNKNOWN'),
            'Usage probe' => $usageStatus,
            'Session persistence' => 'NOT TESTED',
        ];
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }

        return $value === null ? null : (string) $value;
    }
}
