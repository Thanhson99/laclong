import type { AccountPaths, CodexLoginStatus } from "../contracts/accountTypes.js";
import type { ProcessRunner } from "./processRunner.js";

export class CodexLoginStatusChecker {
  public constructor(
    private readonly codexBin: string,
    private readonly runner: ProcessRunner,
    private readonly timeoutMs: number,
  ) {}

  /** Runs `codex login status` with account-specific CODEX_HOME. */
  public async check(paths: AccountPaths): Promise<CodexLoginStatus> {
    const result = await this.runner.run(this.codexBin, ["login", "status"], {
      timeoutMs: this.timeoutMs,
      env: { ...process.env, CODEX_HOME: paths.codexHome },
      cwd: paths.root,
    });

    const output = `${result.stdout}\n${result.stderr}`;
    const parsed = parseCodexLoginStatus(result.exitCode, output);

    if (result.timedOut) {
      return { authenticated: false, status: "UNAVAILABLE", errorCode: "CODEX_LOGIN_STATUS_TIMED_OUT", safeMessage: "Codex login status timed out." };
    }

    return parsed;
  }
}

export function parseCodexLoginStatus(exitCode: number | null, output: string): CodexLoginStatus {
  const normalized = output.toLowerCase();
  const accountMatch = output.match(/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i);
  const authenticated =
    exitCode === 0 &&
    !normalized.includes("not logged in") &&
    !normalized.includes("not authenticated") &&
    !normalized.includes("login required");

  const status = authenticated ? "HEALTHY" : inferUnauthenticatedStatus(normalized);

  return {
    authenticated,
    status,
    errorCode: authenticated ? undefined : status === "REVOKED" ? "SESSION_REVOKED" : status === "EXPIRED" ? "SESSION_EXPIRED" : "SESSION_NOT_AUTHENTICATED",
    accountIdentifier: accountMatch?.[0],
    safeMessage: authenticated ? "Codex login status is authenticated." : "Codex login status is not authenticated.",
  };
}

function inferUnauthenticatedStatus(output: string): "MISSING" | "EXPIRED" | "REVOKED" {
  if (output.includes("revoked")) return "REVOKED";
  if (output.includes("expired")) return "EXPIRED";

  return "MISSING";
}
