export type ProviderAccountStatus = "enabled" | "disabled" | "unavailable" | "expired";
export type ProviderModelStatus = "enabled" | "disabled";
export type RoutingStrategy = "priority" | "round_robin" | "weighted" | "least_recently_used" | "fallback";

/** Provider account metadata used by routing and provider adapters. */
export interface ProviderAccount {
  id: string;
  providerId: string;
  name: string;
  identifier: string;
  authenticationType: "api_key" | "oauth" | "session" | "local" | "mock";
  priority: number;
  weight: number;
  status: ProviderAccountStatus;
  cooldownUntil?: Date;
  lastUsedAt?: Date;
  metadata: Record<string, unknown>;
}

/** Provider model metadata exposed through the OpenAI-compatible models endpoint. */
export interface ProviderModel {
  id: string;
  providerId: string;
  name: string;
  slug: string;
  providerModelId: string;
  capabilities: string[];
  contextWindow: number;
  status: ProviderModelStatus;
  metadata: Record<string, unknown>;
}

/** Normalized request passed from HTTP transport into provider adapters. */
export interface ProviderRequest {
  requestId: string;
  model: string;
  messages: Array<{ role: "system" | "user" | "assistant"; content: string }>;
  stream: boolean;
  metadata: Record<string, unknown>;
}

/** Normalized provider response returned from provider adapters. */
export interface ProviderResponse {
  id: string;
  model: string;
  content: string;
  finishReason: "stop" | "length" | "tool_calls" | "error";
  usage: {
    inputTokens: number;
    outputTokens: number;
    totalTokens: number;
  };
  metadata: Record<string, unknown>;
}

/** Runtime context used by routing strategies. */
export interface RoutingContext {
  request: ProviderRequest;
  accounts: ProviderAccount[];
  model: ProviderModel;
}

/** Routing decision returned by a strategy before provider execution. */
export interface RoutingDecision {
  strategy: RoutingStrategy;
  account: ProviderAccount;
  reason: string;
}

/** Usage snapshot captured from a provider or account quota source. */
export interface UsageSnapshot {
  providerAccountId: string;
  limitType: string;
  usedValue: number;
  remainingValue: number | null;
  usedPercent: number | null;
  resetAt: Date | null;
  source: "provider" | "estimated" | "manual";
  recordedAt: Date;
  metadata: Record<string, unknown>;
}

/** Provider adapter contract implemented by every provider integration. */
export interface ProviderAdapter {
  supports(model: string): boolean;
  execute(request: ProviderRequest, account: ProviderAccount): Promise<ProviderResponse>;
  healthCheck(account: ProviderAccount): Promise<boolean>;
}
