# Putting BestSaaS online

This is what a first deployment needs. The inherited [deployment notes](../DEPLOYMENT.md)
explain individual services in more detail.

## Before anything else

1. **Create a PostgreSQL 16 database.** MySQL, MariaDB and SQLite do not work: the tables and many queries use PostgreSQL
   features. See [Database settings](#database-settings).
2. **Use new secrets.** Do not copy `.env` from this folder; it was inherited. Start from `.env.example`.
3. **Have the terms and privacy pages reviewed.** They were only edited to drop the removed sections.
4. **Check the starting listings.** `migrate` adds 41 categories and 354 popular SaaS products. Their names, links,
   descriptions and pricing models were written from general knowledge, not checked against each website. They show no
   prices until someone adds them with a source.

## What it runs on

PHP 8.3 with `pdo_pgsql`, `redis`, `gd`, `intl` and `bcmath`; PostgreSQL 16; Redis; Node 22 for the build and for server
rendering; an SMTP account. S3-compatible storage is optional: without it, images are kept in the database (leave
`SCREENSHOT_DISK` empty), which makes database backups larger. Meilisearch is optional ([measurements](../SEARCH.md)).

## Settings that differ from the example file

| Variable | Value |
|---|---|
| `APP_ENV`, `APP_DEBUG` | `production`, `false` |
| `APP_URL` | `https://bestsaas.io` |
| `APP_KEY` | A new one from `php artisan key:generate --show` |
| `DB_*`, `REDIS_*`, `AWS_*`, `MAIL_*` | New accounts, used by BestSaaS only |
| `SESSION_SECURE_COOKIE` | `true` |
| `INERTIA_SSR_ENABLED` | `true`, with the renderer running (see the inherited notes) |
| `LEGACY_SECTIONS`, `MONETIZATION_ENABLED` | Leave unset or `false` |
| `LOAD_POPULAR_PRODUCTS` | Leave unset: on in production. `false` starts with an empty directory |

## Database settings

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1        # or the address your host gives you
DB_PORT=5432
DB_DATABASE=bestsaas
DB_USERNAME=...
DB_PASSWORD=...
```

Remove `DB_URL` if it still points to another database. PHP needs `pdo_pgsql` (`php -m` lists it). After a change, run
`php artisan config:clear`, because Laravel otherwise keeps using the cached settings.

`migrate` stops with "BestSaaS needs PostgreSQL" when the environment uses something else. Tables from an earlier attempt
on MySQL are not used and do not need to be moved.

## Each release

```
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
php artisan optimize
php artisan horizon:terminate
php artisan inertia:stop-ssr
```

`migrate` and the seeder never change a listing that already exists, so both are safe to repeat. Take a database backup before `migrate`. Keep the scheduler, Horizon and the
renderer running under a process manager.

## Check afterwards

- `/`, `/software` and `/sitemap.xml` answer 200, and `/forum` answers 404.
- `/robots.txt` ends with the sitemap address on `https://bestsaas.io`.
- `/admin` asks for a sign-in.
- Speed on the real server: largest paint under 2.5 s, interaction under 200 ms, layout shift under 0.1. These were not
  measured here, because the local site runs through a slow Windows folder.
