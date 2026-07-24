# Architecture

## Why Monorepo

LacLong uses a monorepo because provider contracts, gateway behavior, dashboard data models, infrastructure, and documentation must evolve together. The structure keeps deployment units separate while allowing shared contracts to be versioned atomically.

## Why Laravel Dashboard

Laravel provides a mature backend framework for administrative workflows, migrations, encrypted casts, queues, policies, and future operator UI. The dashboard owns provider metadata, provider accounts, routing policies, request logs, and usage snapshots.

The Phase 0 dashboard uses minimal Blade routes. A complete UI is **Planned** and **Not implemented**.

## Why Node.js Gateway

The gateway is latency-sensitive HTTP infrastructure. Node.js with Fastify provides a small transport layer, good streaming primitives, JSON performance, and a strong TypeScript ecosystem for provider adapters.

## Provider Adapter Pattern

Every provider integration implements `ProviderAdapter`. The gateway talks to provider contracts instead of provider-specific SDKs. This keeps OpenAI, Anthropic, Gemini, OpenRouter, Ollama, and local models replaceable.

## Separation

The gateway does not depend on Laravel. The dashboard does not execute provider requests. Shared concepts live in contracts and database schema, while transport and business logic remain in their own services.

## Routing

Routing receives a normalized request, model metadata, and eligible accounts. Phase 0 implements priority and round-robin routing. Weighted, least recently used, and fallback routing are **Planned** and **Not implemented**.

Accounts are excluded when disabled, unavailable, expired, in cooldown, or failing health checks.

## Credential Protection

Provider credentials must be encrypted at rest. Laravel model foundations use encrypted casts for account credential data. The encryption key must come from environment configuration. Secrets must never be committed or logged.

## Logs and Usage Snapshots

Request logs record metadata such as request ID, provider, account, model, status, token counts, latency, and error type. Usage snapshots record account quota or usage state at a point in time. Full prompts and credentials are not logged by default.
