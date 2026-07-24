FROM node:20-alpine

WORKDIR /app

RUN corepack enable

COPY package.json pnpm-workspace.yaml ./
COPY packages ./packages
COPY services/gateway ./services/gateway

RUN pnpm install --frozen-lockfile=false
RUN pnpm --filter @laclong/gateway build

EXPOSE 3000

CMD ["pnpm", "--filter", "@laclong/gateway", "start"]
