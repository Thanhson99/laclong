# Account Session Recovery

Session checks run against the account-specific Codex home:

```bash
CODEX_HOME=<account-specific-home> codex login status
```

The worker normalizes the result to `HEALTHY`, `MISSING`, `EXPIRED`, `REVOKED`, `UNAVAILABLE`, or `ERROR`. A worker availability problem sets `session_status = UNAVAILABLE`; it does not turn a temporarily unavailable worker into a login error.

Reconnect is only for accounts where login/session state indicates recovery is needed:

- `login_status = REAUTH_REQUIRED`
- `session_status = MISSING`
- `session_status = EXPIRED`
- `session_status = REVOKED`

Reconnect reuses the existing account code, browser profile, and `CODEX_HOME`. It does not create a new account, delete the old session first, or reset usage status to available. Usage must be checked separately after session recovery.

Continue verification reopens the existing browser profile and `CODEX_HOME` so the operator can manually finish MFA, CAPTCHA, email confirmation, or device confirmation. LacLong does not bypass those checks.
