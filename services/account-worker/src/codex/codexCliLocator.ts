import type { ProcessRunner } from "./processRunner.js";

export interface CodexCliStatus {
  installed: boolean;
  executable: string;
  version?: string;
  error?: "CODEX_CLI_NOT_FOUND" | "CODEX_VERSION_FAILED";
}

export class CodexCliLocator {
  public constructor(
    private readonly codexBin: string,
    private readonly runner: ProcessRunner,
  ) {}

  /** Resolves Codex CLI availability and version without throwing for missing CLI. */
  public async inspect(): Promise<CodexCliStatus> {
    try {
      const result = await this.runner.run(this.codexBin, ["--version"], {
        timeoutMs: 10_000,
        env: process.env,
      });

      if (result.exitCode !== 0) {
        return { installed: false, executable: this.codexBin, error: "CODEX_VERSION_FAILED" };
      }

      return {
        installed: true,
        executable: this.codexBin,
        version: parseCodexVersion(result.stdout || result.stderr),
      };
    } catch {
      return { installed: false, executable: this.codexBin, error: "CODEX_CLI_NOT_FOUND" };
    }
  }
}

export function parseCodexVersion(output: string): string {
  return output.trim().replace(/^codex\s+/i, "") || "unknown";
}
