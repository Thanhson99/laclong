import type { ProviderResponse } from "@laclong/contracts";

/** Converts an internal provider response to a basic OpenAI-compatible response. */
export function toOpenAiChatCompletion(response: ProviderResponse): Record<string, unknown> {
  return {
    id: response.id,
    object: "chat.completion",
    created: Math.floor(Date.now() / 1000),
    model: response.model,
    choices: [
      {
        index: 0,
        message: {
          role: "assistant",
          content: response.content,
        },
        finish_reason: response.finishReason,
      },
    ],
    usage: {
      prompt_tokens: response.usage.inputTokens,
      completion_tokens: response.usage.outputTokens,
      total_tokens: response.usage.totalTokens,
    },
  };
}
