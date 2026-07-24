<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Enums\AccountEventSeverity;
use App\Models\AccountEvent;
use App\Models\AccountLoginJob;
use App\Models\ProviderAccount;

class AccountEventService
{
    /** Records an immutable account event after redacting sensitive context keys. */
    public function record(
        ProviderAccount $account,
        string $eventType,
        string $message,
        AccountEventSeverity $severity = AccountEventSeverity::Info,
        array $context = [],
        ?AccountLoginJob $job = null,
    ): AccountEvent {
        return AccountEvent::query()->create([
            'provider_account_id' => $account->id,
            'account_login_job_id' => $job?->id,
            'event_type' => $eventType,
            'severity' => $severity,
            'message' => $message,
            'context' => $this->redact($context),
        ]);
    }

    private function redact(array $context): array
    {
        $blocked = ['password', 'access_token', 'refresh_token', 'cookie', 'set-cookie', 'auth', 'auth_json', 'otp', 'recovery_code'];

        foreach ($context as $key => $value) {
            if (in_array(strtolower((string) $key), $blocked, true)) {
                $context[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $context[$key] = $this->redact($value);
            }
        }

        return $context;
    }
}
