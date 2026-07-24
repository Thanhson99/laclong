import type { AccountPaths, CodexLoginResult } from "../contracts/accountTypes.js";
import { detectVerification } from "../domain/verificationDetector.js";
import { redactText } from "../security/redaction.js";
import { detectRateLimit } from "./rateLimitDetector.js";
import type { ProcessRunner } from "./processRunner.js";

export class CodexLoginProcess {
  public constructor(
    private readonly codexBin: string,
    private readonly runner: ProcessRunner,
    private readonly timeoutMs: number,
    private readonly timezone = "Asia/Ho_Chi_Minh",
  ) {}

  /** Runs `codex login` with account-specific CODEX_HOME. */
  public async login(paths: AccountPaths): Promise<CodexLoginResult> {
    const result = await this.runner.run(this.codexBin, ["login"], {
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
      return { status: "TIMED_OUT", errorCode: "CODEX_LOGIN_TIMED_OUT", safeMessage: "Codex login timed out." };
    }

    const verificationType = detectVerification(output);
    if (verificationType) {
      return { status: "WAITING_FOR_USER", verificationType, safeMessage: "Manual verification is required." };
    }

    if (result.exitCode === 0) {
      return { status: "SUCCEEDED", safeMessage: "Codex login completed." };
    }

    return { status: "FAILED", errorCode: "CODEX_LOGIN_FAILED", safeMessage: "Codex login failed." };
  }
}
