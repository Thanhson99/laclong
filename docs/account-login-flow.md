# Account Login Flow

Laravel creates `account_login_jobs`, retrieves credentials from the configured vault only inside the queue worker process, and calls the internal account worker. The worker validates paths, locks the account, runs the requested action, and returns a status payload.

Manual verification states are terminal operator pauses. CAPTCHA, MFA, OTP, email verification, and device confirmation are not bypassed.
