export const accountJobTypes = [
  "LOGIN",
  "CHECK_SESSION",
  "TEST_CODEX",
  "CHECK_USAGE",
  "RECONNECT",
  "LOGOUT",
  "CONTINUE_VERIFICATION",
  "VALIDATE",
] as const;

export type AccountJobType = (typeof accountJobTypes)[number];

export const accountJobStatuses = [
  "QUEUED",
  "DISPATCHED",
  "RUNNING",
  "WAITING_FOR_USER",
  "SUCCEEDED",
  "FAILED",
  "CANCELLED",
  "TIMED_OUT",
  "RATE_LIMITED",
] as const;

export type AccountJobStatus = (typeof accountJobStatuses)[number];

export type VerificationType =
  | "UNKNOWN"
  | "NOT_REQUIRED"
  | "REQUIRED"
  | "CAPTCHA_REQUIRED"
  | "MFA_REQUIRED"
  | "EMAIL_VERIFICATION_REQUIRED"
  | "DEVICE_CONFIRMATION_REQUIRED"
  | "VERIFIED";

export type AccountLoginMode = "manual" | "stored_credential";

export interface AccountCredentialPayload {
  username: string;
  password: string;
}

export interface AccountPaths {
  root: string;
  browserProfile: string;
  codexHome: string;
  runtime: string;
  lockFile: string;
}

export interface AccountActionResult {
  status: AccountJobStatus;
  accountCode?: string;
  sessionStatus?: "HEALTHY" | "MISSING" | "EXPIRED" | "REVOKED" | "UNAVAILABLE" | "ERROR";
  authenticated?: boolean;
  verificationType?: VerificationType | null;
  message?: string;
  errorCode?: string;
  retryAt?: string | null;
}

export interface CodexLoginResult {
  status: "SUCCEEDED" | "WAITING_FOR_USER" | "FAILED" | "TIMED_OUT" | "RATE_LIMITED";
  verificationType?: VerificationType;
  errorCode?: string;
  safeMessage?: string;
  retryAt?: string | null;
}

export interface CodexExecResult {
  status: "SUCCEEDED" | "FAILED" | "TIMED_OUT" | "RATE_LIMITED";
  errorCode?: string;
  safeMessage?: string;
  retryAt?: string | null;
}

export interface AccountUsageCheckResult {
  accountCode?: string;
  status: "AVAILABLE" | "RATE_LIMITED" | "EXHAUSTED" | "UNSUPPORTED" | "ERROR";
  probeSucceeded: boolean;
  usedPercent?: number;
  remainingValue?: number;
  limitType?: string;
  resetAt?: string;
  retryAt?: string | null;
  source: "codex_cli" | "provider_api" | "inferred";
  errorCode?: string;
  safeMessage: string;
}

export interface CodexLoginStatus {
  authenticated: boolean;
  status?: "HEALTHY" | "MISSING" | "EXPIRED" | "REVOKED" | "UNAVAILABLE" | "ERROR";
  errorCode?: string;
  accountIdentifier?: string;
  safeMessage: string;
}
