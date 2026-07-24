# LacLong Account Worker

Fastify worker for account login orchestration. It exposes internal-only account endpoints, validates requests with Zod, isolates account paths under `LACLONG_ACCOUNT_STORAGE_ROOT`, redacts sensitive fields, and holds an in-memory runtime lock per account.

Current implementation is a foundation stub. It does not bypass CAPTCHA, MFA, OTP, email verification, or device confirmation, and it does not claim real Codex CLI login support until the container image includes Codex CLI and browser dependencies.
