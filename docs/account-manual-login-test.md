# Account Manual Login Test

Manual login flow:

1. Open `/accounts`.
2. Add or select an account by email.
3. Click `Login manually`.
4. Confirm the modal.
5. Complete login in the browser opened by account-worker.
6. Watch the job status panel or account detail history.
7. Run `Check session`.
8. Run `Check usage`.

The email stored in LacLong is account metadata for operator identification. LacLong does not automatically prove that this email matches the browser session unless the provider or CLI exposes that fact safely.

Passwords must not be submitted from the table, stored in the database, logged, or placed in queue payloads for manual login.

Manual end-to-end result template:

- Account creation: PASS | FAIL
- Database persistence: PASS | FAIL
- Manual browser login: PASS | FAIL | NOT RUN
- Codex login status: PASS | FAIL | NOT RUN
- Session health: PASS | FAIL | NOT RUN
- Usage probe: AVAILABLE | RATE_LIMITED | FAIL | NOT RUN
- Exact quota: VALUE | UNSUPPORTED | NOT RUN
- Worker restart persistence: PASS | FAIL | NOT RUN
