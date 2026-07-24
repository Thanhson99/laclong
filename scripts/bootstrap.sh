#!/usr/bin/env bash
set -euo pipefail

echo "Bootstrapping LacLong dependencies..."

if command -v corepack >/dev/null 2>&1; then
  corepack pnpm install
elif command -v pnpm >/dev/null 2>&1; then
  pnpm install
else
  echo "pnpm is required for the TypeScript workspace. Install pnpm or enable Corepack."
  exit 1
fi

if command -v composer >/dev/null 2>&1; then
  composer install --working-dir=apps/dashboard
else
  echo "composer is required for the Laravel dashboard."
  exit 1
fi
