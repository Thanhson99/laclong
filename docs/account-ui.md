# Account UI

The main account management screen is `/accounts`.

It provides:

- summary counts from provider account database state
- quick OpenAI Codex account creation by email
- duplicate prevention by `provider_id + normalized_email`
- filters persisted in the query string
- a table with non-secret account status, usage, timestamps, and actions
- a login job status panel that polls the latest job endpoint

The UI must not show credentials, auth tokens, cookies, `auth.json`, or absolute personal runtime paths.

Bulk actions in this validation phase are intentionally limited to enable, disable, check session, and check usage. Bulk manual login is not available because each manual login may need a visible browser and operator input.
