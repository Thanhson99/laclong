<?php

declare(strict_types=1);

namespace App\Services\Workers;

use App\Data\AccountCredentialData;
use App\Data\AccountUsageCheckResult;
use App\Data\AccountWorkerResult;
use App\Enums\AccountLoginMode;
use App\Models\ProviderAccount;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AccountWorkerClient
{
    public function login(ProviderAccount $account, AccountLoginMode $mode, ?AccountCredentialData $credential = null): AccountWorkerResult
    {
        $payload = [
            'mode' => $mode->value,
        ];

        if ($credential) {
            $payload['credential'] = [
                'username' => $credential->username,
                'password' => $credential->password,
            ];
        }

        return $this->post($account, 'login', $payload);
    }

    public function reconnect(ProviderAccount $account, AccountLoginMode $mode, ?AccountCredentialData $credential = null): AccountWorkerResult
    {
        return $this->loginEndpoint($account, 'reconnect', $mode, $credential);
    }

    public function continueVerification(ProviderAccount $account): AccountWorkerResult
    {
        return $this->post($account, 'continue-verification', []);
    }

    public function checkSession(ProviderAccount $account): AccountWorkerResult
    {
        return $this->post($account, 'check-session', []);
    }

    public function testCodex(ProviderAccount $account): AccountWorkerResult
    {
        return $this->post($account, 'test-codex', []);
    }

    public function checkUsage(ProviderAccount $account): AccountUsageCheckResult
    {
        $response = Http::timeout((int) config('accounts.login_timeout'))
            ->withToken((string) config('accounts.worker_internal_token'))
            ->post(rtrim((string) config('accounts.worker_base_url'), '/')."/internal/accounts/{$account->account_code}/check-usage", []);

        if (! $response->successful()) {
            throw new RuntimeException('Account worker usage request failed.');
        }

        return AccountUsageCheckResult::fromArray($response->json());
    }

    private function loginEndpoint(ProviderAccount $account, string $endpoint, AccountLoginMode $mode, ?AccountCredentialData $credential = null): AccountWorkerResult
    {
        $payload = ['mode' => $mode->value];
        if ($credential) {
            $payload['credential'] = [
                'username' => $credential->username,
                'password' => $credential->password,
            ];
        }

        return $this->post($account, $endpoint, $payload);
    }

    private function post(ProviderAccount $account, string $endpoint, array $payload): AccountWorkerResult
    {
        $response = Http::timeout((int) config('accounts.login_timeout'))
            ->withToken((string) config('accounts.worker_internal_token'))
            ->post(rtrim((string) config('accounts.worker_base_url'), '/')."/internal/accounts/{$account->account_code}/{$endpoint}", $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Account worker request failed.');
        }

        return AccountWorkerResult::fromArray($response->json());
    }
}
