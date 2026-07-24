import path from "node:path";
import type { AccountPaths } from "../contracts/accountTypes.js";

export class AccountPathResolver {
  public constructor(private readonly root: string) {}

  /** Resolves all account-local paths from a validated account code. */
  public resolveAccount(accountCode: string): AccountPaths {
    if (!/^[A-Z0-9-]+$/.test(accountCode)) {
      throw new Error("Invalid account code.");
    }

    const root = this.resolve(accountCode);

    return {
      root,
      browserProfile: path.join(root, "browser"),
      codexHome: path.join(root, "codex"),
      runtime: path.join(root, "runtime"),
      lockFile: path.join(root, "runtime", "account.lock"),
    };
  }

  /** Resolves an account-local relative path and rejects traversal or absolute input. */
  public resolve(relativePath: string): string {
    if (path.isAbsolute(relativePath) || relativePath.includes("..")) {
      throw new Error("Invalid account path.");
    }

    const resolved = path.resolve(this.root, relativePath);
    const root = path.resolve(this.root);

    if (!resolved.startsWith(root + path.sep)) {
      throw new Error("Invalid account path.");
    }

    return resolved;
  }
}
