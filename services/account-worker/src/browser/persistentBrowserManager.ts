import fs from "node:fs/promises";
import { chromium, type BrowserContext } from "playwright";
import type { AccountPaths } from "../contracts/accountTypes.js";

export class PersistentBrowserManager {
  /** Opens a persistent Chromium profile and preserves the profile directory on close. */
  public async open(paths: AccountPaths, headless: boolean): Promise<BrowserContext> {
    await fs.mkdir(paths.browserProfile, { recursive: true, mode: 0o700 });

    return chromium.launchPersistentContext(paths.browserProfile, {
      headless,
      recordHar: undefined,
      recordVideo: undefined,
    });
  }

  public async close(context: BrowserContext | null): Promise<void> {
    if (context) {
      await context.close();
    }
  }
}
