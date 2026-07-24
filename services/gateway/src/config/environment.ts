export interface GatewayConfig {
  host: string;
  port: number;
  timezone: string;
}

/** Reads gateway configuration from environment variables. */
export function loadGatewayConfig(env: NodeJS.ProcessEnv = process.env): GatewayConfig {
  return {
    host: env.GATEWAY_HOST ?? "127.0.0.1",
    port: Number(env.GATEWAY_PORT ?? 3000),
    timezone: env.APP_TIMEZONE ?? "Asia/Ho_Chi_Minh",
  };
}
