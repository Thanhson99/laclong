import { describe, expect, it } from "vitest";
import type { ProviderAccount, RoutingContext } from "@laclong/contracts";
import { NoAvailableAccountError } from "../src/domain/errors.js";
import { PriorityRoutingStrategy } from "../src/routing/priorityRoutingStrategy.js";
import { RoundRobinRoutingStrategy } from "../src/routing/roundRobinRoutingStrategy.js";

const accounts: ProviderAccount[] = [
  {
    id: "acct_b",
    providerId: "provider_mock",
    name: "B",
    identifier: "b",
    authenticationType: "mock",
    priority: 20,
    weight: 1,
    status: "enabled",
    metadata: {},
  },
  {
    id: "acct_a",
    providerId: "provider_mock",
    name: "A",
    identifier: "a",
    authenticationType: "mock",
    priority: 10,
    weight: 1,
    status: "enabled",
    metadata: {},
  },
];

const context: RoutingContext = {
  accounts,
  model: {
    id: "model_mock",
    providerId: "provider_mock",
    name: "Mock",
    slug: "laclong-mock",
    providerModelId: "laclong-mock",
    capabilities: ["chat"],
    contextWindow: 8192,
    status: "enabled",
    metadata: {},
  },
  request: {
    requestId: "req_test",
    model: "laclong-mock",
    messages: [{ role: "user", content: "Hello" }],
    stream: false,
    metadata: {},
  },
};

describe("routing strategies", () => {
  it("selects the highest-priority eligible account", () => {
    const decision = new PriorityRoutingStrategy().decide(context);

    expect(decision.account.id).toBe("acct_a");
    expect(decision.strategy).toBe("priority");
  });

  it("selects accounts in round-robin order", () => {
    const strategy = new RoundRobinRoutingStrategy();

    expect(strategy.decide(context).account.id).toBe("acct_b");
    expect(strategy.decide(context).account.id).toBe("acct_a");
    expect(strategy.decide(context).account.id).toBe("acct_b");
  });

  it("throws a typed error when no account is available", () => {
    expect(() => new PriorityRoutingStrategy().decide({ ...context, accounts: [] })).toThrow(NoAvailableAccountError);
  });
});
