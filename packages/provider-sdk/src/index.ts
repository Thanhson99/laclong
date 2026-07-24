import type { ProviderAccount } from "@laclong/contracts";

/** Returns true when an account can be considered for routing. */
export function isAccountEnabled(account: ProviderAccount, now: Date = new Date()): boolean {
  if (account.status !== "enabled") {
    return false;
  }

  if (account.cooldownUntil && account.cooldownUntil.getTime() > now.getTime()) {
    return false;
  }

  return true;
}
