# Codex Stored Credential Login

Stored credential login retrieves credentials from the Laravel vault inside the queue job and sends them only over the internal worker API. Credentials are not serialized into queue payloads and are not passed as process arguments.

Autofill is intentionally conservative and must only run on HTTPS pages whose host is in `OPENAI_LOGIN_ALLOWED_HOSTS`. In this vertical slice, stored credentials are delivered to the worker in memory, but selector-driven autofill remains limited; if the flow changes or domain checks fail, use manual login.
