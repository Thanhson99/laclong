import Fastify, { type FastifyInstance } from "fastify";
import fs from "node:fs/promises";
import { chromium } from "playwright";
import { ZodError } from "zod";
import type { AccountLoginStrategy } from "../application/accountLoginStrategy.js";
import { OpenAiCodexLoginStrategy } from "../application/openAiCodexLoginStrategy.js";
import { PersistentBrowserManager } from "../browser/persistentBrowserManager.js";
import { CodexExecProcess } from "../codex/codexExecProcess.js";
import { CodexCliLocator } from "../codex/codexCliLocator.js";
import { CodexLoginProcess } from "../codex/codexLoginProcess.js";
import { CodexLoginStatusChecker } from "../codex/codexLoginStatusChecker.js";
import { NodeProcessRunner } from "../codex/processRunner.js";
import { loadEnvironment, type WorkerEnvironment } from "../config/environment.js";
import { AccountLockRegistry } from "../domain/accountLock.js";
import { redact } from "../security/redaction.js";
import { AccountPathResolver } from "../security/pathResolver.js";
import { accountCodeParamsSchema, accountLoginRequestSchema, emptyAccountActionSchema } from "./schemas.js";

export interface WorkerDependencies {
  env?: WorkerEnvironment;
  strategy?: AccountLoginStrategy;
  cliLocator?: CodexCliLocator;
  locks?: AccountLockRegistry;
}

export async function buildApp(dependencies: WorkerDependencies = {}): Promise<FastifyInstance> {
  const env = dependencies.env ?? loadEnvironment();
  const processRunner = new NodeProcessRunner();
  const cliLocator = dependencies.cliLocator ?? new CodexCliLocator(env.CODEX_BIN, processRunner);
  const strategy =
    dependencies.strategy ??
    new OpenAiCodexLoginStrategy(
      new CodexLoginProcess(env.CODEX_BIN, processRunner, env.LACLONG_LOGIN_TIMEOUT_MS, env.LACLONG_TIMEZONE),
      new CodexLoginStatusChecker(env.CODEX_BIN, processRunner, env.LACLONG_LOGIN_TIMEOUT_MS),
      new CodexExecProcess(env.CODEX_BIN, processRunner, env.LACLONG_LOGIN_TIMEOUT_MS, env.LACLONG_TIMEZONE),
      new PersistentBrowserManager(),
      env.LACLONG_WORKER_RUNTIME,
    );
  const locks = dependencies.locks ?? new AccountLockRegistry();
  const paths = new AccountPathResolver(env.LACLONG_ACCOUNT_STORAGE_ROOT);
  const app = Fastify({
    logger: {
      redact: ["req.headers.authorization", "req.headers.cookie", "res.headers.set-cookie", "password", "*.password"],
    },
  });

  app.addHook("preHandler", async (request, reply) => {
    if (request.url === "/health") return;
    const authorization = request.headers.authorization;
    if (authorization !== `Bearer ${env.LACLONG_WORKER_INTERNAL_TOKEN}`) {
      return reply.status(401).send({ error: { code: "unauthorized", message: "Invalid internal token." } });
    }
  });

  app.setErrorHandler((error, request, reply) => {
    if (error instanceof ZodError) {
      return reply.status(400).send({ error: { code: "invalid_request", details: error.flatten() } });
    }

    const message = error instanceof Error ? error.message : "Unknown worker error.";
    const stack = error instanceof Error ? error.stack : undefined;
    request.log.error(redact({ message, stack }));
    return reply.status(500).send({ error: { code: "worker_error", message } });
  });

  app.get("/health", async () => {
    const codex = await cliLocator.inspect();
    const browserInstalled = await chromiumInstalled();

    return {
      status: codex.installed && browserInstalled ? "ok" : "degraded",
      service: "laclong-account-worker",
      runtime: env.LACLONG_WORKER_RUNTIME,
      codex,
      browser: {
        installed: browserInstalled,
      },
    };
  });

  app.post("/internal/accounts/:accountCode/login", async (request) => {
    const params = accountCodeParamsSchema.parse(request.params);
    const body = accountLoginRequestSchema.parse(request.body);
    const accountPaths = paths.resolveAccount(params.accountCode);

    return locks.withLock(params.accountCode, () =>
      strategy.login({
        accountCode: params.accountCode,
        mode: body.mode,
        credential: body.credential,
        paths: accountPaths,
      }),
    );
  });

  app.post("/internal/accounts/:accountCode/reconnect", async (request) => {
    const params = accountCodeParamsSchema.parse(request.params);
    const body = accountLoginRequestSchema.parse(request.body);
    const accountPaths = paths.resolveAccount(params.accountCode);

    return locks.withLock(params.accountCode, () =>
      strategy.login({
        accountCode: params.accountCode,
        mode: body.mode,
        credential: body.credential,
        paths: accountPaths,
      }),
    );
  });

  app.post("/internal/accounts/:accountCode/continue-verification", async (request) => {
    emptyAccountActionSchema.parse(request.body ?? {});
    const params = accountCodeParamsSchema.parse(request.params);
    const accountPaths = paths.resolveAccount(params.accountCode);

    return locks.withLock(params.accountCode, () =>
      strategy.continueVerification({ accountCode: params.accountCode, paths: accountPaths }),
    );
  });

  app.post("/internal/accounts/:accountCode/check-session", async (request) => {
    emptyAccountActionSchema.parse(request.body ?? {});
    const params = accountCodeParamsSchema.parse(request.params);
    const accountPaths = paths.resolveAccount(params.accountCode);

    return locks.withLock(params.accountCode, () =>
      strategy.checkSession({ accountCode: params.accountCode, paths: accountPaths }),
    );
  });

  app.post("/internal/accounts/:accountCode/test-codex", async (request) => {
    emptyAccountActionSchema.parse(request.body ?? {});
    const params = accountCodeParamsSchema.parse(request.params);
    const accountPaths = paths.resolveAccount(params.accountCode);

    return locks.withLock(params.accountCode, () =>
      strategy.testCodex({ accountCode: params.accountCode, paths: accountPaths }),
    );
  });

  app.post("/internal/accounts/:accountCode/check-usage", async (request) => {
    emptyAccountActionSchema.parse(request.body ?? {});
    const params = accountCodeParamsSchema.parse(request.params);
    const accountPaths = paths.resolveAccount(params.accountCode);

    return locks.withLock(params.accountCode, () =>
      strategy.checkUsage({ accountCode: params.accountCode, paths: accountPaths }),
    );
  });

  app.post("/internal/accounts/:accountCode/logout", async (request) => {
    emptyAccountActionSchema.parse(request.body ?? {});
    const params = accountCodeParamsSchema.parse(request.params);

    return { accountCode: params.accountCode, status: "FAILED", errorCode: "LOGOUT_NOT_IMPLEMENTED", message: "Logout is not implemented yet." };
  });

  return app;
}

async function chromiumInstalled(): Promise<boolean> {
  try {
    await fs.access(chromium.executablePath());

    return true;
  } catch {
    return false;
  }
}
