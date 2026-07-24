<?php

declare(strict_types=1);

namespace App\Services\Credentials;

use App\Data\AccountCredentialData;
use App\Models\ProviderAccount;

interface CredentialVault
{
    /** Stores a credential and returns its secure reference. */
    public function store(ProviderAccount $account, AccountCredentialData $credential): string;

    /** Retrieves a credential by its secure reference. */
    public function retrieve(string $reference): AccountCredentialData;

    /** Replaces the credential stored by the given reference. */
    public function update(string $reference, AccountCredentialData $credential): void;

    /** Removes a credential from secure storage. */
    public function remove(string $reference): void;

    /** Determines whether the credential reference exists. */
    public function exists(string $reference): bool;
}
