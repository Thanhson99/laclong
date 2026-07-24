# Account Worker

`services/account-worker` is a Fastify and TypeScript service. It exposes:

- `GET /health`
- `POST /internal/accounts/:accountCode/login`
- `POST /internal/accounts/:accountCode/check-session`
- `POST /internal/accounts/:accountCode/test-codex`
- `POST /internal/accounts/:accountCode/reconnect`
- `POST /internal/accounts/:accountCode/continue-verification`
- `POST /internal/accounts/:accountCode/logout`

All internal endpoints require `Authorization: Bearer LACLONG_WORKER_INTERNAL_TOKEN`.

The worker now resolves account storage from `accountCode`, runs Codex CLI with account-specific `CODEX_HOME`, and reports degraded health when Codex CLI is missing. Docker mode attempts to install Codex CLI, but local macOS mode is preferred for visible browser verification.
