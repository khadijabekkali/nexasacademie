# Nexas Académie — Installation (PHP + MySQL)

This site runs on a real PHP + MySQL backend: authentication, the admin
panel (users/courses/verifications), course content uploads, messaging,
and task submissions all read and write to a MySQL database — nothing is
faked with localStorage anymore.

## Requirements
- PHP 8.1+ with the **PDO MySQL**, **mbstring**, and **fileinfo** extensions
  (all enabled by default on XAMPP / WAMP / MAMP / most shared hosting)
- MySQL 5.7+ or MySQL 8
- For real verification/password-reset emails to actually be delivered:
  either `SMTP_HOST` set in `.env` (recommended — see below, no local mail
  server needed), or a locally configured MTA for PHP's `mail()` to talk
  to. Without either, links are still generated correctly and written to
  the PHP error log instead, so the flows keep working during local dev.

## 1. Create the database

```bash
mysql -u root -p < db/schema.sql
```

This creates the `nexas_academie` database, all tables, seeds it with
demo users/courses/tasks/verifications, **and creates the `nexas_user`
MySQL account** that `config.php` expects by default — so this one command
is all you need on a fresh install.

## 2. Configure the connection & secrets

Copy `.env.example` to `.env` and fill in your real values for local dev
(`.env` is git-ignored and loaded automatically by `config.php`):

```bash
cp .env.example .env
```

```env
DB_HOST=localhost
DB_NAME=nexas_academie
DB_USER=nexas_user
DB_PASS=nexas_pass_2026
MAIL_FROM=no-reply@nexasacademie.com
MAIL_FROM_NAME=Nexas Académie
APP_BASE_URL=http://localhost:8000
SMTP_HOST=
APP_ENV=production
```

In production, set these as real environment variables on your host
instead of shipping a `.env` file — `config.php` reads `getenv()` first
and only falls back to `.env`/hardcoded defaults for local convenience.

### Real email delivery (SMTP)

`includes/mailer.php` speaks SMTP directly (no Composer/PHPMailer
dependency) whenever `SMTP_HOST` is set — point it at your host's mailbox,
or any provider (SendGrid, Mailgun, Amazon SES, Gmail SMTP relay, etc.):

```env
SMTP_HOST=smtp.yourprovider.com
SMTP_PORT=587
SMTP_SECURE=tls
SMTP_USER=you@yourdomain.com
SMTP_PASS=your-smtp-password
```

Leave `SMTP_HOST` blank to fall back to PHP's `mail()` instead. Either
way, a failed send never blocks the request — it's logged and the user
still sees the generic "check your email" message.

### Google login ("Continuer avec Google")

`includes/oauth.php` implements the OAuth 2.0 authorization-code flow
directly (no Google API client library — same zero-dependency approach
as `includes/mailer.php`'s SMTP client). To enable it:

1. In [Google Cloud Console](https://console.cloud.google.com/apis/credentials),
   create an OAuth 2.0 Client ID (type: Web application).
2. Add an **Authorized redirect URI**: `https://yourdomain.com/google-callback.php`
   (or `http://localhost:8000/google-callback.php` for local dev) — this
   must exactly match `GOOGLE_REDIRECT_URI` below, or Google's default of
   `APP_BASE_URL` + `/google-callback.php`.
3. Set in `.env` / real environment variables:

```env
GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your-client-secret
```

Leave both blank to keep the feature disabled — `google-login.php` and
`google-callback.php` both check `google_oauth_configured()` first and
redirect back to `login.php`/`register.php` with a clear "not configured"
message instead of attempting a broken OAuth handshake. The client
secret is only ever used server-side in the authorization-code exchange
(`google_oauth_exchange_code()`) — it's never sent to the browser or
logged. Identity is never trusted from the client: the callback only
acts on the profile Google's own `userinfo` endpoint returns for the
access token issued during that server-to-server exchange, and only
after checking `email_verified`. The `state` parameter (a random,
session-bound, single-use, 10-minute-lifetime token) is validated
before the authorization code is ever used, guarding the handshake
against CSRF the same way `includes/csrf.php`'s token guards regular
form submissions.

### APP_ENV

`APP_ENV=production` (the default) hides PHP errors from visitors and
only logs them. Set `APP_ENV=development` locally if you want errors
displayed inline for debugging — never leave it as `development` on a
real deployment.

## 3. Run it

Point your web server's document root at this folder, or for quick local
testing use PHP's built-in server:

```bash
php -S localhost:8000
```

Then visit `http://localhost:8000/index.php`.

Large video uploads need PHP's own limits raised to match
`includes/uploads.php` (1 GB video / 100 MB resource caps) — `.user.ini`
in the project root does this automatically for PHP-FPM/CGI. If you're on
Apache with `mod_php`, set the same `upload_max_filesize`/`post_max_size`
in `php.ini` or a `<Directory>` block instead, since `.user.ini` is
ignored by `mod_php`.

### Web server hardening

On Apache, `.htaccess` (root), `includes/.htaccess`, `db/.htaccess`, and
`logs/.htaccess` already block direct access to secrets/config/internal
files/logs (`.env`, `config.php`, `includes/*.php`, `db/*.sql`,
`logs/*.log`, `.git`) and set basic security headers plus
directory-listing denial. `uploads/.htaccess` does the same for the
uploads tree, in addition to `includes/uploads.php` writing a
script-execution-denying `.htaccess` into every per-course upload
subfolder as it's created.

If you're on **nginx** instead, `.htaccess` files are ignored — add the
equivalent to your server block:

```nginx
location ~ ^/(\.env.*|\.user\.ini|\.gitignore|config\.php)$ { deny all; }
location ~ ^/(includes|db|logs)/ { deny all; }
location ~ /\.git { deny all; }
location /uploads/ {
    location ~ \.php$ { deny all; }
}
autoindex off;
add_header X-Content-Type-Options "nosniff" always;
add_header X-Frame-Options "SAMEORIGIN" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
add_header Permissions-Policy "geolocation=(), microphone=(), camera=()" always;
```

## Architecture: Admin = the only Mentor

There is a single staff role — `admin` — which is both the platform
administrator **and** the only mentor/instructor. There is no separate
`mentor` role and no way for a student to become one. Every course's
instructor is always the Admin account. Students can only consume content
and message the Admin/Mentor.

Upgrading an existing install? Run, in order:
```bash
mysql -u root -p nexas_academie < db/migrations/2026_08_11_lms_upgrade.sql
mysql -u root -p nexas_academie < db/migrations/2026_08_12_security_notifications.sql
mysql -u root -p nexas_academie < db/migrations/2026_08_12_contact_messages.sql
mysql -u root -p nexas_academie < db/migrations/2026_08_13_rate_limiting.sql
mysql -u root -p nexas_academie < db/migrations/2026_08_13_admin_security.sql
```
All five are additive/idempotent and never touch existing student data. A
fresh install just needs `db/schema.sql` — it already includes everything.

## Demo accounts (seeded by schema.sql)

`db/schema.sql` seeds a demo Admin and two demo students with generated
passwords — it never ships a fixed, published password. After running it,
set the Admin's real password immediately:

```bash
php -r "echo password_hash('YourNewStrongPassword!', PASSWORD_DEFAULT), PHP_EOL;"
```

```sql
UPDATE users SET password_hash = '<hash from above>', must_change_password = 0
WHERE email = 'admin@nexasacademie.com';
```

Admin logs in and lands on `admin.php`. Students land on `dashboard.php`.

### Forced password change

Any account with `users.must_change_password = 1` — the seeded Admin, and
every account the Admin creates via the Users panel (which gets a random
temp password shown once in the UI) — is redirected to
`change-password.php` on every request until they set their own password
there (current password + a new one meeting the strength check in
`password_strength_error()` in `includes/auth.php`: 10+ characters, upper
+ lower case, a digit, a special character). `attempt_login()` also
self-heals any account still using a previously-published demo password
by flagging it the moment that password is used to log in, regardless of
which migrations an existing install has run.

## What's wired to the database

- **Registration/Login/Logout** — real sessions, `password_hash()`, and
  server-side role checks (`includes/auth.php`) on every admin page and API.
  Session cookies are `HttpOnly` + `SameSite=Lax`, and `Secure` automatically
  once served over HTTPS (`config.php`).
- **API error handling** (`includes/errors.php`) — every `api/*.php`
  catch block calls `api_error_response()` instead of echoing
  `$e->getMessage()`: the full exception (message, file, line, user,
  IP, URI, stack trace) is written server-side to `logs/php-error.log`
  (blocked from the browser by `logs/.htaccess`), and the client only
  ever receives a generic `"Une erreur est survenue. Veuillez réessayer
  plus tard."` with an appropriate HTTP status code.
- **CSRF protection** — every state-changing request carries a per-session
  token (`includes/csrf.php`): classic forms embed it as a hidden field
  (`csrf_field()`), and `js/main.js` attaches it as an `X-CSRF-Token` header
  to every non-GET `fetch()` automatically via a `<meta name="csrf-token">`
  tag present on every page. All 14 `api/*.php` POST handlers and every
  classic form (`login.php`, `register.php`, `task.php`, `mentor-review.php`,
  `contact.php`, `forgot-password.php`, `reset-password.php`) verify it.
- **Login rate-limiting** (`includes/auth.php`) — failed attempts are
  logged per email + IP in `login_attempts`; 5 failures within 15 minutes
  locks further attempts out for 15 minutes.
- **Register/password-reset rate-limiting** (`includes/auth.php`,
  `action_attempts` table) — `rate_limit_check()`/`rate_limit_record()`
  throttle `register.php` (6 attempts/hour per IP+email) and
  `forgot-password.php` (4 requests/30min per IP+email), the same
  email-or-IP-window pattern as login rate-limiting, guarding against
  automated account creation and password-reset email bombing.
- **Real e-mail verification** — registration sends a signed, single-use,
  24h-expiring token (`email_verifications` table) to a `verify-email.php`
  link that flips `users.email_verified`. The pre-existing admin manual
  "account" verification queue is kept alongside it as a secondary
  oversight step (not a replacement) — an admin can still see and approve
  new signups from the Vérification tab.
- **Password reset** — `forgot-password.php` (request) /
  `reset-password.php` (set new password) using single-use, 1h-expiring
  tokens (`password_resets`), hashed at rest. The request step always
  shows the same generic success message regardless of whether the email
  exists, to avoid leaking account existence.
- **Notifications** — a lightweight `notifications` table gets a row when
  a mentor reviews a submission, an admin approves/rejects a verification,
  or a new message arrives (`includes/notifications.php`). A bell icon in
  the topbar (`includes/notif-bell.php` + `js/notifications.js`) on
  `admin.php`/`dashboard.php` shows the unread count, polls every 30s, and
  lets you mark items read.
- **Admin panel** (`admin.php`, `admin-course-builder.php`,
  `admin-students.php`, `admin-messages.php` + `api/*.php`) — full course
  management (categories → courses → modules → lessons), video/subtitle/
  resource uploads, student management, messaging inbox, verification queue.
- **Course structure** — Course → Module → Lesson → (video + multi-language
  subtitles + resources), fully database-backed and editable in the admin
  course builder.
- **File uploads** (`includes/uploads.php`) — extension whitelist + real
  content-type sniffing (never trusts the client-supplied extension),
  size limits per file kind, random filenames, stored under
  `/uploads/courses/{course_id}/{videos,subtitles,resources,thumbnails}/`.
- **File delivery** (`files/serve.php`) — every download/stream is gated
  server-side: the Admin can access anything, a student only if enrolled
  in the course (and the lesson/resource is published/visible).
- **Progress tracking** (`api/progress.php`, `includes/progress.php`) — a
  lesson's "mark as completed" recomputes the course's `enrollments.progress_percent`
  from real `lesson_progress` rows.
- **Messaging** (`api/messages.php`, `messages.php`, `admin-messages.php`) —
  every student has one conversation with the Admin/Mentor; questions can be
  asked directly from a lesson page and carry course/lesson context; both
  inboxes poll every 10s.
- **Public contact form** (`contact.php`, `api/contact-messages.php`) — a
  real form (name, e-mail, phone optional, subject, message) open to anyone,
  logged in or not; every submission is saved to the `contact_messages`
  table and surfaced in a "Formulaire de contact" tab on `admin-messages.php`
  (mark read/replied, delete). Logged-in submissions also drop a copy into
  the normal student ⇄ Admin inbox and trigger a notification.
- **Course catalog search & filters** (`api/catalog.php`, `js/catalog.js`) —
  the public homepage course grid (`index.php`) and the logged-in student's
  "Découvrir d'autres cours" grid (`courses.php`) both query a public,
  published-only catalog endpoint with search, category, level, and
  price (free/paid) filters, sort, and a reset button — all combinable,
  re-rendering without a page reload, responsive on mobile.
- **Task submissions / mentor review** (`task.php`, `mentor-review.php`) —
  unchanged workflow, now reviewed exclusively by the Admin, and the
  reviewed student gets a notification.
- **Certificates** (`certificate.php`) / **Progress** (`progress.php`) /
  **Homepage course cards** (`index.php`) — all still database-backed as
  before.

## Known limitations (things not built out)

- **Outgoing mail** is delivered via SMTP (`includes/mailer.php`) once
  `SMTP_HOST` is set in `.env`; it falls back to PHP's `mail()` (needs a
  local MTA) if not. Either way, without one properly configured, links
  are written to the PHP error log instead of being emailed.
- **Payments**: not implemented. `pricing.php` is still a display-only
  page — no Stripe Checkout, `subscriptions` table, or webhook. Flagged as
  a fast-follow rather than a launch blocker, since enrollment today is
  free/manual (admin/self-enrollment via `api/enroll.php`). Wire this up
  before charging real users.
- The FR/EN/AR language switcher is client-side (`js/translations.js`) and
  does not apply to database-sourced text (course titles/descriptions,
  messages, etc.) — those are stored and rendered in whatever language the
  Admin typed them in, since the schema doesn't store per-language content.
  A `translations` key-value table or `title_fr/en/ar` columns would close
  this gap; deferred as lower priority than the security/notification work.
- Quizzes are not a separate graded engine — the existing task/submission
  review flow (`task.php` → `mentor-review.php`) covers assignments;
  course-specific Q&A happens via the lesson message thread.
- Course reordering (modules/lessons) uses up/down buttons rather than
  drag-and-drop, to keep the upload/validation code the focus.
- The notification bell is wired into `admin.php` and `dashboard.php`
  only; other student pages (`task.php`, `resources.php`, etc.) can adopt
  it by including `includes/notif-bell.php` in their topbar and loading
  `js/notifications.js`.

## Pre-launch checklist

Everything above is code-complete and tested. What's left is
environment-specific and can only be done on your actual server/domain:

- [ ] **Set the Admin's real password** before exposing the install to the
      internet — see "Demo accounts" above. The account is also forced
      through `change-password.php` on first login as a second line of
      defense, but don't rely on that alone for a seeded/demo password.
- [ ] Point DNS at your host and enable HTTPS (required for the session
      cookie's `Secure` flag to activate, and for the `.htaccess` HTTPS
      redirect block to be uncommented).
- [ ] Set `DB_*`, `MAIL_FROM*`, `APP_BASE_URL`, and `APP_ENV=production`
      as real environment variables (or a server-side `.env`, never
      committed) — see `.env.example`.
- [ ] Configure `SMTP_*` (or a local MTA) so verification/reset emails
      actually deliver.
- [ ] Confirm `upload_max_filesize`/`post_max_size` are actually raised on
      your host (`.user.ini` only applies to PHP-FPM/CGI — see above).
- [ ] Run `db/schema.sql` against your production database.
- [ ] Payments (Stripe) and per-language database content are deferred —
      only relevant if you need them before launch (see above).
