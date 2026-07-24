import type { ProviderAccount, ProviderAdapter } from "@laclong/contracts";
import { isAccountEnabled } from "@laclong/provider-sdk";

/** Filters accounts that are routable at the current point in time. */
export async function filterEligibleAccounts(
  accounts: ProviderAccount[],
  adapter: ProviderAdapter,
  now: Date = new Date(),
): Promise<ProviderAccount[]> {
  const eligible: ProviderAccount[] = [];

  for (const account of accounts) {
    if (!isAccountEnabled(account, now)) {
      continue;
    }

    if (!(await adapter.healthCheck(account))) {
      continue;
    }

    eligible.push(account);
  }

  return eligible;
}
