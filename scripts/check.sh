#!/usr/bin/env bash
set -euo pipefail

echo "Running LacLong full checks..."
corepack pnpm check
composer check --working-dir=apps/dashboard
docker compose config >/dev/null
