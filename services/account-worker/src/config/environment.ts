import { z } from "zod";

const environmentSchema = z.object({
  LACLONG_WORKER_INTERNAL_TOKEN: z.string().min(1).default("local-dev-token"),
  LACLONG_ACCOUNT_STORAGE_ROOT: z.string().min(1).default("/data/laclong/accounts"),
  LACLONG_WORKER_HOST: z.string().default("0.0.0.0"),
  LACLONG_WORKER_PORT: z.coerce.number().int().positive().default(3010),
  LACLONG_WORKER_RUNTIME: z.enum(["local", "docker"]).default("docker"),
  LACLONG_LOGIN_TIMEOUT_MS: z.coerce.number().int().positive().default(300_000),
  LACLONG_TIMEZONE: z.string().min(1).default("Asia/Ho_Chi_Minh"),
  CODEX_BIN: z.string().min(1).default("codex"),
  OPENAI_LOGIN_ALLOWED_HOSTS: z.string().default("auth.openai.com,chatgpt.com"),
});

export type WorkerEnvironment = z.infer<typeof environmentSchema>;

export function loadEnvironment(env: NodeJS.ProcessEnv = process.env): WorkerEnvironment {
  return environmentSchema.parse(env);
}
