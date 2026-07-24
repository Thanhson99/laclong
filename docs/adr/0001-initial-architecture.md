# ADR 0001: Initial Architecture

## Status

Accepted

## Context

LacLong needs to expose a single OpenAI-compatible endpoint while managing multiple providers, accounts, models, routing policies, request logs, and usage snapshots.

## Decision

Use a monorepo with a TypeScript Fastify gateway, Laravel dashboard, shared TypeScript contracts, Docker Compose local environment, and documentation-first boundaries.

## Consequences

- Gateway and dashboard can evolve independently.
- Provider adapters depend on contracts instead of dashboard internals.
- The dashboard can use Laravel migrations and encrypted casts for sensitive account data.
- Shared contracts reduce drift between provider execution and routing.
