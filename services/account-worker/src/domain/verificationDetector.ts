import type { VerificationType } from "../contracts/accountTypes.js";

export function detectVerification(message: string): VerificationType | null {
  const normalized = message.toLowerCase();

  if (normalized.includes("captcha")) return "CAPTCHA_REQUIRED";
  if (normalized.includes("mfa") || normalized.includes("two-factor") || normalized.includes("2fa")) return "MFA_REQUIRED";
  if (normalized.includes("email") && normalized.includes("verification")) return "EMAIL_VERIFICATION_REQUIRED";
  if (normalized.includes("device") && normalized.includes("confirmation")) return "DEVICE_CONFIRMATION_REQUIRED";
  if (normalized.includes("suspicious login") || normalized.includes("recovery flow")) return "UNKNOWN";

  return null;
}
