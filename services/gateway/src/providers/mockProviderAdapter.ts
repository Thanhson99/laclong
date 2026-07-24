import type { ProviderAccount, ProviderAdapter, ProviderRequest, ProviderResponse } from "@laclong/contracts";
import { createId } from "@laclong/shared";

/** Mock provider used for local development and contract tests. */
export class MockProviderAdapter implements ProviderAdapter {
  public supports(model: string): boolean {
    return model === "laclong-mock";
  }

  public async execute(request: ProviderRequest, account: ProviderAccount): Promise<ProviderResponse> {
    return {
      id: createId("chatcmpl"),
      model: request.model,
      content: "Hello from LacLong.",
      finishReason: "stop",
      usage: {
        inputTokens: 0,
        outputTokens: 0,
        totalTokens: 0,
      },
      metadata: {
        providerAccountId: account.id,
      },
    };
  }

  public async healthCheck(account: ProviderAccount): Promise<boolean> {
    return account.status === "enabled";
  }
}
