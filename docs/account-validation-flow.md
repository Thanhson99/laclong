# Account Validation Flow

The account detail page shows a validation checklist:

- account record created
- browser profile configured
- `CODEX_HOME` configured
- Codex login status
- session health
- usage probe status
- session persistence status

`Run validation` queues a session check first. It does not automatically login again. Usage check is only queued when no active account job blocks it.

Session persistence is not marked PASS automatically after login. To test persistence:

1. Stop account-worker.
2. Start account-worker again.
3. Click `Check session`.
4. Record the result manually.
