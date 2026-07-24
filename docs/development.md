# Development

## Prerequisites

- Node.js 20+
- pnpm 9+
- PHP 8.3+
- Composer 2+
- Docker and Docker Compose

## Setup

```bash
cp .env.example .env
make bootstrap
```

## Run

```bash
make up
```

## Checks

```bash
make test
make lint
make check
```

Scripts use `set -euo pipefail` and fail on test, lint, typecheck, or Docker Compose errors.
