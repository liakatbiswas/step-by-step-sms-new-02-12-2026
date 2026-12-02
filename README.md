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
php artisan migrate
php artisan db:seed      # optional: creates test@example.com
npm run build            # or `npm run dev` for watch mode
```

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
| `GET /login`, `GET /register` | Fortify authentication |
| `GET /dashboard` | Admin dashboard (requires login) |

## Seed user

`test@example.com` / `password` (created by `DatabaseSeeder`).

## Configuration notes

- Session, cache and queue drivers: `database`
- Mail driver: `log` — no real emails are sent yet
- `APP_URL` is set to `https://sms.test` in `.env.example`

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
