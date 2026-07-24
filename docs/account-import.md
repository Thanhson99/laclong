# Account Import

CSV import is available at `/accounts/import`. The default template does not include passwords:

```csv
email,provider,display_name,plan,priority,enabled,notes
account1@example.test,openai-codex,Main Account,plus,10,true,Primary account
```

The flow validates and previews rows before confirmed import.
