FROM node:20-bookworm

WORKDIR /app

ARG CODEX_NPM_PACKAGE=@openai/codex

RUN corepack enable \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        fonts-liberation \
        libasound2 \
        libatk-bridge2.0-0 \
        libatk1.0-0 \
        libcups2 \
        libdbus-1-3 \
        libdrm2 \
        libgbm1 \
        libgtk-3-0 \
        libnss3 \
        libx11-xcb1 \
        libxcomposite1 \
        libxdamage1 \
        libxfixes3 \
        libxkbcommon0 \
        libxrandr2 \
        xdg-utils \
    && rm -rf /var/lib/apt/lists/*

COPY package.json pnpm-workspace.yaml ./
COPY packages ./packages
COPY services/account-worker ./services/account-worker

RUN pnpm install --frozen-lockfile=false
RUN pnpm --filter @laclong/account-worker exec playwright install chromium
RUN pnpm --filter @laclong/account-worker build
RUN npm install -g "${CODEX_NPM_PACKAGE}" || true

RUN useradd --create-home --shell /bin/bash laclong \
    && mkdir -p /data/laclong/accounts \
    && chown -R laclong:laclong /app /data/laclong

EXPOSE 3010

USER laclong

CMD ["pnpm", "--filter", "@laclong/account-worker", "start"]
