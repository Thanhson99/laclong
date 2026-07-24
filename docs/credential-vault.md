# Credential Vault

Laravel binds `CredentialVault` to macOS Keychain when `LACLONG_CREDENTIAL_VAULT_DRIVER=keychain`, otherwise to an authenticated encrypted-file vault.

Encrypted-file vault requirements:

- `LACLONG_CREDENTIAL_MASTER_KEY` is required and must not be stored next to vault files.
- Vault directories are created with `0700`.
- Vault files are written with `0600`.
- AES-256-GCM is used for authenticated encryption.
