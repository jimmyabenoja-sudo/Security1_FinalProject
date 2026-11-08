# Security alert emails

The portal emails the real account owner when:

| Event | Email subject | Notes |
|---|---|---|
| Lockout tier 1 (3 consecutive failures) | `Failed sign-in attempts on your account` | Sent once for the streak |
| Lockout tier 2 (6 consecutive failures) | `Failed sign-in attempts on your account` | Sent once for the streak |
| Lockout tier 3 (9+ consecutive failures) | `Failed sign-in attempts on your account` | Sent once for the streak; later tier-3 locks do not resend |
| Password changed from account settings | `Your password was changed` | Sent after the update succeeds |
| Password reset completed with the email OTP | `Your password was changed` | Sent after the update succeeds |
| Username does not exist | None | The login page still shows the normal generic response |

## Email contents

Each alert contains:

- The number of consecutive failed sign-in attempts.
- The date and time in Philippine time (`PHT`).
- The requesting IP address (`REMOTE_ADDR`).
- The browser/device user agent.
- A link to `forgot_password.php` with the instruction:
  **“If this was not you, reset your password now.”**

The email never contains the attempted password or the real password.

## Lockout tier tracking

`login_attempts.alerted_tier` stores the highest tier already alerted for the
current failure streak. A new tier sends one email; repeating tier 3 does not
send another. A successful login, password change, or password reset deletes
the `login_attempts` row so a future streak starts fresh.

## Activity log

Every successfully sent alert is written to `activity_logs` with action
`ALERT_EMAIL_SENT`. The details include the alert type, tier (for lockouts),
failed-attempt count, Philippine timestamp, IP address, user agent, and
recipient. Failed sends are logged as `ALERT_EMAIL_FAILED` but are never shown
to the person making the request.

## Applying the migration to an existing database

Fresh installations already include the schema. For an existing database, run:

```sql
SOURCE sql/security_alerts_migration.sql;
```

Or run `setup.php`, which adds the `alerted_tier` column and creates
`activity_logs` when they are missing.

## SMTP

Alerts use the same PHPMailer configuration as OTP emails in
`config/mail.php` / `config/mail.local.php`. If SMTP fails, the password
change or login flow still completes normally; the failure is only written to
the PHP error log and the activity log.
