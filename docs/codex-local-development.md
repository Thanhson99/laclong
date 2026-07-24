# Codex Local Development

Recommended macOS flow:

```bash
cd apps/dashboard
php artisan serve
php artisan queue:work
pnpm --filter @laclong/account-worker dev
pnpm --filter @laclong/account-worker doctor
```

Example environment:

```text
LACLONG_WORKER_RUNTIME=local
LACLONG_ACCOUNT_STORAGE_ROOT=/Users/<user>/.laclong/accounts
CODEX_BIN=/path/to/codex
LACLONG_WORKER_BASE_URL=http://127.0.0.1:3010
LACLONG_WORKER_INTERNAL_TOKEN=local-dev-token
```

Local mode is preferred for manual browser verification because Chromium can open visibly on the host.
