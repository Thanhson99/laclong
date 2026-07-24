#!/usr/bin/env bash
set -euo pipefail

echo "Running LacLong lint checks..."
corepack pnpm lint
composer lint --working-dir=apps/dashboard
