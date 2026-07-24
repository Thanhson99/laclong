# Codex Session Storage

Codex sessions are isolated per account and stored under account-specific browser and `CODEX_HOME` directories. Sessions are not permanent; OpenAI can require login again at any time.

Do not sync account storage, browser profiles, cookies, or `auth.json` into Git. Back up account storage carefully if the machine is replaced.

Docker mode is foundation-level in this phase. It can run the worker and health checks, but browser verification may be better handled in local mode.
