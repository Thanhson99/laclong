import type { RoutingContext, RoutingDecision } from "@laclong/contracts";
import { NoAvailableAccountError } from "../domain/errors.js";

/** Selects the eligible account with the lowest numeric priority. */
export class PriorityRoutingStrategy {
  public decide(context: RoutingContext): RoutingDecision {
    const [account] = [...context.accounts].sort((left, right) => {
      if (left.priority !== right.priority) {
        return left.priority - right.priority;
      }

      return left.name.localeCompare(right.name);
    });

    if (!account) {
      throw new NoAvailableAccountError();
    }

    return {
      strategy: "priority",
      account,
      reason: "Selected the highest-priority eligible account.",
    };
  }
}
