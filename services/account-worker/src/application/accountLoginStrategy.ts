import type { AccountCredentialPayload, AccountLoginMode, AccountActionResult, AccountPaths, AccountUsageCheckResult } from "../contracts/accountTypes.js";

export interface AccountLoginContext {
  accountCode: string;
  mode: AccountLoginMode;
  paths: AccountPaths;
  credential?: AccountCredentialPayload;
}

export interface AccountLoginStrategy {
  login(context: AccountLoginContext): Promise<AccountActionResult>;
  continueVerification(context: Omit<AccountLoginContext, "mode" | "credential">): Promise<AccountActionResult>;
  checkSession(context: Omit<AccountLoginContext, "mode" | "credential">): Promise<AccountActionResult>;
  testCodex(context: Omit<AccountLoginContext, "mode" | "credential">): Promise<AccountActionResult>;
  checkUsage(context: Omit<AccountLoginContext, "mode" | "credential">): Promise<AccountUsageCheckResult>;
}
