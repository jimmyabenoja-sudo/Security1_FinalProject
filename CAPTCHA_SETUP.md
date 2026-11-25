# Distorted Letter CAPTCHA Setup

The public forms use a built-in **five-letter distorted CAPTCHA** instead of the
Google reCAPTCHA checkbox.

> This is a lightweight CAPTCHA for usability and basic bot deterrence. For
> production-grade bot protection, consider a dedicated CAPTCHA service later.

## How it works

- `includes/captcha.php` generates five random uppercase letters. The letter
  set omits `I` and `O` to reduce confusion.
- The code is stored in the session for 10 minutes together with an attempt
  counter.
- `captcha_widget()` displays:
  - the distorted image from `captcha_image.php`;
  - a text input named `captcha_code`;
  - a **New letters** button;
  - a **Verify CAPTCHA** button and a correct/wrong status message.
- `includes/captcha_font.php` renders each letter as a small bitmap made of SVG
  rectangles, then adds random offsets, rotation, scaling, noise lines, and
  dots. The result is served as `image/svg+xml`, so the image source contains
  only drawing elements and never the plain letter text.
- `captcha_image.php` serves the current session image. The code is not present
  in the URL or the image source.
- `captcha_refresh.php` returns JSON such as
  `{"ok":true,"image_url":"captcha_image.php?t=..."}` for **New letters**.
- `captcha_verify.php` returns JSON with `ok`, `message`, and `reset` for the
  **Verify CAPTCHA** button. Verification does not consume the code; the actual
  form processor consumes it.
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
- After a successful form submission, the code is cleared.
- The **Verify CAPTCHA** endpoint reports correct/wrong without consuming the
  code.
- Expired or missing codes are rejected.
- A fresh code is issued when the page loads or when **New letters** is
  clicked.
- The CAPTCHA uses SVG and a built-in bitmap font, so PHP GD is not required.

## Test it

1. Open `http://127.0.0.1:8000/login.php`.
2. Confirm the CAPTCHA image response has content type `image/svg+xml` and its
   source contains no `<text>` or `<script>` nodes.
3. Click **New letters** and confirm the image changes without a page reload.
4. Enter the wrong letters and click **Verify CAPTCHA**. It must report wrong;
   submitting the form must still be rejected by the server.
5. Enter the correct letters and click **Verify CAPTCHA**. It must report
   correct.
6. Submit the form with the correct letters and a wrong username or password.
   The server should return `Invalid username or password`, proving the CAPTCHA
   passed.
7. On `forgot_password.php`, the identify step requires a username and CAPTCHA.
   A wrong CAPTCHA is rejected; a correct one advances to the security-question
   step.
8. On `register.php`, a wrong CAPTCHA is rejected before registration data is
   processed.

## Google reCAPTCHA files

The following files are legacy and are no longer used by the public forms:

- `includes/recaptcha.php`
- `config/recaptcha.php`
- `config/recaptcha.local.php`
- `config/recaptcha.local.example.php`

They can be kept for reference or removed later. The letter CAPTCHA needs no
Google account, site key, or secret key.
