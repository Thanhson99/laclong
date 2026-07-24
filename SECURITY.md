# Security Policy

LacLong is in an early foundation phase. Treat all provider credentials and account metadata as sensitive.

## Required Practices

- Do not commit `.env`, API keys, access tokens, refresh tokens, session cookies, or provider secrets.
- Do not store provider credentials as plain text.
- Use an environment-provided encryption key for credential storage.
- Do not log access tokens, refresh tokens, API keys, or complete prompts by default.
- Redact sensitive fields before writing logs, telemetry, or request metadata.
- Mark unofficial OAuth integrations as **Experimental**.
- Follow provider terms, policies, quotas, and access controls.

## Non-goals

LacLong is not intended to evade provider policy, bypass quota systems, or automate unauthorized access.

## Reporting

Open a private security advisory or contact the maintainers before publishing vulnerability details.
