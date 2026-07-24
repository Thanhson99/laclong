<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Data\AccountCredentialData;
use App\Enums\AccountEventSeverity;
use App\Models\ProviderAccount;
use App\Services\Credentials\CredentialVault;

class AccountCredentialService
{
    public function __construct(
        private readonly CredentialVault $vault,
        private readonly AccountEventService $events,
    ) {}

    /** Stores or replaces the external credential reference for an account. */
    public function store(ProviderAccount $account, AccountCredentialData $credential): string
    {
        $reference = $account->credential_reference
            ? tap($account->credential_reference, fn (string $reference) => $this->vault->update($reference, $credential))
            : $this->vault->store($account, $credential);

        $account->forceFill(['credential_reference' => $reference])->save();
        $this->events->record($account, 'CREDENTIAL_UPDATED', 'Credential reference updated.', AccountEventSeverity::Security);

        return $reference;
    }

    /** Removes an account credential from the configured vault. */
    public function remove(ProviderAccount $account): void
    {
        if ($account->credential_reference) {
            $this->vault->remove($account->credential_reference);
        }

        $account->forceFill(['credential_reference' => null])->save();
        $this->events->record($account, 'CREDENTIAL_REMOVED', 'Credential reference removed.', AccountEventSeverity::Security);
    }

    /** Returns true when the account has a live vault reference. */
    public function exists(ProviderAccount $account): bool
    {
        return $account->credential_reference !== null && $this->vault->exists($account->credential_reference);
    }

    /** Retrieves a credential for immediate in-process worker dispatch only. */
    public function retrieve(ProviderAccount $account): ?AccountCredentialData
    {
        if (! $account->credential_reference) {
            return null;
        }

        return $this->vault->retrieve($account->credential_reference);
    }
}
