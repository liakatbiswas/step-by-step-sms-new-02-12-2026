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

## Tests

```bash
composer test
```

Developed by Nusrat Jahan.
