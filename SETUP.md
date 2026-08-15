# Nexas Académie — Setup & Feature Guide

Nexas Académie is a PHP + MySQL/MariaDB LMS. It has **no Composer
dependencies and no framework** — every integration (SMTP, Google OAuth,
Stripe, PayPal) is a small zero-dependency client built on PHP's own
`stream_socket_client()`/`file_get_contents()` + `stream_context_create()`.
This document covers installation and documents every feature currently
implemented against the real database — nothing described below is a
mock or a placeholder.

---

## 1. Requirements

- **PHP 8.1+** with these extensions (all enabled by default on most
  hosting, XAMPP/WAMP/MAMP, and Docker's official `php` images):
  - `pdo_mysql` — the only database driver used (see `config.php::db()`);
    all queries go through `PDO` prepared statements.
  - `mbstring` — used for length checks on user-supplied text
    (`mb_strlen()`) so multi-byte content isn't truncated incorrectly.
  - `fileinfo` — real content-type sniffing on every upload
    (`includes/uploads.php`), never trusting the client-supplied
    extension or `Content-Type`.
  - `openssl` — TLS for SMTP `STARTTLS`/implicit-TLS
    (`includes/mailer.php`) and HTTPS requests to Google/Stripe/PayPal
    (`includes/http_client.php`), all done over PHP's own encrypted
    stream wrappers — no `curl` extension required.
  - `session` (standard, always available) — cookie-based auth.
- **MySQL 8.0+ or MariaDB 10.4+.** All migrations use InnoDB-only
  syntax; the app assumes real foreign-key enforcement (every table is
  InnoDB — verified via `information_schema.TABLES`).
- **Apache with `mod_rewrite`** (recommended) or **nginx** — both are
  supported; see [Web server hardening](#web-server-hardening) for the
  nginx-equivalent of the shipped `.htaccess` rules.
- **HTTPS in production.** The session cookie's `Secure` flag turns on
  automatically once the request is detected as HTTPS (`config.php`,
  also honors `X-Forwarded-Proto` behind a reverse proxy) — plain HTTP
  still works for local development, so nothing breaks on `localhost`.
- Outgoing network access to `smtp.<yourprovider>.com`, and — only if
  you enable them — `oauth2.googleapis.com`/`www.googleapis.com`,
  `api.stripe.com`, and `api-m.paypal.com` (or `api-m.sandbox.paypal.com`).

---

## 2. Install the database

```bash
mysql -u root -p < db/schema.sql
```

This single command creates the `nexas_academie` database, every table
(38+, see [Database schema](#database-schema) below), the `nexas_user`
MySQL account `config.php` expects by default, and seeds a demo Admin +
two demo students. A fresh install never needs the files in
`db/migrations/` — `schema.sql` already includes everything they add.

### Upgrading an existing install

Run every migration **in order** — all are additive and idempotent
(safe to re-run, never touch existing student/course/enrollment data):

```bash
mysql -u root -p nexas_academie < db/migrations/2026_08_11_lms_upgrade.sql
mysql -u root -p nexas_academie < db/migrations/2026_08_12_security_notifications.sql
mysql -u root -p nexas_academie < db/migrations/2026_08_12_contact_messages.sql
mysql -u root -p nexas_academie < db/migrations/2026_08_13_rate_limiting.sql
mysql -u root -p nexas_academie < db/migrations/2026_08_13_admin_security.sql
mysql -u root -p nexas_academie < db/migrations/2026_08_13_phase2_features.sql
mysql -u root -p nexas_academie < db/migrations/2026_08_13_phase3_i18n_payments.sql
```

`2026_08_13_phase2_features.sql` adds Google OAuth linkage, bank-transfer
payments, the quiz engine, and the community forum. `2026_08_13_phase3_i18n_payments.sql`
adds the online-payment provider columns/tables and every `*_translations`
table for multilingual content.

---

## 3. Configure environment variables

```bash
cp .env.example .env
```

`config.php` reads real environment variables first (`getenv()`) and
only falls back to `.env` — a `.env` file is a **local-dev convenience
only**; in production, set these on the host/process manager instead
and never ship a `.env` file. `.env` is git-ignored.

Every variable the app reads, with no real values:

| Variable | Required | Purpose |
|---|---|---|
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Yes | MySQL/MariaDB connection. Defaults match `db/schema.sql`'s seeded account. |
| `MAIL_FROM`, `MAIL_FROM_NAME` | Yes | From-address on every outgoing email. |
| `APP_BASE_URL` | Recommended | Used to build absolute links (email verification, password reset, OAuth redirect). Falls back to the current request's scheme+host if blank. |
| `APP_ENV` | Yes | `production` (default) hides PHP errors from visitors and only logs them; `development` shows them inline. **Never leave as `development` on a real deployment.** |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASS` | Optional | See [Email delivery](#email-delivery). Leave `SMTP_HOST` blank to fall back to PHP's `mail()`. |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Optional | See [Google OAuth login](#google-oauth-login). Leave blank to keep the feature disabled. |
| `PAYMENT_PROVIDER` | Optional | `stripe` or `paypal` — see [Online payments](#online-payments). Blank = bank transfer only. |
| `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET` | Optional | Required together if `PAYMENT_PROVIDER=stripe`. |
| `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `PAYPAL_WEBHOOK_ID`, `PAYPAL_MODE` | Optional | Required together (except `PAYPAL_MODE`, defaults to `sandbox`) if `PAYMENT_PROVIDER=paypal`. |

A provider integration (Google OAuth, Stripe, PayPal) only actually
activates once **every** credential it needs is present — an
incomplete or missing config silently disables the button/flow instead
of half-working, and none of these credentials are ever logged or sent
to the browser.

---

## 4. Run it

```bash
php -S localhost:8000
```

Then visit `http://localhost:8000/index.php`. For a real deployment,
point your web server's document root at this folder instead.

### File upload / PHP config limits

`includes/uploads.php` caps uploads per kind: **1 GB** for lesson
videos, **100 MB** for resources, **10 MB** for payment proofs, **8 MB**
for thumbnails, **5 MB** for subtitles. `.user.ini` in the project root
raises PHP's own `upload_max_filesize`/`post_max_size` to `1100M`,
`max_execution_time`/`max_input_time` to `300`s, and `memory_limit` to
`256M` — sized to comfortably fit the app's own largest allowed upload,
not blindly maxed out. `.user.ini` only applies under PHP-FPM/CGI; on
Apache with `mod_php` set the same values in `php.ini` or a
`<Directory>` block instead.

### Session / cookie config

`config.php` sets the session cookie with `HttpOnly=true`,
`SameSite=Lax` always, and `Secure` automatically once the request is
detected as HTTPS (including behind a reverse proxy via
`X-Forwarded-Proto`) — so the same code works unmodified on `localhost`
HTTP during development and on a real HTTPS domain in production.

### Web server hardening

On **Apache**, the root `.htaccess` (plus `includes/.htaccess`,
`db/.htaccess`, `logs/.htaccess`, `uploads/.htaccess`) already:
- Denies direct access to `.env*`, `config.php`, `.git`, `.user.ini`,
  and any dotfile.
- 404s any request under `/db/`, `/includes/`, or `/logs/`.
- Blocks script execution and denies direct access to everything under
  `/uploads/` — every upload/download goes through `files/serve.php`
  instead, which enforces authentication and ownership server-side.
- Disables directory listing and sets baseline security headers
  (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  `Permissions-Policy`).
- Has a commented-out HTTP→HTTPS redirect block — uncomment it once
  DNS + a real TLS certificate are live for your domain.

**nginx ignores `.htaccess` entirely.** Add the equivalent to your
server block:

```nginx
location ~ ^/(\.env.*|\.user\.ini|\.gitignore|\.git|config\.php)$ { deny all; }
location ~ ^/(includes|db|logs)/ { deny all; }
location /uploads/ {
    location ~ \.php$ { deny all; }
}
autoindex off;
add_header X-Content-Type-Options "nosniff" always;
add_header X-Frame-Options "SAMEORIGIN" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
add_header Permissions-Policy "geolocation=(), microphone=(), camera=()" always;
```

---

## 5. Email delivery

`includes/mailer.php` sends verification and password-reset emails.
With `SMTP_HOST` set, it speaks SMTP directly over an encrypted socket
(`STARTTLS` on 587 or implicit TLS on 465, `AUTH LOGIN` if
`SMTP_USER`/`SMTP_PASS` are set) — no PHPMailer/Composer dependency:

```env
SMTP_HOST=smtp.yourprovider.com
SMTP_PORT=587
SMTP_SECURE=tls
SMTP_USER=you@yourdomain.com
SMTP_PASS=your-smtp-password
```

Leave `SMTP_HOST` blank to fall back to PHP's `mail()` (needs a local
MTA). Either way, a failed send **never blocks the request** — the
underlying action (registration, password reset) always succeeds from
the user's point of view, and the failure is logged server-side instead.
In `APP_ENV=production`, that log entry deliberately **omits the email
body** (which would otherwise contain the live verification/reset
token) — only the recipient and subject are logged. In
`APP_ENV=development`, the full body is logged too, since local setups
routinely have no MTA and the link needs to be reachable somewhere.
SMTP credentials are only ever read server-side via `getenv()` and are
never sent to the client or written to any log.

---

## 6. Google OAuth login

`includes/oauth.php` implements the OAuth 2.0 authorization-code flow
directly. To enable it:

1. In [Google Cloud Console](https://console.cloud.google.com/apis/credentials),
   create an OAuth 2.0 Client ID (type: Web application).
2. Add an **Authorized redirect URI**:
   `https://yourdomain.com/google-callback.php` (or
   `http://localhost:8000/google-callback.php` for local dev) — must
   exactly match `GOOGLE_REDIRECT_URI` below, or the default of
   `APP_BASE_URL` + `/google-callback.php`.
3. Set:

```env
GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your-client-secret
```

Leave both blank to keep the button disabled — `google-login.php` and
`google-callback.php` check `google_oauth_configured()` first and show
a clear "not configured" message instead of a broken flow. The client
secret is only ever used server-side in the authorization-code
exchange; identity is never trusted from the client — the callback
only acts on the profile Google's own `userinfo` endpoint returns for
the access token issued during that server-to-server exchange, and
only after checking `email_verified`. The `state` parameter (random,
session-bound, single-use, 10-minute lifetime) guards the handshake
against CSRF the same way `includes/csrf.php` guards regular forms. An
account signing in with Google for the first time is linked by email
to any existing account, or created fresh with `email_verified = 1`
(Google already verified it).

---

## 7. Online payments

Bank transfer is **always available** and needs no configuration:
Student uploads a proof file → payment sits `pending` → Admin reviews
it in the Payments tab → Approve enrolls the student (or Reject with
feedback). This flow is untouched by the online-provider config below.

To additionally offer online card/PayPal payment, set:

```env
PAYMENT_PROVIDER=stripe   # or: paypal
```

...and fill in every credential that provider needs (see the table in
[§3](#3-configure-environment-variables)). Only a provider with a
complete credential set actually shows a "Pay online" button on
`payment.php` — an incomplete config silently leaves bank transfer as
the only option, it never half-activates.

**Critical design point:** a successful client-side redirect back from
Stripe Checkout or a PayPal approval **never by itself marks a payment
as paid**. `payment.php`'s return handler re-reads the payment's actual
status from MySQL and shows whatever it finds — completion is only
ever recorded server-side, from the provider's own webhook:

- **Stripe** — `api/stripe-webhook.php` verifies the `Stripe-Signature`
  header with an HMAC-SHA256 computed from `STRIPE_WEBHOOK_SECRET`
  (implemented locally, no Stripe SDK) before trusting anything in the
  payload, and rejects events older than 5 minutes.
- **PayPal** — `api/paypal-webhook.php` verifies each event via a
  server-to-server call to PayPal's own webhook-verification endpoint
  (PayPal doesn't support local HMAC verification the way Stripe does).

Both webhooks are idempotent: a `payment_events` table
(`UNIQUE(provider, event_id)`) makes replayed/duplicate webhook
deliveries a no-op instead of double-processing an enrollment. The
course price is always re-read from MySQL when creating a checkout
session/order — never trusted from the client. Enrollment activation
runs inside a database transaction with `SELECT ... FOR UPDATE` row
locking to prevent a race between a duplicate webhook delivery and a
manual admin action.

Payment proof files (bank transfer) are stored under
`uploads/courses/{course_id}/payment_proof/` with a random filename and
are **never directly downloadable** — `files/serve.php?type=payment_proof&id=`
is the only path to them, and it only serves the file to the Admin or
the student who submitted that specific payment.

---

## 8. Multilingual course content (EN / FR / AR)

The app has **two independent translation layers** — don't confuse them:

1. **Static UI strings** (`js/i18n.js`/`js/translations.js`,
   `data-i18n` attributes) — button labels, nav items, etc. Client-side,
   `localStorage`-backed, unchanged by this feature.
2. **Database-sourced content** (course/module/lesson/quiz/announcement
   text) — server-side, resolved per-request from `includes/i18n_content.php`.

For the second layer, every translatable entity has its **own base
columns** (the always-present default-language content, whatever
language the Admin originally typed it in — typically French) plus an
**optional overlay table** for each language actually translated —
`course_translations`, `module_translations`, `lesson_translations`,
`quiz_translations`, `quiz_question_translations`,
`quiz_option_translations`, `announcement_translations`, each
`UNIQUE(entity_id, language_code)`. The schema is **not** duplicated
three times — a course with zero translations still renders correctly
in every language, from its base columns.

**Fallback chain** for every field: requested language → English (if
the requested language isn't French) → the base column. French, being
the base language itself, falls straight to the base column rather
than through an English translation row.

The visitor's chosen content language comes from a `nexas_lang` cookie
(set by `js/i18n.js` whenever the FR/EN/AR switcher is used — the same
UI action drives both translation layers). Arabic renders the page with
`<html lang="ar" dir="rtl">` automatically; French/English stay `ltr`.

**Admin UI:** the course builder has a "Traductions" button on courses,
lessons, and quizzes (`js/translations-editor.js`, backed by the single
generic `api/translations.php` endpoint — not duplicated per entity
type) showing EN/FR/AR status (✓/✗) and a per-language edit form.
Leaving a language's fields blank removes that language's overlay row
instead of storing empty values, so the fallback chain takes over again.

---

## 9. What's implemented

### Authentication
- Registration with email verification (signed, single-use, 24h-expiring
  token), login, logout, forced password change (`must_change_password`
  flag — set on every Admin-created account and self-healing on any
  account still using a previously-published demo password).
- Password reset via single-use, 1h-expiring, hashed-at-rest tokens;
  the request step always shows the same generic message regardless of
  whether the email exists, to avoid account-existence leaks.
- Google OAuth login (see §6), linked by email to an existing account
  or creating a new one.
- Rate limiting: login (5 failures/15min lockout, per email+IP),
  registration (6/hour), password-reset requests (4/30min) — all
  server-side (`action_attempts`/`login_attempts` tables), unbypassable
  via client JS.
- Sessions are regenerated on login/logout, cookies are
  `HttpOnly`+`SameSite=Lax`+conditionally `Secure`.

### Learning
- Course → Module → Lesson structure, built in the admin course
  builder; lessons carry a video (with multi-language subtitles) and/or
  downloadable resources.
- **Drag-and-drop reordering** of modules and lessons in the course
  builder (native HTML5 DnD, no external library) — always re-validated
  server-side (`api/modules.php`/`api/lessons.php`, `action=reorder_batch`)
  against the actual DB rows for that course/module before touching any
  position, so a tampered client ordering can never move an item into
  someone else's course. The original up/down buttons remain as a
  working fallback.
- Progress tracking: marking a lesson complete recomputes the course's
  `enrollments.progress_percent` from real `lesson_progress` rows.
- Task submissions + mentor review (`task.php` → `mentor-review.php`).
- **Quizzes**: multiple-choice, per-quiz passing score and max
  attempts, scored entirely server-side from `quiz_options.is_correct`
  (the client never receives the answer key before submitting, and
  never sends a score). A passed quiz tied to a lesson auto-completes
  that lesson.
- Certificates, generated once a course reaches 100% progress.

### Payments
- Bank transfer (always on): proof upload → pending → Admin review →
  approve/reject → enrollment.
- Online payments via Stripe or PayPal (optional, see §7).

### Multilingual content
- See §8.

### Notifications
- A shared bell (`includes/notif-bell.php` + `js/notifications.js`) is
  included on **every** student page (dashboard, courses, lesson, task,
  progress, resources, certificate, messages, community, announcements,
  settings, quiz, payment) — one partial, never duplicated markup.
  Shows unread count, dropdown, mark-one/mark-all read, polls every 30s.
  `api/notifications.php` scopes every query to the logged-in user's own
  `user_id` — no cross-user leakage.

### Community
- One forum per course plus a general/platform-wide space
  (`community.php`): posts, threaded replies, pin/lock/delete
  moderation (Admin only). Post creation is rate-limited to 5/10min,
  replies to 15/10min, both server-side and scoped to the poster's own
  `user_id`. All content is HTML-escaped on render.

### Administration
- Student management (`admin-students.php`): search/filter, activate/
  deactivate, edit, view a full profile (enrollments, progress,
  unread-message count).
- Course builder (`admin-course-builder.php`): categories, courses,
  modules, lessons, video/subtitle/resource uploads, quiz builder,
  per-entity translations.
- Payment review (`admin.php` Payments tab): filter by status
  (pending/approved/rejected/**failed**), approve/reject bank transfers
  — online-provider payments can't be manually approved, only confirmed
  by their webhook.
- Announcements (global or per-course), messaging inbox (one
  conversation per student), public contact-form inbox, account
  verification queue, platform settings.

---

## 10. Architecture: Admin = the only Mentor

There is a single staff role — `admin` — which is both the platform
administrator **and** the only mentor/instructor. There is no separate
`mentor` role. Every course's instructor is the Admin account; students
consume content and message the Admin/Mentor.

---

## 11. Demo accounts (seeded by `schema.sql`)

`db/schema.sql` seeds a demo Admin and two demo students with generated
passwords — it never ships a fixed, published password. Set the
Admin's real password immediately after installing:

```bash
php -r "echo password_hash('YourNewStrongPassword!', PASSWORD_DEFAULT), PHP_EOL;"
```

```sql
UPDATE users SET password_hash = '<hash from above>', must_change_password = 0
WHERE email = 'admin@nexasacademie.com';
```

Admin logs in and lands on `admin.php`. Students land on `dashboard.php`.

---

## 12. Database schema

The schema covers, with foreign keys, indexes, and cascade rules
reviewed for integrity (every table is InnoDB; content-tree deletes —
course → module → lesson → progress/videos/quizzes — cascade, while
references to a `users` row from someone else's content, like
`created_by`/`reviewed_by`/`instructor_id`, `SET NULL` instead of
deleting that content):

`users`, `courses`, `categories`, `modules`, `lessons`, `lesson_videos`,
`video_subtitles`, `resources`, `enrollments`, `lesson_progress`,
`tasks`, `submissions`, `certificates`, `messages`, `notifications`,
`announcements`, `contact_messages`, `email_verifications`,
`password_resets`, `verifications`, `action_attempts`, `login_attempts`,
`payment_settings`, `payments`, `payment_events`, `quizzes`,
`quiz_questions`, `quiz_options`, `quiz_attempts`,
`quiz_attempt_answers`, `community_posts`, `community_replies`, and the
seven `*_translations` overlay tables from §8.

`db/schema.sql` is kept in sync with every migration, so a fresh
install via `schema.sql` alone always matches an existing install that
has run every migration in order.

---

## 13. Pre-launch checklist

- [ ] Set the Admin's real password (§11) before exposing the install
      to the internet.
- [ ] Point DNS at your host and enable HTTPS — required for the
      session cookie's `Secure` flag and for the `.htaccess` HTTPS
      redirect block to be safely uncommented.
- [ ] Set `DB_*`, `MAIL_FROM*`, `APP_BASE_URL`, `APP_ENV=production` as
      real environment variables (never a committed `.env`).
- [ ] Configure `SMTP_*` (or a local MTA) so verification/reset emails
      actually deliver — test both flows once live.
- [ ] If offering online payments, set `PAYMENT_PROVIDER` and the
      matching provider credentials, then register the webhook URL
      (`api/stripe-webhook.php` or `api/paypal-webhook.php`) with the
      provider and confirm a test event round-trips correctly.
- [ ] Confirm `upload_max_filesize`/`post_max_size` are actually raised
      on your host (`.user.ini` only applies to PHP-FPM/CGI — see §4).
- [ ] Run `db/schema.sql` (fresh install) or every file in
      `db/migrations/` in order (existing install) against your
      production database.
- [ ] If you want Google login, register the OAuth client and set the
      `GOOGLE_*` variables (§6).
