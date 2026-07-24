# Account Security

Security rules:

- Do not commit credentials, cookies, `auth.json`, browser profiles, or vault files.
- Do not store password, token, cookie, or auth JSON values in the database.
- Do not place credential DTOs in queue payloads.
- Do not send secrets in frontend responses.
- Do not use localStorage for credentials.
- Do not implement CAPTCHA, MFA, OTP, email verification, or device confirmation bypasses.

Multi-user authorization is planned. Current policies are permissive for a local single-user admin deployment.
