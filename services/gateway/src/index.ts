import { loadGatewayConfig } from "./config/environment.js";
import { buildApp } from "./server/app.js";

const config = loadGatewayConfig();
const app = await buildApp();

await app.listen({ host: config.host, port: config.port });
