# RealEstate

A PHP + MariaDB property marketplace with buyer, seller, and administrator roles, secure email-OTP authentication, and a read-only security monitoring dashboard.

## Quick start

```powershell
# Start MySQL (XAMPP), then run the PHP development server
D:\Xampp\php\php.exe -S 127.0.0.1:8000 -t C:\Users\Acer\Desktop\realstate
```

Open `http://127.0.0.1:8000`.

## Administrator

- Sign in through the normal login page: `http://127.0.0.1:8000/login.php`
- Username: `Admin`
- Password: `@dm1n`
- Administrator email: `laarn8@gmail.com`
- Dashboard: `http://127.0.0.1:8000/admin_dashboard.php`

Administrators complete the same email OTP step as buyers and sellers. The old `admin_login.php` portal redirects to `login.php`.

## Seed and setup

```powershell
# Idempotent admin + demo data seed
D:\Xampp\php\php.exe seed.php

# Full setup / migration path
D:\Xampp\php\php.exe setup.php

# Destructive local reset
D:\Xampp\php\php.exe reset_db.php
```

## Documentation

- [System Proposal](SYSTEM_PROPOSAL.md)
- [OTP Setup](OTP_SETUP.md)
- [CAPTCHA Setup](CAPTCHA_SETUP.md)
- [Security Alerts](SECURITY_ALERTS.md)

## Security notes

- `activity_logs` is append-only; application code only inserts into it.
- Dashboard access requires `users.role = 'admin'`, validated against the database.
- The dashboard JSON endpoint returns an empty HTTP 403 when no admin session exists.
- Local secrets belong in `config/*.local.php` files, which are ignored by Git.
- Public forms use a built-in letter CAPTCHA; no Google reCAPTCHA keys are required.
- Change the default administrator password after the first sign-in.
