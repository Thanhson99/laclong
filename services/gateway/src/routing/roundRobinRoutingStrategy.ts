import type { RoutingContext, RoutingDecision } from "@laclong/contracts";
import { NoAvailableAccountError } from "../domain/errors.js";

/** Selects eligible accounts in deterministic round-robin order per model. */
export class RoundRobinRoutingStrategy {
  private readonly cursors = new Map<string, number>();

  public decide(context: RoutingContext): RoutingDecision {
    if (context.accounts.length === 0) {
      throw new NoAvailableAccountError();
    }

    const key = context.model.slug;
    const cursor = this.cursors.get(key) ?? 0;
    const account = context.accounts[cursor % context.accounts.length];
    this.cursors.set(key, cursor + 1);

    return {
      strategy: "round_robin",
      account,
      reason: "Selected the next eligible account in round-robin order.",
    };
  }
}
