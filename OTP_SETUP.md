# Email OTP Setup

## 1. Database

Run the OTP migration once on an existing database:

```powershell
Get-Content .\sql\otp_migration.sql -Raw | D:\Xampp\mysql\bin\mysql.exe -u root
```

This adds `users.email_verified_at` and the `otp_codes` table. Existing accounts
are marked verified. New accounts remain unverified until the registration OTP
is entered.

Fresh installs can use `setup.php` or `sql/database.sql`; both include the new
column and table.

## 2. SMTP

Settings are read from environment variables by `config/mail.php`, with an
optional local override in `config/mail.local.php`.

### Keep SMTP secrets out of Git

`config/mail.local.php` is listed in `.gitignore`. Put Gmail App Passwords and
other SMTP credentials only in that local file or in environment variables.
Never commit a password or App Password, even temporarily.

A safe template is available at `config/mail.local.example.php`; copy it to
`config/mail.local.php` and edit the local copy.

### Local Mailpit / MailHog

Default values:

```text
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=
MAIL_FROM_ADDRESS=no-reply@realestate.local
```

Start Mailpit, then open `http://127.0.0.1:8025` to read the OTP emails.

### Gmail

1. Turn on 2-Step Verification for the Google account.
2. Create an App Password.
3. Set:

```text
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=your.address@gmail.com
MAIL_PASSWORD=your-16-character-app-password
MAIL_FROM_ADDRESS=your.address@gmail.com
MAIL_FROM_NAME=RealEstate
```

A normal Gmail password will not work with SMTP.

## 3. OTP policy

Edit `config/otp.php`:

- `expiry_minutes`: 10 by default.
- `max_attempts`: 3.
- `resend_cooldown_seconds`: 60.
- `resend_limit`: 3 resends per 15-minute window.

The code is generated with `random_int()`, stored as a password hash, and is
single-use. A new code cancels the previous one.

## 4. Flows

- **Register**: after the form is saved, a `register` OTP is emailed. The account
  cannot log in until it is verified.
- **Login**: a correct username/password sends a `login` OTP. The session is
  created only after the code is verified.
- **Reset**: after the security questions and new password are validated, a
  `reset` OTP is emailed. The password is not changed until it is verified.
