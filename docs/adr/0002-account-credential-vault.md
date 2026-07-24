# ADR 0002: Account Credential Vault

## Status

Accepted.

## Decision

LacLong stores only `provider_accounts.credential_reference` in the database for this phase. It does not create an `account_credentials` table because no additional credential metadata is needed yet.

## Consequences

Secret values stay outside MySQL and queue payloads. macOS development can use Keychain, and container development can use the encrypted-file vault with an environment-provided master key.
