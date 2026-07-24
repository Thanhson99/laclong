<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Enums\AccountEventSeverity;
use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Enums\AccountUsageStatus;
use App\Enums\AccountVerificationStatus;
use App\Models\ProviderAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ProviderAccountService
{
    public function __construct(
        private readonly AccountCodeGenerator $codeGenerator,
        private readonly AccountEventService $events,
    ) {}

    /** Creates an account, isolated storage directories, and an audit event. */
    public function create(array $data): ProviderAccount
    {
        return DB::transaction(function () use ($data): ProviderAccount {
            $normalizedEmail = $this->normalizeEmail((string) $data['email']);
            $existing = ProviderAccount::withTrashed()
                ->where('provider_id', $data['provider_id'])
                ->where('normalized_email', $normalizedEmail)
                ->first();

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                    $paths = $this->createAccountDirectories($existing->account_code);
                    $existing->forceFill([
                        'email' => trim((string) $data['email']),
                        'display_name' => $data['display_name'] ?? $existing->display_name,
                        'plan' => $data['plan'] ?? $existing->plan,
                        'enabled' => (bool) ($data['enabled'] ?? true),
                        'priority' => (int) ($data['priority'] ?? $existing->priority),
                        'browser_profile_path' => $existing->browser_profile_path ?: $paths['browser'],
                        'codex_home_path' => $existing->codex_home_path ?: $paths['codex'],
                    ])->save();
                    $this->events->record($existing, 'ACCOUNT_RESTORED', 'Provider account restored from soft delete.');
                }

                return $existing;
            }

            $code = $this->codeGenerator->next();
            $paths = $this->createAccountDirectories($code);

            $account = ProviderAccount::query()->create([
                'provider_id' => $data['provider_id'],
                'account_code' => $code,
                'email' => trim((string) $data['email']),
                'normalized_email' => $normalizedEmail,
                'display_name' => $data['display_name'] ?? null,
                'plan' => $data['plan'] ?? null,
                'auth_driver' => $data['auth_driver'] ?? 'codex',
                'enabled' => (bool) ($data['enabled'] ?? true),
                'priority' => (int) ($data['priority'] ?? 100),
                'browser_profile_path' => $paths['browser'],
                'codex_home_path' => $paths['codex'],
                'login_status' => AccountLoginStatus::Pending,
                'verification_status' => AccountVerificationStatus::Unknown,
                'session_status' => AccountSessionStatus::Unknown,
                'usage_status' => AccountUsageStatus::Unknown,
                'metadata' => ['notes' => $data['notes'] ?? null],
            ]);

            $this->events->record($account, 'ACCOUNT_CREATED', 'Provider account created.');

            return $account;
        });
    }

    /** Updates non-secret account metadata. */
    public function update(ProviderAccount $account, array $data): ProviderAccount
    {
        $email = trim((string) ($data['email'] ?? $account->email));
        $normalizedEmail = $this->normalizeEmail($email);
        $duplicate = ProviderAccount::query()
            ->where('provider_id', $data['provider_id'] ?? $account->provider_id)
            ->where('normalized_email', $normalizedEmail)
            ->whereKeyNot($account->id)
            ->exists();

        if ($duplicate) {
            throw new RuntimeException('An account with this provider and email already exists.');
        }

        $account->fill([
            'email' => $email,
            'normalized_email' => $normalizedEmail,
            'display_name' => $data['display_name'] ?? $account->display_name,
            'plan' => $data['plan'] ?? $account->plan,
            'priority' => $data['priority'] ?? $account->priority,
            'enabled' => $data['enabled'] ?? $account->enabled,
            'metadata' => $this->mergeMetadata($account->getAttribute('metadata'), $data),
        ])->save();

        $this->events->record($account, 'ACCOUNT_UPDATED', 'Provider account metadata updated.');

        return $account;
    }

    /** Enables an account for orchestration. */
    public function enable(ProviderAccount $account): ProviderAccount
    {
        $account->forceFill(['enabled' => true, 'login_status' => AccountLoginStatus::Pending])->save();
        $this->events->record($account, 'ACCOUNT_ENABLED', 'Provider account enabled.');

        return $account;
    }

    /** Disables an account for orchestration. */
    public function disable(ProviderAccount $account): ProviderAccount
    {
        $account->forceFill(['enabled' => false, 'login_status' => AccountLoginStatus::Disabled])->save();
        $this->events->record($account, 'ACCOUNT_DISABLED', 'Provider account disabled.', AccountEventSeverity::Warning);

        return $account;
    }

    /** Creates account-local browser, Codex, and runtime directories. */
    public function createAccountDirectories(string $accountCode): array
    {
        $root = rtrim((string) config('accounts.storage_root'), DIRECTORY_SEPARATOR);
        $base = $root.DIRECTORY_SEPARATOR.$this->safeAccountCode($accountCode);

        foreach (['browser', 'codex', 'runtime'] as $directory) {
            File::ensureDirectoryExists($base.DIRECTORY_SEPARATOR.$directory, 0700, true);
        }

        return [
            'browser' => $accountCode.'/browser',
            'codex' => $accountCode.'/codex',
        ];
    }

    private function safeAccountCode(string $accountCode): string
    {
        if (! preg_match('/^ACC-\d{3,6}$/', $accountCode)) {
            abort(422, 'Invalid account code.');
        }

        return $accountCode;
    }

    private function mergeMetadata(mixed $metadata, array $data): array
    {
        $current = is_array($metadata) ? $metadata : [];

        return array_merge($current, ['notes' => $data['notes'] ?? ($current['notes'] ?? null)]);
    }

    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
