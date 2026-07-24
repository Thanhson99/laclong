import type { AccountPaths, AccountUsageCheckResult, CodexExecResult } from "../contracts/accountTypes.js";
import { detectRateLimit } from "./rateLimitDetector.js";
import { redactText } from "../security/redaction.js";
import type { ProcessRunner } from "./processRunner.js";

export class CodexExecProcess {
  public constructor(
    private readonly codexBin: string,
    private readonly runner: ProcessRunner,
    private readonly timeoutMs: number,
    private readonly timezone: string,
  ) {}

  /** Runs a minimal Codex smoke prompt with account-specific CODEX_HOME. */
  public async smokeTest(paths: AccountPaths): Promise<CodexExecResult> {
    const result = await this.runner.run(this.codexBin, ["exec", "Reply with exactly: LACLONG_OK"], {
      timeoutMs: this.timeoutMs,
      env: { ...process.env, CODEX_HOME: paths.codexHome },
      cwd: paths.root,
    });

    const output = redactText(`${result.stdout}\n${result.stderr}`);
    const rateLimit = detectRateLimit(output, this.timezone);

    if (rateLimit.limited) {
      return {
        status: "RATE_LIMITED",
        errorCode: "CODEX_USAGE_LIMIT_REACHED",
        retryAt: rateLimit.retryAt,
        safeMessage: "Codex usage limit reached.",
      };
    }

    if (result.timedOut) {
      return { status: "TIMED_OUT", errorCode: "CODEX_EXEC_TIMED_OUT", safeMessage: "Codex smoke test timed out." };
    }

    if (result.exitCode === 0 && output.trim().endsWith("LACLONG_OK")) {
      return { status: "SUCCEEDED", safeMessage: "Codex smoke test completed." };
    }

    return { status: "FAILED", errorCode: "CODEX_EXEC_FAILED", safeMessage: "Codex smoke test failed." };
  }

  public async checkUsage(paths: AccountPaths): Promise<Omit<AccountUsageCheckResult, "accountCode">> {
    const smoke = await this.smokeTest(paths);

    if (smoke.status === "SUCCEEDED") {
      return {
        status: "AVAILABLE",
        probeSucceeded: true,
        source: "codex_cli",
        limitType: "codex_probe",
        safeMessage: "Codex account is currently usable.",
      };
    }

    if (smoke.status === "RATE_LIMITED") {
      return {
        status: "RATE_LIMITED",
        probeSucceeded: false,
        retryAt: smoke.retryAt,
        source: "codex_cli",
        errorCode: smoke.errorCode ?? "CODEX_USAGE_LIMIT_REACHED",
        safeMessage: "Codex usage limit reached.",
      };
    }

    if (smoke.status === "TIMED_OUT") {
      return {
        status: "ERROR",
        probeSucceeded: false,
        source: "codex_cli",
        errorCode: smoke.errorCode ?? "CODEX_EXEC_TIMED_OUT",
        safeMessage: "Codex usage probe timed out.",
      };
    }

    return {
      status: "ERROR",
      probeSucceeded: false,
      source: "codex_cli",
      errorCode: smoke.errorCode ?? "CODEX_EXEC_FAILED",
      safeMessage: "Codex usage probe failed.",
    };
  }
}
