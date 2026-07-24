# Account Usage Dashboard

Usage checks are separate from session checks. A usage check is allowed only when `session_status = HEALTHY`.

The worker first verifies login status and then runs the lightweight Codex probe:

```text
Reply with exactly: LACLONG_OK
```

Each check writes an `account_usage_snapshots` row with normalized safe metadata only. Raw stdout, stderr, tokens, cookies, and auth files are not stored.

Latest usage fields on `provider_accounts` are only a cache for current UI state. History belongs in `account_usage_snapshots`.

LacLong must not fabricate quota. If Codex CLI does not provide exact usage, the UI should show `Exact quota unavailable` or `UNSUPPORTED`. Real quota values must have a source and recorded timestamp.

Rate limit handling keeps session state intact when the session remains authenticated:

```text
login_status = CONNECTED
session_status = HEALTHY
usage_status = RATE_LIMITED
usage_retry_at = <parsed retry time if available>
```
