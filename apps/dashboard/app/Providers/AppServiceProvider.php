<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Credentials\CredentialVault;
use App\Services\Credentials\EncryptedFileCredentialVault;
use App\Services\Credentials\MacOsKeychainCredentialVault;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CredentialVault::class, function (): CredentialVault {
            if (config('accounts.credential_vault_driver') === 'keychain') {
                return new MacOsKeychainCredentialVault;
            }

            return new EncryptedFileCredentialVault(
                (string) config('accounts.credential_vault_path'),
                (string) config('accounts.credential_master_key'),
            );
        });
    }
}
