import { describe, expect, it } from "vitest";
import { AccountLockRegistry } from "../src/domain/accountLock.js";
import { detectVerification } from "../src/domain/verificationDetector.js";
import { redact } from "../src/security/redaction.js";
import { AccountPathResolver } from "../src/security/pathResolver.js";
import { DomainAllowlist } from "../src/security/domainAllowlist.js";

describe("account worker security helpers", () => {
  it("rejects path traversal", () => {
    const resolver = new AccountPathResolver("/data/laclong/accounts");
    expect(() => resolver.resolve("../auth.json")).toThrow();
    expect(() => resolver.resolve("/tmp/auth.json")).toThrow();
    expect(() => resolver.resolveAccount("../bad")).toThrow();
    expect(resolver.resolve("ACC-000001/codex")).toContain("ACC-000001/codex");
    expect(resolver.resolveAccount("ACC-000001")).toMatchObject({
      browserProfile: expect.stringContaining("ACC-000001/browser"),
      codexHome: expect.stringContaining("ACC-000001/codex"),
    });
  });

  it("redacts credential fields", () => {
    expect(redact({ password: "secret", nested: { access_token: "token" } })).toEqual({
      password: "[redacted]",
      nested: { access_token: "[redacted]" },
    });
  });

  it("locks accounts sequentially", async () => {
    const locks = new AccountLockRegistry();
    await expect(
      locks.withLock("ACC-000001", async () => locks.withLock("ACC-000001", async () => true)),
    ).rejects.toThrow("already locked");
  });

  it("detects manual verification types", () => {
    expect(detectVerification("Please complete MFA")).toBe("MFA_REQUIRED");
    expect(detectVerification("captcha required")).toBe("CAPTCHA_REQUIRED");
  });

  it("enforces HTTPS domain allowlist for autofill", () => {
    const allowlist = new DomainAllowlist("auth.openai.com,chatgpt.com");
    expect(allowlist.allows("https://auth.openai.com/login")).toBe(true);
    expect(allowlist.allows("http://auth.openai.com/login")).toBe(false);
    expect(allowlist.allows("https://example.test/login")).toBe(false);
  });
});
