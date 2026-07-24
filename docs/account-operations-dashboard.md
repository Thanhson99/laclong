# Account Operations Dashboard

The Laravel dashboard exposes `/accounts` as the account operations surface. It is for account management only; request routing, automatic account switching, CAPTCHA bypass, MFA bypass, and OTP bypass are out of scope.

The dashboard keeps three independent status groups:

- Login status: whether the account is connected, queued, disabled, or needs reauthentication.
- Session status: whether the account-specific `CODEX_HOME` has a healthy Codex CLI login session.
- Usage status: whether a healthy session can currently run the lightweight Codex probe.

A valid operational state is:

```text
login_status = CONNECTED
session_status = HEALTHY
usage_status = RATE_LIMITED
```

That means the account is still logged in and the session is healthy, but Codex usage is temporarily blocked by quota or rate limits. Do not reconnect this account unless the session becomes `MISSING`, `EXPIRED`, or `REVOKED`.

The main `/accounts` page includes quick add, summary cards, filters, pagination, bulk actions, the accounts table, and recent job polling. Quick add normalizes email by trimming and lowercasing it, then prevents duplicates by `provider_id + normalized_email`. Passwords are not accepted or stored.

Bulk actions are intentionally limited to session checks, usage checks, enable, and disable. Manual login is never bulked. Bulk usage checks skip accounts without a healthy session.
