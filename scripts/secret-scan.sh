#!/usr/bin/env bash
set -euo pipefail

if rg -n -I --pcre2 '(password|access_token|refresh_token|secret|cookie|auth_json)[[:space:]]*[:=][[:space:]]*["'\''](?!\[redacted\])[^"'\'']{8,}' \
  --glob '!pnpm-lock.yaml' \
  --glob '!apps/dashboard/composer.lock' \
  --glob '!docs/**' \
  --glob '!README.md' \
  --glob '!.env.example' \
  --glob '!node_modules/**' \
  --glob '!vendor/**' \
  --glob '!dist/**' \
  .; then
  exit 1
fi

exit 0
