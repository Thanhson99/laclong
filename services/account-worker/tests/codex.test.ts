import { describe, expect, it } from "vitest";
import { CodexExecProcess } from "../src/codex/codexExecProcess.js";
import { CodexCliLocator, parseCodexVersion } from "../src/codex/codexCliLocator.js";
import { CodexLoginProcess } from "../src/codex/codexLoginProcess.js";
import { parseCodexLoginStatus } from "../src/codex/codexLoginStatusChecker.js";
import { detectRateLimit, parseRetryAt } from "../src/codex/rateLimitDetector.js";
import type { ProcessRunner } from "../src/codex/processRunner.js";
import type { AccountPaths } from "../src/contracts/accountTypes.js";

const paths: AccountPaths = {
  root: "/tmp/ACC-000001",
  browserProfile: "/tmp/ACC-000001/browser",
  codexHome: "/tmp/ACC-000001/codex",
  runtime: "/tmp/ACC-000001/runtime",
  lockFile: "/tmp/ACC-000001/runtime/account.lock",
};

function runner(result: Awaited<ReturnType<ProcessRunner["run"]>>): ProcessRunner {
  return { run: async () => result };
}

describe("Codex runtime services", () => {
  it("parses Codex version output", () => {
    expect(parseCodexVersion("codex 1.2.3\n")).toBe("1.2.3");
  });

  it("reports missing Codex CLI as typed status", async () => {
    const locator = new CodexCliLocator("missing-codex", {
      run: async () => {
        throw new Error("ENOENT");
      },
    });

    await expect(locator.inspect()).resolves.toMatchObject({
      installed: false,
      error: "CODEX_CLI_NOT_FOUND",
    });
  });

  it("maps login timeout", async () => {
    const process = new CodexLoginProcess(
      "codex",
      runner({ exitCode: null, signal: "SIGTERM", stdout: "", stderr: "", timedOut: true }),
      1,
    );

    await expect(process.login(paths)).resolves.toMatchObject({
      status: "TIMED_OUT",
      errorCode: "CODEX_LOGIN_TIMED_OUT",
    });
  });

  it("maps login success and failure", async () => {
    await expect(
      new CodexLoginProcess(
        "codex",
        runner({ exitCode: 0, signal: null, stdout: "ok", stderr: "", timedOut: false }),
        1,
      ).login(paths),
    ).resolves.toMatchObject({ status: "SUCCEEDED" });

    await expect(
      new CodexLoginProcess(
        "codex",
        runner({ exitCode: 1, signal: null, stdout: "", stderr: "failed", timedOut: false }),
        1,
      ).login(paths),
    ).resolves.toMatchObject({ status: "FAILED" });
  });

  it("parses Codex login status fixtures", () => {
    expect(parseCodexLoginStatus(0, "Logged in as account@example.test")).toMatchObject({
      authenticated: true,
      status: "HEALTHY",
    });
    expect(parseCodexLoginStatus(1, "Not logged in")).toMatchObject({
      authenticated: false,
      status: "MISSING",
      errorCode: "SESSION_NOT_AUTHENTICATED",
    });
    expect(parseCodexLoginStatus(1, "Session expired")).toMatchObject({
      authenticated: false,
      status: "EXPIRED",
      errorCode: "SESSION_EXPIRED",
    });
    expect(parseCodexLoginStatus(1, "Session revoked")).toMatchObject({
      authenticated: false,
      status: "REVOKED",
      errorCode: "SESSION_REVOKED",
    });
  });

  it("detects usage limits and parses retry timestamp", () => {
    const output =
      "You've hit your usage limit. Upgrade to Plus to continue using Codex, or try again at Aug 14th, 2026 11:54 AM.";

    expect(detectRateLimit(output, "Asia/Ho_Chi_Minh")).toMatchObject({
      limited: true,
      retryAt: "2026-08-14T11:54:00+07:00",
    });

    expect(parseRetryAt("try again after August 14, 2026 11:54 AM", "Asia/Ho_Chi_Minh")).toBe(
      "2026-08-14T11:54:00+07:00",
    );
  });

  it("reports rate limit without retry timestamp when missing", async () => {
    const process = new CodexExecProcess(
      "codex",
      runner({ exitCode: 1, signal: null, stdout: "", stderr: "quota exceeded", timedOut: false }),
      1,
      "Asia/Ho_Chi_Minh",
    );

    await expect(process.smokeTest(paths)).resolves.toMatchObject({
      status: "RATE_LIMITED",
      retryAt: null,
      errorCode: "CODEX_USAGE_LIMIT_REACHED",
    });
  });

  it("redacts raw output from rate-limit response", async () => {
    const process = new CodexExecProcess(
      "codex",
      runner({
        exitCode: 1,
        signal: null,
        stdout: "",
        stderr: "usage limit reached access_token=secret-token try again after August 14, 2026 11:54 AM",
        timedOut: false,
      }),
      1,
      "Asia/Ho_Chi_Minh",
    );

    await expect(process.smokeTest(paths)).resolves.toEqual({
      status: "RATE_LIMITED",
      errorCode: "CODEX_USAGE_LIMIT_REACHED",
      retryAt: "2026-08-14T11:54:00+07:00",
      safeMessage: "Codex usage limit reached.",
    });
  });

  it("keeps non-rate-limit smoke test failures as failed", async () => {
    const process = new CodexExecProcess(
      "codex",
      runner({ exitCode: 1, signal: null, stdout: "", stderr: "network failed", timedOut: false }),
      1,
      "Asia/Ho_Chi_Minh",
    );

    await expect(process.smokeTest(paths)).resolves.toMatchObject({
      status: "FAILED",
      errorCode: "CODEX_EXEC_FAILED",
    });
  });

  it("normalizes successful usage probes without inventing quota", async () => {
    const process = new CodexExecProcess(
      "codex",
      runner({ exitCode: 0, signal: null, stdout: "LACLONG_OK", stderr: "", timedOut: false }),
      1,
      "Asia/Ho_Chi_Minh",
    );

    await expect(process.checkUsage(paths)).resolves.toEqual({
      status: "AVAILABLE",
      probeSucceeded: true,
      source: "codex_cli",
      limitType: "codex_probe",
      safeMessage: "Codex account is currently usable.",
    });
  });
});
