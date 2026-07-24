import type { ProviderAccount, ProviderModel } from "@laclong/contracts";

export interface ModelRegistry {
  accountsForProvider(providerId: string): ProviderAccount[];
  findModel(slug: string): ProviderModel | undefined;
  listModels(): ProviderModel[];
}

/** In-memory registry for the Phase 0 mock provider foundation. */
export class InMemoryModelRegistry implements ModelRegistry {
  private readonly models: ProviderModel[] = [
    {
      id: "model_mock",
      providerId: "provider_mock",
      name: "LacLong Mock",
      slug: "laclong-mock",
      providerModelId: "laclong-mock",
      capabilities: ["chat"],
      contextWindow: 8192,
      status: "enabled",
      metadata: {},
    },
  ];

  private readonly accounts: ProviderAccount[] = [
    {
      id: "acct_mock_primary",
      providerId: "provider_mock",
      name: "Mock Primary",
      identifier: "mock-primary",
      authenticationType: "mock",
      priority: 10,
      weight: 1,
      status: "enabled",
      metadata: {},
    },
  ];

  public listModels(): ProviderModel[] {
    return this.models.filter((model) => model.status === "enabled");
  }

  public findModel(slug: string): ProviderModel | undefined {
    return this.listModels().find((model) => model.slug === slug);
  }

  public accountsForProvider(providerId: string): ProviderAccount[] {
    return this.accounts.filter((account) => account.providerId === providerId);
  }
}
