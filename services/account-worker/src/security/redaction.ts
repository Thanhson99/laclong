const redactedKeys = new Set([
  "password",
  "authorization",
  "cookie",
  "set-cookie",
  "access_token",
  "refresh_token",
  "otp",
  "recovery_code",
  "auth",
]);

export function redact(value: unknown): unknown {
  if (Array.isArray(value)) {
    return value.map((item) => redact(item));
  }

  if (value && typeof value === "object") {
    return Object.fromEntries(
      Object.entries(value).map(([key, nested]) => [
        key,
        redactedKeys.has(key.toLowerCase()) ? "[redacted]" : redact(nested),
      ]),
    );
  }

  return value;
}

export function redactText(value: string): string {
  return value
    .replace(/(password|access_token|refresh_token|cookie|set-cookie|authorization)=\S+/gi, "$1=[redacted]")
    .replace(/[A-Z0-9._%+-]+:[A-Z0-9._%+-]+@[A-Z0-9.-]+/gi, "[redacted]");
}
