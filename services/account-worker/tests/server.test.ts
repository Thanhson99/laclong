import { describe, expect, it } from "vitest";
import { buildApp } from "../src/server/app.js";
import type { AccountLoginStrategy } from "../src/application/accountLoginStrategy.js";
import type { AccountActionResult } from "../src/contracts/accountTypes.js";

const strategy: AccountLoginStrategy = {
  login: async (context): Promise<AccountActionResult> => ({
    accountCode: context.accountCode,
    status: "WAITING_FOR_USER",
    verificationType: "MFA_REQUIRED",
    message: "Manual verification is required.",
  }),
  continueVerification: async (context): Promise<AccountActionResult> => ({
    accountCode: context.accountCode,
    status: "SUCCEEDED",
    verificationType: null,
    message: "Codex login status is authenticated.",
  }),
  checkSession: async (context): Promise<AccountActionResult> => ({
    accountCode: context.accountCode,
    status: "SUCCEEDED",
    verificationType: null,
    message: "Codex login status is authenticated.",
  }),
  testCodex: async (context): Promise<AccountActionResult> => ({
    accountCode: context.accountCode,
    status: "RATE_LIMITED",
    verificationType: null,
    errorCode: "CODEX_USAGE_LIMIT_REACHED",
    retryAt: "2026-08-14T11:54:00+07:00",
    message: "Codex usage limit reached.",
  }),
  checkUsage: async (context) => ({
    accountCode: context.accountCode,
    status: "RATE_LIMITED",
    probeSucceeded: false,
    retryAt: "2026-08-14T11:54:00+07:00",
    source: "codex_cli",
    errorCode: "CODEX_USAGE_LIMIT_REACHED",
    safeMessage: "Codex usage limit reached.",
  }),
};

describe("internal account API", () => {
  it("requires bearer token", async () => {
    const app = await buildApp({ strategy });
    const response = await app.inject({ method: "POST", url: "/internal/accounts/ACC-000001/login", payload: { mode: "manual" } });

    expect(response.statusCode).toBe(401);
  });

  it("handles manual login without echoing credentials", async () => {
    const app = await buildApp({ strategy });
    const response = await app.inject({
      method: "POST",
      url: "/internal/accounts/ACC-000001/login",
      headers: { authorization: "Bearer local-dev-token" },
      payload: { mode: "stored_credential", credential: { username: "account@example.test", password: "pw" } },
    });

    expect(response.statusCode).toBe(200);
    expect(response.json()).toMatchObject({ status: "WAITING_FOR_USER", verificationType: "MFA_REQUIRED" });
    expect(response.body).not.toContain("pw");
  });

  it("handles continue verification endpoint", async () => {
    const app = await buildApp({ strategy });
    const response = await app.inject({
      method: "POST",
      url: "/internal/accounts/ACC-000001/continue-verification",
      headers: { authorization: "Bearer local-dev-token" },
      payload: {},
    });

    expect(response.statusCode).toBe(200);
    expect(response.json()).toMatchObject({ status: "SUCCEEDED" });
  });

  it("returns safe rate-limit payloads from Codex smoke test endpoint", async () => {
    const app = await buildApp({ strategy });
    const response = await app.inject({
      method: "POST",
      url: "/internal/accounts/ACC-000001/test-codex",
      headers: { authorization: "Bearer local-dev-token" },
      payload: {},
    });

    expect(response.statusCode).toBe(200);
    expect(response.json()).toEqual({
      accountCode: "ACC-000001",
      status: "RATE_LIMITED",
      verificationType: null,
      errorCode: "CODEX_USAGE_LIMIT_REACHED",
      retryAt: "2026-08-14T11:54:00+07:00",
      message: "Codex usage limit reached.",
    });
    expect(response.body).not.toContain("usage limit reached access_token");
  });

  it("returns normalized usage check payloads", async () => {
    const app = await buildApp({ strategy });
    const response = await app.inject({
      method: "POST",
      url: "/internal/accounts/ACC-000001/check-usage",
      headers: { authorization: "Bearer local-dev-token" },
      payload: {},
    });

    expect(response.statusCode).toBe(200);
    expect(response.json()).toEqual({
      accountCode: "ACC-000001",
      status: "RATE_LIMITED",
      probeSucceeded: false,
      retryAt: "2026-08-14T11:54:00+07:00",
      source: "codex_cli",
      errorCode: "CODEX_USAGE_LIMIT_REACHED",
      safeMessage: "Codex usage limit reached.",
    });
  });
});
