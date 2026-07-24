import { LacLongError } from "@laclong/shared";

/** Raised when routing cannot find an eligible provider account. */
export class NoAvailableAccountError extends LacLongError {
  public constructor(message = "No available provider account can handle this request.") {
    super(message, "no_available_account", 503);
  }
}

/** Raised when a requested model is unknown or disabled. */
export class ModelNotFoundError extends LacLongError {
  public constructor(model: string) {
    super(`Model '${model}' is not available.`, "model_not_found", 404);
  }
}
