# Letter CAPTCHA Setup

The public forms use a built-in **five-letter CAPTCHA** instead of the Google
reCAPTCHA checkbox.

> This is a lightweight CAPTCHA for usability and basic bot deterrence. For
> production-grade bot protection, consider a dedicated CAPTCHA service later.

## How it works

- `includes/captcha.php` generates five random uppercase letters.
- The code is stored in the session for 10 minutes.
- `captcha_widget()` displays the letters and the input field named
  `captcha_code`.
- `captcha_refresh.php` returns a fresh set of letters as JSON for the
  **New letters** button.
- The server checks the submitted letters before any credential, registration,
  or password-recovery logic runs.

The check is enforced in:

- `register_process.php`
- `login_process.php`
- `forgot_password_process.php`

The widget appears on:

- `register.php`
- `login.php`
- `forgot_password.php`

## Rules

- Input is case-insensitive.
- Spaces are ignored, so `K M T A B` and `KMTAB` are the same answer.
- A code can be used for up to five attempts.
- After a successful check, the code is cleared.
- Expired or missing codes are rejected.

## Test it

1. Open `http://127.0.0.1:8000/login.php`.
2. Submit the form without entering the letters.
3. The server must reject the request with a CAPTCHA error.
4. Enter the wrong letters and submit again. The server must still reject it.
5. Enter the correct letters with a wrong username or password. The server
   should now return `Invalid username or password`, proving the CAPTCHA passed.

## Google reCAPTCHA files

The following files are legacy and are no longer used by the public forms:

- `includes/recaptcha.php`
- `config/recaptcha.php`
- `config/recaptcha.local.php`
- `config/recaptcha.local.example.php`

They can be kept for reference or removed later. The letter CAPTCHA needs no
Google account, site key, or secret key.
