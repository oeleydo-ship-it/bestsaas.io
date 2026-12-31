# Running BestSaaS locally

Run these from the project root in Git Bash.

| Command | Effect |
|---|---|
| `sh docker/bestsaas/stack.sh up-db` | Start only the database |
| `sh docker/bestsaas/check-isolation.sh` | Prove that nothing is shared with other stacks (about 15 seconds) |
| `sh docker/bestsaas/stack.sh run php artisan test` | Run a one-off command |
| `sh docker/bestsaas/stack.sh up` | Start the site on http://bestsaas.localhost:8090 |
| `sh docker/bestsaas/stack.sh watch` | Rebuild the front end whenever a file under `resources` changes; then reload the page |
| `sh docker/bestsaas/stack.sh stop` | Stop it; data is kept |

Use `up` and `watch` in place of `php artisan serve` and `npm run dev`. Run directly on Windows, those would read the
inherited `.env`.

## What is isolated

- The site has its own host name, `bestsaas.localhost`. On `127.0.0.1` it would share cookies with other local projects.
- Containers `bestsaas-*`, volumes `bestsaas_*`, networks `bestsaas-private` and `bestsaas-edge`.
- PostgreSQL has two databases, `bestsaas` and `bestsaas_test`. It publishes no port and has no password: only
  containers on `bestsaas-private` can reach it. **This setup is for local use only.**
- That network has no route out, so the application cannot send email or call any external service.
- `docker/bestsaas/app.env` holds settings and no secrets. It hides the inherited `.env` inside the containers.
- `APP_KEY` is generated in memory at each start, so restarting signs everyone out. Nothing is written to disk.
- `phpunit.xml` forces the `bestsaas_test` database.

## First start

```
sh docker/bestsaas/stack.sh up-db
sh docker/bestsaas/stack.sh run php artisan migrate --seed
sh docker/bestsaas/stack.sh run node node_modules/vite/bin/vite.js build
sh docker/bestsaas/stack.sh up
```

The seeders add fictional products and two local accounts, both defined in `database/seeders/DevSeeder.php`. PHP changes
show within about 15 seconds; changes under `resources/js` need the build command again.

## Tests

| Command | Runs |
|---|---|
| `sh docker/bestsaas/stack.sh test --parallel --processes=6` | All PHP tests, about 6 minutes |
| `sh docker/bestsaas/stack.sh test tests/Feature/Seo` | One file or folder |
| `sh docker/bestsaas/stack.sh test-js` | Type check and interface tests. Run it on its own: a busy computer makes some time out |

The Playwright tests in `tests/e2e` were inherited and have not been run for BestSaaS.

The PHP and Node packages live in the volumes `bestsaas_vendor` and `bestsaas_node_modules`, copied once from the
original project's volumes. There is no network, so new packages cannot be installed from inside this stack.
