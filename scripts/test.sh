#!/usr/bin/env bash
set -euo pipefail

echo "Running LacLong tests..."
corepack pnpm test
composer test --working-dir=apps/dashboard
