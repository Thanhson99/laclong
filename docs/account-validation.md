# Account Validation

Account validation is a queued operator action. It does not automatically reconnect or repair accounts.

Validation checks are reported as a checklist:

- Account record
- Account enabled
- Browser profile configured
- `CODEX_HOME` configured
- Worker available
- Codex CLI available
- Session status
- Usage status if the session is healthy
- Exact quota availability

Validation may queue a worker-backed session check under the `VALIDATE` job type. If the session is not healthy, usage is not checked automatically as part of validation.

The detail page also shows `Available for use: Yes/No`. This prepares routing eligibility without routing traffic in this phase. An account is available only when it is enabled, connected, session healthy, not usage rate-limited/exhausted/error, not cooling down, and has no active blocking job.
