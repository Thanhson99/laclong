import { buildApp } from "./server/app.js";
import { loadEnvironment } from "./config/environment.js";

const env = loadEnvironment();
const app = await buildApp({ env });

await app.listen({ host: env.LACLONG_WORKER_HOST, port: env.LACLONG_WORKER_PORT });
