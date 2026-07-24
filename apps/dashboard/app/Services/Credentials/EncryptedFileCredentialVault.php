<?php

declare(strict_types=1);

namespace App\Services\Credentials;

use App\Data\AccountCredentialData;
use App\Models\ProviderAccount;
use Illuminate\Support\Facades\File;
use RuntimeException;

class EncryptedFileCredentialVault implements CredentialVault
{
    public function __construct(
        private readonly string $path,
        private readonly string $masterKey,
    ) {}

    public function store(ProviderAccount $account, AccountCredentialData $credential): string
    {
        $reference = sprintf('encrypted-file://%s/%s', $account->provider->slug, $account->account_code);
        $this->update($reference, $credential);

        return $reference;
    }

    public function retrieve(string $reference): AccountCredentialData
    {
        $payload = json_decode((string) File::get($this->pathFor($reference)), true, flags: JSON_THROW_ON_ERROR);
        $key = $this->key();
        $ciphertext = base64_decode((string) $payload['ciphertext'], true);
        $nonce = base64_decode((string) $payload['nonce'], true);
        $tag = base64_decode((string) $payload['tag'], true);
        $plain = openssl_decrypt($ciphertext ?: '', 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce ?: '', $tag ?: '');

        if ($plain === false) {
            throw new RuntimeException('Unable to decrypt credential.');
        }

        $data = json_decode($plain, true, flags: JSON_THROW_ON_ERROR);

        return new AccountCredentialData((string) $data['username'], (string) $data['password']);
    }

    public function update(string $reference, AccountCredentialData $credential): void
    {
        $file = $this->pathFor($reference);
        File::ensureDirectoryExists(dirname($file), 0700, true);
        chmod(dirname($file), 0700);

        $nonce = random_bytes(12);
        $tag = '';
        $plain = json_encode([
            'username' => $credential->username,
            'password' => $credential->password,
        ], JSON_THROW_ON_ERROR);
        $ciphertext = openssl_encrypt($plain, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $nonce, $tag);

        if ($ciphertext === false) {
            throw new RuntimeException('Unable to encrypt credential.');
        }

        File::put($file, json_encode([
            'cipher' => 'aes-256-gcm',
            'nonce' => base64_encode($nonce),
            'tag' => base64_encode($tag),
            'ciphertext' => base64_encode($ciphertext),
        ], JSON_THROW_ON_ERROR));
        chmod($file, 0600);
    }

    public function remove(string $reference): void
    {
        File::delete($this->pathFor($reference));
    }

    public function exists(string $reference): bool
    {
        return File::exists($this->pathFor($reference));
    }

    private function pathFor(string $reference): string
    {
        if (! str_starts_with($reference, 'encrypted-file://')) {
            throw new RuntimeException('Unsupported encrypted file credential reference.');
        }

        $relative = substr($reference, strlen('encrypted-file://'));
        $relative = str_replace(['..', '\\'], '', $relative);

        return rtrim($this->path, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$relative.'.json';
    }

    private function key(): string
    {
        $key = str_starts_with($this->masterKey, 'base64:')
            ? base64_decode(substr($this->masterKey, 7), true)
            : $this->masterKey;

        if (! is_string($key) || strlen($key) < 32) {
            throw new RuntimeException('LACLONG_CREDENTIAL_MASTER_KEY must provide at least 32 bytes.');
        }

        return substr($key, 0, 32);
    }
}
