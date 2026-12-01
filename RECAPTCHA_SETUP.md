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

Every third consecutive failure applies the same fixed 15-second lockout:

- 3 consecutive failures: 15 seconds
- 6 consecutive failures: 15 seconds
- 9 or more consecutive failures: 15 seconds

Each username has its own row in `login_attempts`, so its failure counter and
lockout are independent. Switching to another account neither extends nor
consumes the first account's remaining attempts; returning to the first account
continues its own counter.

While a username is locked, the login page shows a live countdown and a
`Forgot Password? Reset Here` link. The form stays available so a different
account can be entered, while the Back button and the `Please register here`,
`Return to Homepage`, logo, nav-bar `Home`, and nav-bar `Register` links are
guarded until the countdown ends.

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
