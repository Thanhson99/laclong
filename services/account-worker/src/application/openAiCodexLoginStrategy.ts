import fs from "node:fs/promises";
import { CodexExecProcess } from "../codex/codexExecProcess.js";
import { CodexLoginProcess } from "../codex/codexLoginProcess.js";
import { CodexLoginStatusChecker } from "../codex/codexLoginStatusChecker.js";
import type { AccountActionResult, AccountUsageCheckResult } from "../contracts/accountTypes.js";
import type { AccountLoginContext, AccountLoginStrategy } from "./accountLoginStrategy.js";
import { PersistentBrowserManager } from "../browser/persistentBrowserManager.js";

export class OpenAiCodexLoginStrategy implements AccountLoginStrategy {
  public constructor(
    private readonly loginProcess: CodexLoginProcess,
    private readonly statusChecker: CodexLoginStatusChecker,
    private readonly execProcess: CodexExecProcess,
    private readonly browser: PersistentBrowserManager,
    private readonly runtime: "local" | "docker",
  ) {}

  public async login(context: AccountLoginContext): Promise<AccountActionResult> {
    await this.ensureDirectories(context);
    const browserContext = await this.browser.open(context.paths, this.runtime === "docker");

    try {
      const login = await this.loginProcess.login(context.paths);
      if (login.status !== "SUCCEEDED") {
        return {
          accountCode: context.accountCode,
          status: login.status,
          verificationType: login.verificationType ?? null,
          errorCode: login.errorCode,
          retryAt: login.retryAt,
          message: login.safeMessage,
        };
      }

      return this.checkSession(context);
    } finally {
      await this.browser.close(browserContext);
    }
  }

  public async continueVerification(context: Omit<AccountLoginContext, "mode" | "credential">): Promise<AccountActionResult> {
    await this.ensureDirectories(context);
    const browserContext = await this.browser.open(context.paths, this.runtime === "docker");

    try {
      return this.checkSession(context);
    } finally {
      await this.browser.close(browserContext);
    }
  }

  public async checkSession(context: Omit<AccountLoginContext, "mode" | "credential">): Promise<AccountActionResult> {
    const status = await this.statusChecker.check(context.paths);

    return {
      accountCode: context.accountCode,
      status: status.authenticated ? "SUCCEEDED" : "FAILED",
      sessionStatus: status.status ?? (status.authenticated ? "HEALTHY" : "MISSING"),
      authenticated: status.authenticated,
      verificationType: null,
      errorCode: status.authenticated ? undefined : (status.errorCode ?? "SESSION_NOT_AUTHENTICATED"),
      message: status.safeMessage,
    };
  }

  public async testCodex(context: Omit<AccountLoginContext, "mode" | "credential">): Promise<AccountActionResult> {
    await this.ensureDirectories(context);
    const result = await this.execProcess.smokeTest(context.paths);

    return {
      accountCode: context.accountCode,
      status: result.status,
      verificationType: null,
      errorCode: result.errorCode,
      retryAt: result.retryAt,
      message: result.safeMessage,
    };
  }

  public async checkUsage(context: Omit<AccountLoginContext, "mode" | "credential">): Promise<AccountUsageCheckResult> {
    await this.ensureDirectories(context);
    const session = await this.statusChecker.check(context.paths);

    if (!session.authenticated) {
      return {
        accountCode: context.accountCode,
        status: "ERROR",
        probeSucceeded: false,
        source: "codex_cli",
        errorCode: "SESSION_NOT_AUTHENTICATED",
        safeMessage: "Codex session is not authenticated.",
      };
    }

    const usage = await this.execProcess.checkUsage(context.paths);

    return {
      accountCode: context.accountCode,
      ...usage,
    };
  }

  private async ensureDirectories(context: Pick<AccountLoginContext, "paths">): Promise<void> {
    await fs.mkdir(context.paths.browserProfile, { recursive: true, mode: 0o700 });
    await fs.mkdir(context.paths.codexHome, { recursive: true, mode: 0o700 });
    await fs.mkdir(context.paths.runtime, { recursive: true, mode: 0o700 });
  }
}
