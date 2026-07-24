# Codex Verification Flow

When verification is detected, the worker returns:

```json
{
  "status": "WAITING_FOR_USER",
  "verificationType": "MFA_REQUIRED",
  "message": "Manual verification is required."
}
```

Laravel maps this to a waiting job and account verification status. `Continue verification` reopens the existing browser profile and checks the same `CODEX_HOME`.
