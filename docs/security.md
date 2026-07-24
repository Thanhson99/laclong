# Security

## Secrets

Do not commit tokens, API keys, access tokens, refresh tokens, session cookies, provider credentials, or `.env` files.

## Credential Storage

Credentials must be encrypted at rest. The credential encryption key must come from environment configuration and must not be checked into the repository.

## Logging

Do not log access tokens, refresh tokens, API keys, session cookies, or full prompts by default. Sensitive fields must be redacted before logs, telemetry, or metadata persistence.

## OAuth and Provider Policy

Unofficial OAuth integrations are **Experimental** until reviewed. Users are responsible for complying with AI provider terms, policies, quotas, and account rules.

LacLong must not be designed to evade provider policies, limits, or access controls.
