# Manual Verification

When the worker detects CAPTCHA, MFA, email OTP, device confirmation, suspicious login, or recovery flows, it must return `WAITING_FOR_USER` with a verification type. Laravel records this on the login job and account.

Operators continue from the existing browser profile by using `Continue verification`; the worker must not delete the profile or create a replacement.
