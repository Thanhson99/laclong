# Account Database Design

```mermaid
erDiagram
    PROVIDERS ||--o{ PROVIDER_ACCOUNTS : has
    PROVIDER_ACCOUNTS ||--o{ ACCOUNT_LOGIN_JOBS : creates
    PROVIDER_ACCOUNTS ||--o{ ACCOUNT_EVENTS : records
    PROVIDER_ACCOUNTS ||--o{ ACCOUNT_USAGE_SNAPSHOTS : tracks
    ACCOUNT_LOGIN_JOBS ||--o{ ACCOUNT_EVENTS : produces
```

`provider_accounts.credential_reference` points at an external vault reference such as `keychain://laclong/openai-codex/ACC-000001` or `encrypted-file://openai-codex/ACC-000001`.

No password, access token, refresh token, cookie, or auth JSON is stored in the database.
