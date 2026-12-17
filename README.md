# Nasirabad Girls' High School — SMS

Student management system for Nasirabad Girls' High School, Mymensingh,
Bangladesh (Est. 1964).

## Requirements

- PHP 8.3+
- Composer
- Node.js & npm
- MySQL (database: `sms`) or Laravel Herd with MySQL

## Setup

```bash
git clone <repo-url> sms
cd sms
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database named `sms`, then set `DB_DATABASE`, `DB_USERNAME`
and `DB_PASSWORD` in `.env`.

```bash
php artisan migrate:fresh --seed   # reference data + Super Admin (see below)
php artisan storage:link           # for uploaded site logo/favicon
npm run build                      # or `npm run dev` for watch mode
```

Seeding is environment-aware:

- **production** — only permissions, roles, default grants and the Super Admin.
- **local/testing** — the above plus reference data (classes, shifts, sections,
  academic years, subjects, classrooms, admission setting, notice board).
- **local + `SEED_DEMO_DATA=true`** — additionally seeds demo students, teachers
  and results. Never enable this in production.

After deploying this update to an installation that already has student or
admission photos, run `php artisan photos:secure-student-records` to move those
existing files out of public storage. New uploads are stored privately.

## Running locally

- Laravel Herd: open `https://sms.test`
- Or: `php artisan serve` + `npm run dev`

## Routes

| URL | Description |
|-----|-------------|
| `GET /` | Public landing page |
| `GET /login` | Fortify authentication |
| `GET /register` | Public admission application (not user registration) |
| `GET /notices` | Public notice board |
| `GET /contacts` | Public contact page |
| `GET /dashboard` | Admin dashboard (requires login) |
| `GET /admin/settings/site` | General site settings (Super Admin only) |

## Seed accounts

`migrate:fresh --seed` requires `SUPER_ADMIN_EMAIL` and a strong
`SUPER_ADMIN_PASSWORD` in `.env` in **every** environment (weak or placeholder
values are rejected). Missing values make seeding fail — no password is ever
generated, printed, or logged. For local development, run
`php artisan sms:bootstrap-super-admin` once: it generates a strong password
and writes the `SUPER_ADMIN_*` values into the gitignored `.env` without
displaying the secret (use `--force` to replace existing values). Supply
production credentials through your secret manager instead. Re-running seeding
never resets an existing Super Admin password, and an account with that email
that is not a Super Admin is refused rather than elevated. After login, either add a
mobile number in My Profile and run `php artisan sms:verify-super-admin` once,
or do both in one step from the CLI:

```bash
php artisan sms:verify-super-admin 01712345678
```

(The mobile number is optional as a positional argument; pass an email first
to target a specific Super Admin, e.g. `sms:verify-super-admin admin@example.test 01712345678`.)
In production the command refuses to **change** an existing mobile number
without `--force`, because `verified_phone` is also a login identifier; use the
admin contact-verification screen there instead. Verification-only runs (no
mobile argument) still work unchanged.

Demo accounts are not seeded by default; set `SEED_DEMO_DATA=true` in `.env`
before seeding in a local environment.

## Configuration notes

- Session, cache and queue drivers: `database`
- Mail driver: `log` — no real emails are sent yet
- `APP_URL` is set to `https://sms.test` in `.env.example`
- `TRUSTED_PROXIES`: comma-separated proxy IPs/CIDRs allowed to set `X-Forwarded-*` headers (leave empty for local development, set your load balancer address in production)
- `REQUIRE_TWO_FACTOR_FOR_SUPER_ADMIN`: opt-in enforcement (default `false`); enable only after the Super Admin has enrolled
- `AUDIT_LOG_RETENTION_DAYS`: audit history to keep (default 365); pruned daily by `audit:prune`

## Two-factor authentication

TOTP two-factor authentication is available for every account from **My Profile → Two-Factor Authentication**.
Use an authenticator app to scan the QR code, confirm the 6-digit code and save the recovery codes.

For production, after the Super Admin has completed enrollment and saved the recovery codes, set
`REQUIRE_TWO_FACTOR_FOR_SUPER_ADMIN=true` in `.env`. Super Admin accounts without a confirmed
second factor will then be taken to the profile page to complete setup.

## Audit log retention

Audit logs are pruned automatically once per day (`php artisan schedule:run`). To prune manually:

```bash
php artisan audit:prune                  # uses AUDIT_LOG_RETENTION_DAYS
php artisan audit:prune --days=30        # override
php artisan audit:prune --dry-run        # preview only
```

## Permissions

All abilities are defined in `config/permissions.php`. Default role grants live
in the `role_permissions` section of that same file and are applied by
`RolesAndSuperAdminSeeder`, so removing an individual permission seeder can no
longer silently drop role grants.

These abilities are hard-bound to `super-admin` in `AppServiceProvider`; other
roles cannot use them even if a permission is granted through role management:

- `guardians.assign-role`
- `results.approve`, `results.publish`, `results.correct-published`
- `users.create`, `users.edit`, `users.delete`, `roles.manage`, `admission.manage`, `site-settings.manage`

Office roles receive the smaller abilities instead: `guardians.verify`,
`guardians.create-account`, `guardians.link`, `guardians.unlink`,
`results.view`, `results.scheme.manage`, `results.calculate`,
`reports.students.view` / `.print` / `.export`, `admissions.review`,
`admissions.publish-list` and `admissions.unpublish-list`.

## Fonts

- The UI and generated PDFs both use **Noto Sans Bengali** (SIL Open Font License 1.1).
- UI: bundled via `@fontsource/noto-sans-bengali` (Bengali + Latin subsets, weights 400–800).
- PDF: static TTF files live in `storage/fonts/` (`NotoSansBengali-Regular.ttf`,
  `NotoSansBengali-Bold.ttf`); license: `NotoSansBengali-OFL.txt`.
  Source: `notofonts/noto-fonts` commit `05f324b4` — `hinted/ttf/NotoSansBengali`.
  This pinned 2020 build is used because mPDF 8.x cannot parse the newer
  GPOS Lookup Type 5 Format 3 tables found in current Noto releases.

## Tests

```bash
composer test
```

Developed by Nusrat Jahan.
