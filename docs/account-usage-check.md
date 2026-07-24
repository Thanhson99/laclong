# Account Usage Check

LacLong checks usage through account-worker endpoint:

```text
POST /internal/accounts/:accountCode/check-usage
```

The worker uses the account-local `CODEX_HOME` and returns a normalized result. It must not return raw CLI output.

Supported normalized outcomes:

- `AVAILABLE`: the lightweight probe succeeded
- `RATE_LIMITED` or `LIMITED`: usage is temporarily unavailable
- `EXHAUSTED`: usage is unavailable because the limit is exhausted
- `UNSUPPORTED`: exact quota is not exposed by the current integration
- `ERROR`: the probe or session check failed

LacLong must never fabricate quota values. A successful probe only proves that the account is currently usable. It does not imply a remaining percentage, request count, or unlimited quota.

Every recorded quota number must have a source and `recorded_at`. If Codex CLI does not expose exact quota, UI should show `Exact quota unavailable`.
