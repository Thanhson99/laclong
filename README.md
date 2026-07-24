# LacLong

## Account Management Status

LacLong includes a database-backed provider account registry in `apps/dashboard` and a separate internal `services/account-worker` foundation. Laravel is the control plane and the worker does not access MySQL directly.

Development commands:

```bash
docker compose up -d
docker compose exec dashboard php artisan migrate:fresh --seed
docker compose exec dashboard php artisan test
corepack pnpm --filter @laclong/account-worker test
```

Provider/account seed data is created by `DatabaseSeeder`. OpenAI Codex is marked login-supported; Anthropic, Gemini, OpenRouter, and Ollama are seeded as planned providers.

Credentials are stored through `CredentialVault`, using macOS Keychain or the encrypted-file vault. The database stores only credential references. Manual verification is required for CAPTCHA, MFA, OTP, email verification, and device confirmation.

Known limitations: single-account Codex login is wired through the worker and Codex CLI runtime checks. A real login still requires an operator to run local mode or a container image with working Codex CLI and browser dependencies, then complete OpenAI verification manually when prompted.

Account validation docs:

- [Account operations dashboard](docs/account-operations-dashboard.md)
- [Account session recovery](docs/account-session-recovery.md)
- [Account usage dashboard](docs/account-usage-dashboard.md)
- [Account validation](docs/account-validation.md)
- [Account UI](docs/account-ui.md)
- [Account manual login test](docs/account-manual-login-test.md)
- [Account usage check](docs/account-usage-check.md)
- [Account validation flow](docs/account-validation-flow.md)

Important account operations rule: session health and usage quota are separate concepts. A rate-limited Codex account can still be `CONNECTED` with a `HEALTHY` session. Reconnect is only for missing, expired, or revoked sessions. LacLong must not fabricate exact quota values when the Codex CLI cannot provide them.

> One gateway. Every AI.

LacLong is a self-hosted AI gateway and account orchestration platform that unifies AI providers, accounts, API keys, subscription sessions, and local models behind a single OpenAI-compatible endpoint.

## Status

LacLong is in **Phase 0 - Repository foundation**. The repository currently provides architectural scaffolding, a minimal TypeScript gateway with a mock provider, Laravel dashboard foundations, Docker Compose wiring, CI definitions, and documentation.

Production provider integrations, OAuth account management, automatic fallback, streaming, quota enforcement, and team features are **Planned** and **Not implemented**.

## Overview

LacLong sits between AI clients and AI providers. Clients call a single OpenAI-compatible gateway while LacLong owns provider contracts, routing decisions, account selection, request logging, and future usage snapshots.

```mermaid
flowchart TD
    Client[AI Clients] --> Gateway[LacLong Gateway]
    Gateway --> Router[Routing Engine]
    Router --> Accounts[Account Manager]
    Accounts --> OpenAI[OpenAI]
    Accounts --> Anthropic[Anthropic]
    Accounts --> Gemini[Gemini]
    Accounts --> Ollama[Ollama]
    Gateway --> Dashboard[Laravel Dashboard]
```

## Why LacLong?

The name is inspired by Lac Long Quan, a legendary figure in Vietnamese history and mythology associated with the origin of the Vietnamese people.

LacLong follows the same unifying idea: many providers, many accounts, many models, one gateway.

## Core Goals

- Provide one OpenAI-compatible endpoint for many AI clients.
- Keep the gateway independent from the Laravel dashboard.
- Use provider adapters behind stable contracts.
- Separate routing, provider execution, HTTP transport, account metadata, and observability.
- Protect credentials and avoid logging sensitive request data by default.

## Architecture

- `services/gateway`: Node.js, TypeScript, Fastify, Zod, Pino, and Vitest.
- `apps/dashboard`: Laravel-oriented dashboard foundation for provider, account, model, routing, log, and usage data.
- `packages/contracts`: shared TypeScript contracts for providers and routing.
- `packages/provider-sdk`: provider adapter helper package.
- `packages/shared`: shared errors and utility helpers.
- `infrastructure`: Docker, Nginx, and database assets.
- `docs`: architecture, development, security, provider integration, routing, roadmap, and ADRs.

The gateway does not depend on Laravel. The dashboard owns administrative data and future operator workflows.

## Current Capabilities

- OpenAI-compatible mock `POST /v1/chat/completions`.
- `GET /health` and `GET /v1/models`.
- Provider adapter contracts.
- Priority and round-robin routing implementations.
- Unified JSON error responses with request IDs.
- Laravel dashboard foundations, domain models, migrations, and minimal routes.
- Docker Compose local environment.

## Planned Capabilities

- OpenAI, Anthropic, Gemini, OpenRouter, and Ollama provider adapters.
- Credential lifecycle management and encrypted provider accounts.
- OAuth integrations where allowed by provider terms. Experimental integrations will be marked clearly.
- Usage snapshots, quota tracking, automatic fallback, and rate-limit handling.
- Streaming chat completions.
- Team workspaces, RBAC, audit logs, and MCP gateway support.

## Repository Structure

```text
laclong/
├── apps/dashboard
├── services/gateway
├── packages/contracts
├── packages/provider-sdk
├── packages/shared
├── infrastructure
├── docs
├── scripts
├── docker-compose.yml
├── Makefile
└── README.md
```

## Quick Start

```bash
cp .env.example .env
make bootstrap
make up
```

Local ports:

- Dashboard: `http://localhost:8080`
- Gateway: `http://localhost:3000`
- Health: `http://localhost:3000/health`
- MySQL: `127.0.0.1:3306`
- Redis: `127.0.0.1:6379`

## Configuration

Configuration is loaded from environment variables. Do not commit `.env`.

Important variables:

- `APP_TIMEZONE=Asia/Ho_Chi_Minh`
- `GATEWAY_PORT=3000`
- `DASHBOARD_PORT=8080`
- `MYSQL_DATABASE=laclong`
- `LACLONG_CREDENTIAL_KEY`

## API Example

```bash
curl -s http://localhost:3000/v1/chat/completions \
  -H 'content-type: application/json' \
  -d '{
    "model": "laclong-mock",
    "messages": [{"role": "user", "content": "Hello"}]
  }'
```

Expected mock response:

```json
{
  "object": "chat.completion",
  "model": "laclong-mock",
  "choices": [
    {
      "message": {
        "role": "assistant",
        "content": "Hello from LacLong."
      }
    }
  ]
}
```

## Development Commands

```bash
make bootstrap
make up
make down
make logs
make test
make lint
make check
```

Equivalent scripts are available under `scripts/`.

## Security Notes

- Never commit provider tokens, refresh tokens, API keys, or `.env`.
- Credentials must be encrypted at rest.
- Access tokens and refresh tokens must not be logged.
- Full prompts are not logged by default.
- Sensitive fields must be redacted before persistence or telemetry.
- Unofficial OAuth integrations are **Experimental** and must be documented as such.
- LacLong is not designed to bypass provider policies, quotas, or access controls.

## Roadmap

See [docs/roadmap.md](docs/roadmap.md).

## Contributing

Use focused pull requests, include tests for behavioral changes, and keep gateway, dashboard, and provider contracts separated.

## License

MIT. See [LICENSE](LICENSE).

## Disclaimer

LacLong users are responsible for complying with each AI provider's terms, usage policies, and account rules.
