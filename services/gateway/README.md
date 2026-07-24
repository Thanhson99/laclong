# LacLong Gateway

Node.js TypeScript gateway using Fastify, Zod, Pino, and Vitest.

Current endpoints:

- `GET /health`
- `GET /v1/models`
- `POST /v1/chat/completions`

Only the `laclong-mock` provider is implemented. Streaming, real provider adapters, rate-limit handling, and fallback are **Planned** and **Not implemented**.
