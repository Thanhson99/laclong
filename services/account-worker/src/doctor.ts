import fs from "node:fs/promises";
import process from "node:process";
import { chromium } from "playwright";
import { CodexCliLocator } from "./codex/codexCliLocator.js";
import { NodeProcessRunner } from "./codex/processRunner.js";
import { loadEnvironment } from "./config/environment.js";

const env = loadEnvironment();
const locator = new CodexCliLocator(env.CODEX_BIN, new NodeProcessRunner());
const codex = await locator.inspect();

async function storagePass(): Promise<boolean> {
  try {
    await fs.mkdir(env.LACLONG_ACCOUNT_STORAGE_ROOT, { recursive: true, mode: 0o700 });
    await fs.access(env.LACLONG_ACCOUNT_STORAGE_ROOT);

    return true;
  } catch {
    return false;
  }
}

const checks = [
  ["Node.js", process.version.length > 0],
  ["Codex CLI", codex.installed],
  ["Chromium", await chromiumPass()],
  ["Storage root", await storagePass()],
  ["Internal token", env.LACLONG_WORKER_INTERNAL_TOKEN.length > 0],
] as const;

for (const [label, pass] of checks) {
  console.log(`${label}: ${pass ? "PASS" : "FAIL"}`);
}

if (!codex.installed) {
  console.log(`Codex CLI error: ${codex.error ?? "UNKNOWN"}`);
}

process.exit(checks.every(([, pass]) => pass) ? 0 : 1);

async function chromiumPass(): Promise<boolean> {
  try {
    await fs.access(chromium.executablePath());

    return true;
  } catch {
    return false;
  }
}
