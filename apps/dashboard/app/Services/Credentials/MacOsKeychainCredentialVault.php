<?php

declare(strict_types=1);

namespace App\Services\Credentials;

use App\Data\AccountCredentialData;
use App\Models\ProviderAccount;
use RuntimeException;
use Symfony\Component\Process\Process;

class MacOsKeychainCredentialVault implements CredentialVault
{
    private const SERVICE = 'laclong';

    public function store(ProviderAccount $account, AccountCredentialData $credential): string
    {
        $reference = sprintf('keychain://laclong/%s/%s', $account->provider->slug, $account->account_code);
        $this->update($reference, $credential);

        return $reference;
    }

    public function retrieve(string $reference): AccountCredentialData
    {
        $account = $this->accountKey($reference);
        $process = new Process(['security', 'find-generic-password', '-s', self::SERVICE, '-a', $account, '-w']);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Credential not found in macOS Keychain.');
        }

        $payload = json_decode(trim($process->getOutput()), true, flags: JSON_THROW_ON_ERROR);

        return new AccountCredentialData((string) $payload['username'], (string) $payload['password']);
    }

    public function update(string $reference, AccountCredentialData $credential): void
    {
        $account = $this->accountKey($reference);
        $payload = json_encode(['username' => $credential->username, 'password' => $credential->password], JSON_THROW_ON_ERROR);
        $process = new Process(['security', 'add-generic-password', '-U', '-s', self::SERVICE, '-a', $account, '-w']);
        $process->setInput($payload);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Unable to write credential to macOS Keychain.');
        }
    }

    public function remove(string $reference): void
    {
        (new Process(['security', 'delete-generic-password', '-s', self::SERVICE, '-a', $this->accountKey($reference)]))->run();
    }

    public function exists(string $reference): bool
    {
        $process = new Process(['security', 'find-generic-password', '-s', self::SERVICE, '-a', $this->accountKey($reference)]);
        $process->run();

        return $process->isSuccessful();
    }

    private function accountKey(string $reference): string
    {
        if (! str_starts_with($reference, 'keychain://laclong/')) {
            throw new RuntimeException('Unsupported keychain credential reference.');
        }

        return substr($reference, strlen('keychain://laclong/'));
    }
}
