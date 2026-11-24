# Google reCAPTCHA v2 Setup (Legacy)

> **Legacy note:** The public forms now use the built-in letter CAPTCHA. See
> [CAPTCHA_SETUP.md](CAPTCHA_SETUP.md). This Google reCAPTCHA document is kept
> for historical reference only.

## 1. Create keys

Create a reCAPTCHA v2 **"I'm not a robot" checkbox** key:

https://www.google.com/recaptcha/admin/create

Add your local host (for example `127.0.0.1` and `localhost`) to the allowed
domains.

## 2. Store the secret on the server

Copy the example file:

```powershell
Copy-Item config\recaptcha.local.example.php config\recaptcha.local.php
```

Then edit `config/recaptcha.local.php`:

```php
<?php
return [
    'site_key' => 'your-recaptcha-site-key',
    'secret_key' => 'your-recaptcha-secret-key',
];
```

`config/recaptcha.local.php` is ignored by Git. Never put the secret key in
JavaScript or commit it to the repository.

The defaults in `config/recaptcha.php` are Google's public test keys. They work
for local development, but they are **not** real bot protection: Google's test
secret accepts a dummy response. Replace them with your own keys before
deployment or final security testing.

## 3. Where it is enforced

The widget is displayed on:

- `register.php`
- `login.php`
- `forgot_password.php`

The token is verified on the server in:

- `register_process.php`
- `login_process.php`
- `forgot_password_process.php`

The server rejects a request with a missing or invalid token even if the
widget or its JavaScript is removed. The client-side warning is only a
convenience; it is not the security check.

## 4. Test the server-side rule

1. Open the login page.
2. Remove the reCAPTCHA widget with the browser developer tools.
3. Submit the form.
4. The server must refuse the request with a reCAPTCHA error.

The same rule applies to registration and password reset.

## 5. Login lockout and idle timeout

The two-step login uses the values in `config/login_security.php`.

Progressive lockout with `D1` seconds:

- 3 consecutive failures: `15 + D1` seconds
- 6 consecutive failures: `30 + (2 x D1)` seconds
- 9 consecutive failures: `60 + (4 x D1)` seconds

The file currently uses `D1 = 4` from the example, so the lockouts are
19, 38 and 76 seconds. Change `d1_seconds` if your assigned seed is different.

While a username is locked, the login page shows a live countdown and a
`Forgot Password? Reset Here` link. The Log-in button, the
`Please register here` link, the `Return to Homepage` link, the logo, and the
nav-bar `Home` and `Register` links are disabled until the countdown ends.

A successful login (after OTP verification) deletes the failure row, resetting
the counter. Failed credentials are counted on the server, and a locked
username is refused until the lockout expires even if the form is submitted
directly.

The same config controls the idle timeout:

- `idle_timeout_minutes`: 10
- `idle_warning_seconds`: 60

One minute before the idle timeout, a warning dialog appears. If the user does
not respond, the session is destroyed automatically. Protected pages also
check the idle timeout on the server before rendering.
