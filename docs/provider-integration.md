# Provider Integration

Provider integrations implement the TypeScript `ProviderAdapter` contract:

```ts
interface ProviderAdapter {
  supports(model: string): boolean;
  execute(request: ProviderRequest, account: ProviderAccount): Promise<ProviderResponse>;
  healthCheck(account: ProviderAccount): Promise<boolean>;
}
```

## Current

- `MockProviderAdapter` supports `laclong-mock`.

## Planned

- OpenAI provider.
- Anthropic provider.
- Gemini provider.
- OpenRouter provider.
- Ollama provider.
- Streaming response adapters.
- Rate-limit and retry metadata.

Provider adapters must not own account selection or HTTP route behavior.
