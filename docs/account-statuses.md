# Account Statuses

Login statuses: `PENDING`, `LOGIN_QUEUED`, `LOGIN_RUNNING`, `CONNECTED`, `REAUTH_REQUIRED`, `PASSWORD_INVALID`, `LOCKED`, `RATE_LIMITED`, `DISABLED`, `ERROR`.

Verification statuses: `UNKNOWN`, `NOT_REQUIRED`, `REQUIRED`, `CAPTCHA_REQUIRED`, `MFA_REQUIRED`, `EMAIL_VERIFICATION_REQUIRED`, `DEVICE_CONFIRMATION_REQUIRED`, `VERIFIED`.

Session statuses: `UNKNOWN`, `MISSING`, `HEALTHY`, `EXPIRED`, `REVOKED`, `UNAVAILABLE`.

Transitions are enforced by `AccountStateTransitionService` and invalid transitions throw `InvalidAccountStateTransitionException`.
