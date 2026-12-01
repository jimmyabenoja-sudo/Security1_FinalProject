# RealEstate System Proposal

## 1. Project Overview

**RealEstate** is a web-based property marketplace for buying, selling, and renting residential and commercial properties. It connects buyers with sellers, supports direct messaging and transaction tracking, and gives administrators a read-only security monitoring dashboard over an append-only audit log.

The system is implemented as a PHP 8 web application backed by MariaDB/MySQL. It uses server-rendered HTML, responsive CSS, vanilla JavaScript, PHPMailer for transactional email, a built-in letter CAPTCHA on sign-in, and Chart.js for the admin dashboard's 24-hour failure chart.

**Live development URL:** `http://127.0.0.1:8000`

---

## 2. Objectives

1. Provide a secure, easy-to-use property listing platform for buyers and sellers.
2. Protect accounts with strong password policy, a letter CAPTCHA, email OTP verification, login lockouts, and idle-session timeouts.
3. Give administrators a unified sign-in experience through the same `login.php` + OTP flow as buyers and sellers.
4. Maintain an append-only activity log that supports auditing without allowing application-level edits or deletions.
5. Surface security findings through a read-only monitoring dashboard with summary metrics, failure charts, top offending IPs, automated flags, and recent events.
6. Provide reproducible setup, migration, and seed scripts for local development and deployment.

---

## 3. Scope

### In scope

- Buyer and seller registration with email verification.
- Property listing creation, editing, publishing, and status changes.
- Property search, favorites, messaging, and transaction records.
- Secure authentication with password verification, a letter CAPTCHA, email OTP, lockout handling, and session hardening.
- Administrator role stored in the `users` table and validated against the database on every dashboard request.
- Read-only administrator security dashboard with automatic JSON refresh every 60 seconds.
- Append-only activity logging for authentication, OTP, account, admin, and alert events.
- Security monitoring script that identifies repeated failures, OTP abuse, alert-mail failures, and repeated admin access-denied attempts.
- Seed scripts for the administrator account and demo property listings.

### Out of scope

- Payment processing or escrow.
- Title verification, notarization, or government land records integration.
- Native mobile applications.
- Multi-tenant organization management.
- Real-time chat via WebSockets; messaging is request/response based.
- Automated property valuation or recommendation algorithms.

---

## 4. Users and Roles

| Role | Account type | Primary capabilities |
|---|---|---|
| Buyer | `buyer` | Browse and search listings, favorite properties, contact sellers, view transactions, manage account settings. |
| Seller | `seller` | Create and manage listings, upload images, respond to buyer messages, manage transactions, manage account settings. |
| Administrator | `admin` | View the read-only security monitoring dashboard. Administrators sign in through the normal login + OTP flow. |

The public registration form only creates buyers and sellers. Administrator accounts are created directly in the database by setup, migration, or seed scripts.

---

## 5. Functional Requirements

### 5.1 Buyer

- Register with personal information, security questions, and a verified email address.
- Sign in with username, password, a letter CAPTCHA, and a six-digit email OTP.
- Browse available sale and rental properties.
- Filter and search by location, property type, price, and listing type.
- View property details, image galleries, and seller information.
- Save and remove favorites.
- Send and receive messages with sellers.
- View transaction history.
- Update account details and change password.

### 5.2 Seller

- Register and sign in through the same secure flow as buyers.
- Create, edit, publish, and archive property listings.
- Upload a primary image and gallery images.
- Mark properties as available, reserved, or sold.
- Receive and reply to buyer messages.
- Record and manage transaction status.
- Update account details and change password.

### 5.3 Administrator

- Sign in through `login.php` with username, password, a letter CAPTCHA, and email OTP.
- Open `admin_dashboard.php`; every successful open appends `ADMIN_VIEWED_DASHBOARD`.
- View today's summary cards:
  - Successful log-ins
  - Failed log-ins
  - Accounts locked now
  - IPs blocked now
  - OTP sent
  - OTP failed
  - OTP total
  - Alert emails sent
- View failed log-ins per hour for the last 24 hours.
- View the top five IP addresses by failures in the last 24 hours, including blocked status.
- View security flags produced by `security_monitor.php`.
- Filter the latest 50 activity events by date range, event type, username, and IP address.
- Rely on automatic 60-second JSON refresh while the session remains valid.

> The dashboard is read-only. There are no edit, delete, clear-log, or manual-block controls in the UI, and application code never executes `UPDATE` or `DELETE` against `activity_logs`.

---

## 6. Security Requirements

| Control | Implementation |
|---|---|
| Password storage | `password_hash()` / `password_verify()` using PHP's default bcrypt algorithm. |
| Password policy | Registration and password changes enforce length, uppercase, lowercase, number, and symbol requirements. Login itself only checks that a password was supplied, allowing legacy and seeded accounts to authenticate. |
| Bot protection | A built-in five-letter CAPTCHA is verified server-side before credential checks. |
| OTP verification | Six-digit codes generated with `random_int()`, stored as hashes, single-use, time-limited, attempt-limited, and resend-cooldown protected. |
| Session security | HttpOnly, SameSite=Lax cookies; HTTPS-aware Secure flag; session ID regeneration after login; idle timeout; cache prevention. |
| Login lockout | Per-account consecutive failure tracking with a fixed 15-second lockout and alert emails. |
| IP blocking | Security monitor can block addresses that exceed the failure threshold. |
| Audit trail | Append-only `activity_logs`; application helpers only perform `INSERT`. |
| Admin authorization | Dashboard validates `users.role = 'admin'` from the database on every request. |
| Admin access denial | Non-admin attempts return HTTP 403 and append `ADMIN_ACCESS_DENIED` with available session identity. |
| Admin session polling | JSON auto-refresh validates the admin session but does not extend the idle timer. |
| Secrets management | SMTP credentials and local admin mailbox overrides live in ignored `*.local.php` configuration files. The letter CAPTCHA needs no secret key. |

---

## 7. System Architecture

```text
Browser
  |
  | HTTPS / HTTP
  v
PHP application (Apache or PHP built-in server)
  |-- Public pages: index, property, login, register, OTP verification
  |-- Buyer pages: buyer_home, favorites, messages, transactions
  |-- Seller pages: home, listings, messages, transactions
  |-- Admin pages: admin_dashboard, admin_dashboard_data (JSON)
  |-- Processes: login_process, otp_verify_process, register_process,
  |              forgot_password_process, message and listing handlers
  |-- Services: activity_log, otp, mailer, login_lockout, captcha,
  |             security_alerts, ip_block, admin_auth, admin_monitoring
  |
  v
MariaDB / MySQL
  |-- users, properties, property_images, favorites, messages,
  |   transactions, activity_logs, otp_codes, login_attempts,
  |   blocked_ips, security_flags, listing_activity
  |
  v
External services
  |-- SMTP (Gmail or local Mailpit) for OTP and security alerts
```

### Technology stack

| Layer | Technology |
|---|---|
| Server | PHP 8.0+ |
| Database | MariaDB 10.4 / MySQL |
| Front end | HTML5, CSS3, vanilla JavaScript |
| Charting | Local `js/chart.umd.min.js` |
| Email | PHPMailer 6, SMTP |
| Bot protection | Built-in five-letter CAPTCHA |
| Development server | PHP built-in server (`php -S 127.0.0.1:8000`) |

---

## 8. Database Design

### 8.1 Core tables

| Table | Purpose | Key columns |
|---|---|---|
| `users` | Buyer, seller, and administrator accounts | `id_number` (PK), `username` (unique), `account_type`, `role`, `password`, `email`, `email_verified_at` |
| `properties` | Property listings | `id` (PK), `seller_id`, `title`, `property_type`, `listing_type`, `price`, `status` |
| `property_images` | Listing gallery images | `id` (PK), `property_id` (FK), `image`, `sort_order` |
| `favorites` | Buyer-saved listings | `id` (PK), `user_id`, `property_id` |
| `messages` | Buyer-seller messages | `id` (PK), `sender_id`, `recipient_id`, `message`, `is_read` |
| `transactions` | Property transaction records | `id` (PK), `property_id`, `buyer_id`, `seller_id`, `status` |
| `activity_logs` | Append-only audit trail | `id` (PK), `user_id`, `username`, `action`, `details`, `ip_address`, `created_at` |
| `otp_codes` | Hashed one-time passwords | `id` (PK), `user_id`, `purpose`, `code_hash`, `expires_at`, `attempts`, `used_at`, `cancelled_at` |
| `login_attempts` | Lockout and alert state | `username` (PK), `consecutive_failures`, `locked_until`, `alerted_tier` |
| `blocked_ips` | Blocked source addresses | `id` (PK), `ip_address` (unique), `blocked_until`, `reason` |
| `security_flags` | Findings from the monitoring script | `id` (PK), `flag_type`, `severity`, `details`, `created_at` |
| `listing_activity` | Listing status audit | `id` (PK), `property_id`, `actor_id`, `action`, `created_at` |

### 8.2 Key relationships

- `users.id_number` → `properties.seller_id` logically identifies the seller.
- `properties.id` → `property_images.property_id`, `favorites.property_id`, `transactions.property_id`.
- `users.id_number` → `favorites.user_id`, `messages.sender_id`, `messages.recipient_id`, `transactions.buyer_id`, `transactions.seller_id`.
- `users.id_number` → `activity_logs.user_id`, `otp_codes.user_id`.
- `activity_logs` has no application-level update or delete path.

### 8.3 Administrator role

Administrators are ordinary `users` rows:

```text
id_number    : ADMIN-0001
username     : Admin
account_type : admin
role         : admin
email        : laarn8@gmail.com
password     : @dm1n (bcrypt hash stored in the database)
```

The separate legacy `admins` table is retained on existing databases for historical compatibility but is no longer referenced by application code.

---

## 9. Authentication and OTP Flow

```text
1. User opens login.php
2. User submits username + password + letter CAPTCHA
3. login_process.php:
   - verifies the letter CAPTCHA
   - checks lockout state
   - verifies the password hash
   - issues a six-digit OTP
   - emails the OTP to the account's email address
   - redirects to verify_otp.php
4. User enters the OTP
5. otp_verify_process.php:
   - validates the flow token and OTP hash
   - marks the OTP as used
   - regenerates the session ID
   - stores user_id, username, name, account_type, role, last_activity
   - appends LOGIN_SUCCESS or ADMIN_LOGIN_SUCCESS
   - redirects buyers to buyer_home.php, sellers to home.php,
     and administrators to admin_dashboard.php
6. Idle sessions expire after the configured timeout.
```

Administrators are not redirected to a separate portal. `admin_login.php` now redirects to `login.php` for old bookmarks.

---

## 10. Administrator Security Monitoring Dashboard

### 10.1 Access control

- The dashboard loads `includes/admin_auth.php`.
- `admin_session_status()` validates the normal user session against `users.role = 'admin'`.
- A missing, expired, or non-admin session returns HTTP 403 and renders the "Access denied" view.
- Every denied attempt appends `ADMIN_ACCESS_DENIED`.
- Every authorized open appends `ADMIN_VIEWED_DASHBOARD`.

### 10.2 Dashboard sections

1. **Today's summary cards** — successful log-ins, failed log-ins, accounts locked now, IPs blocked now, OTP sent, OTP failed, OTP total, alert emails sent.
2. **Failed log-ins per hour** — 24-hour bar chart rendered with local Chart.js.
3. **Top five IPs** — failure count in the last 24 hours and current block status.
4. **Security flags** — findings from `security_monitor.php`.
5. **Recent 50 events** — filterable by date range, event type, username, and IP address.

### 10.3 Auto-refresh

- `admin_dashboard_data.php` returns JSON for the dashboard.
- The browser polls every 60 seconds.
- The endpoint returns an empty HTTP 403 when no valid admin session exists.
- Polling does not extend the administrator's idle timeout.

### 10.4 Read-only guarantee

- No dashboard control edits or deletes audit data.
- `includes/activity_log.php` only inserts.
- `includes/admin_monitoring.php` only selects from `activity_logs`.
- The security monitor only appends flags and blocked-IP records; it never modifies the audit log.

---

## 11. Seed Data

The system provides deterministic seed data for local development and demonstrations.

### 11.1 Administrator seed

| Field | Value |
|---|---|
| Table | `users` |
| `id_number` | `ADMIN-0001` |
| `username` | `Admin` |
| `account_type` | `admin` |
| `role` | `admin` |
| `email` | `laarn8@gmail.com` |
| `password` | `@dm1n` |
| `email_verified_at` | Set to the seed timestamp |

### 11.2 Seller listing seed

`seed_properties.php` inserts the listings posted by the demo sellers when the `properties` table is empty, covering:

| Seller | Listing | Type | Listing type | Location | Price |
|---|---|---|---|---|---|
| Jimmy Abenoja | Lot for lease | Lot | Rent | Cabadbaran City | 15,000 / month |
| Jimmy Abenoja | House and Lot for Sale | House | Sale | Cabadbaran City | 2,500,000 |
| Jimmy Abenoja | Apartment for rent | Apartment | Rent | Butuan City | 25,000 / month |
| Jimmy Abenoja | House for Rent | Villa | Rent | Butuan City | 10,000 / month |
| Jimmy Abenoja | Commercial Space for Rent | Commercial | Rent | Butuan City | 450,000 / month |
| Jimbo Dela Cruz | House for Sale | House | Sale | Butuan City | 2,000,000 |
| Jimbo Dela Cruz | 3-storey corner commercial building in Cabadbaran | Commercial | Sale | Cabadbaran City | 4,000,000 |

Each seeded listing keeps the seller's real title, description, address, and primary photo, and receives a gallery row in `property_images`.

### 11.3 Seed commands

```powershell
# Ensure the administrator account and demo data
D:\Xampp\php\php.exe seed.php

# SQL-only administrator seed
D:\Xampp\mysql\bin\mysql.exe -u root -e "source sql/seed.sql"

# Full database setup on an existing installation
D:\Xampp\php\php.exe setup.php

# Destructive reset for a clean local database
D:\Xampp\php\php.exe reset_db.php
```

The administrator seed is idempotent. `seed.php` updates the admin email and role if the account already exists, and `seed_properties.php` does not duplicate listings when properties already exist.

---

## 12. Testing

### 12.1 Functional testing

- Registration creates only buyer or seller accounts.
- Login succeeds only after password and OTP verification.
- Administrator login redirects to `admin_dashboard.php`.
- Buyer and seller login redirect to their respective homes.
- Dashboard cards, chart, top IPs, flags, and event list render.
- Filters return matching events.
- JSON auto-refresh updates the dashboard.
- Logout destroys the session and prevents further JSON access.

### 12.2 Security testing

- Anonymous dashboard request returns HTTP 403 and logs `ADMIN_ACCESS_DENIED`.
- Buyer/seller dashboard request returns HTTP 403 with the session identity in the log.
- Anonymous JSON request returns an empty HTTP 403.
- Polling does not extend the admin idle timer.
- Expired sessions are rejected.
- No application code executes `UPDATE` or `DELETE` on `activity_logs`.
- Login lockout and OTP cooldown behave as configured.
- CAPTCHA failure is refused before credentials are checked.

### 12.3 Email testing

- A test message is sent to `laarn8@gmail.com` through the configured SMTP provider.
- OTP delivery is verified during the admin login flow.
- Alert emails are logged as `ALERT_EMAIL_SENT` or `ALERT_EMAIL_FAILED`.

---

## 13. Deployment and Configuration

### 13.1 Requirements

- PHP 8.0 or newer with PDO MySQL and OpenSSL enabled.
- MariaDB 10.4 or MySQL 8.
- SMTP account or local Mailpit/MailHog for OTP and alert email.
- No third-party CAPTCHA keys are required.

### 13.2 Configuration files

| File | Purpose | Ignored by Git |
|---|---|---|
| `config/db.php` | Database credentials and session bootstrap | No |
| `config/mail.php` | SMTP defaults | No |
| `config/mail.local.php` | Real SMTP credentials | Yes |
| `config/recaptcha.php` | Legacy Google reCAPTCHA defaults (unused) | No |
| `config/recaptcha.local.php` | Legacy Google reCAPTCHA keys (unused) | Yes |
| `config/admin.php` | Seeded administrator defaults | No |
| `config/admin.local.php` | Local administrator OTP mailbox | Yes |

### 13.3 Local run

```powershell
# Start MySQL from XAMPP, then:
D:\Xampp\php\php.exe -S 127.0.0.1:8000 -t C:\Users\Acer\Desktop\realstate
```

Open `http://127.0.0.1:8000`.

---

## 14. Future Enhancements

- Two-factor authentication for sellers and buyers.
- Role and permission management UI for multiple administrators.
- Exportable audit reports in CSV or PDF.
- Email notifications for new messages and listing status changes.
- Scheduled security monitor execution via Task Scheduler or cron.
- Map-based property search and geolocation.
- Payment and escrow integration.
- REST or GraphQL API for mobile clients.
- Automated backup and restore workflow.

---

## 15. Conclusion

The RealEstate system combines a functional property marketplace with a security-first authentication and auditing design. Buyers, sellers, and administrators use one consistent login and OTP flow, while administrators receive a read-only monitoring view backed by an append-only audit log. The included setup, migration, and seed scripts make the system reproducible for development, demonstration, and future deployment.
