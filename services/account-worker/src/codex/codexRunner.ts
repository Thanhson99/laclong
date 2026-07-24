import type { AccountActionResult, AccountJobType } from "../contracts/accountTypes.js";

export interface AccountCredentialPayload {
  username: string;
  password: string;
}

export interface AccountActionInput {
  accountCode: string;
  browserProfilePath: string;
  codexHomePath: string;
  action: AccountJobType;
  credential?: AccountCredentialPayload;
}

export class CodexRunner {
  /** Performs a conservative stub action without calling real OpenAI services in tests/dev. */
  public async run(input: AccountActionInput): Promise<AccountActionResult> {
    if ((input.action === "LOGIN" || input.action === "RECONNECT") && !input.credential) {
      return {
        status: "WAITING_FOR_USER",
        verificationType: "REQUIRED",
        message: "Manual verification is required.",
      };
    }

    return { status: "SUCCEEDED", message: "Account action completed by worker stub." };
  }
}
