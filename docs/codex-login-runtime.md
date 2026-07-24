# Codex Login Runtime

The account worker owns account path resolution. Laravel sends only the `accountCode`; the worker resolves:

- `{LACLONG_ACCOUNT_STORAGE_ROOT}/{accountCode}/browser`
- `{LACLONG_ACCOUNT_STORAGE_ROOT}/{accountCode}/codex`
- `{LACLONG_ACCOUNT_STORAGE_ROOT}/{accountCode}/runtime`

`CODEX_HOME` is set to the account-specific `codex` directory for `codex login` and `codex login status`.

Worker health reports `degraded` when Codex CLI is unavailable.
