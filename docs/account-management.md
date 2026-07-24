# Account Management

LacLong now stores provider accounts in MySQL and treats Laravel as the control plane. Operators can list, create, edit, import, enable, disable, connect, reconnect, continue verification, check sessions, and test Codex accounts from `/accounts`.

Passwords are never shown after submission and are never stored in `provider_accounts`.
