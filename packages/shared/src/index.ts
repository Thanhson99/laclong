/** Base application error that can be safely serialized. */
export class LacLongError extends Error {
  public readonly statusCode: number;
  public readonly code: string;

  public constructor(message: string, code: string, statusCode = 500) {
    super(message);
    this.name = "LacLongError";
    this.code = code;
    this.statusCode = statusCode;
  }
}

/** Creates a compact random identifier for local request correlation. */
export function createId(prefix: string): string {
  return `${prefix}_${crypto.randomUUID().replaceAll("-", "").slice(0, 24)}`;
}
