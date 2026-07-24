import type { ProviderAdapter, ProviderRequest, ProviderResponse } from "@laclong/contracts";
import { ModelNotFoundError } from "../domain/errors.js";
import { filterEligibleAccounts } from "../routing/accountEligibility.js";
import { PriorityRoutingStrategy } from "../routing/priorityRoutingStrategy.js";
import type { ModelRegistry } from "./modelRegistry.js";

/** Coordinates model lookup, account routing, and provider execution. */
export class ChatCompletionService {
  public constructor(
    private readonly registry: ModelRegistry,
    private readonly adapter: ProviderAdapter,
    private readonly routing = new PriorityRoutingStrategy(),
  ) {}

  public async complete(request: ProviderRequest): Promise<ProviderResponse> {
    const model = this.registry.findModel(request.model);

    if (!model || !this.adapter.supports(request.model)) {
      throw new ModelNotFoundError(request.model);
    }

    const accounts = await filterEligibleAccounts(this.registry.accountsForProvider(model.providerId), this.adapter);
    const decision = this.routing.decide({ request, accounts, model });

    return this.adapter.execute(request, decision.account);
  }
}
