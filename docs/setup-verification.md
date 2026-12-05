# Fresh-clone setup verification

Verified on 2026-11-29 while completing Issue #8, using the runtime source from
main at `f887ecff4940be537e6647405e80459d015f118b`.
Issue #8 changes documentation only.

## Isolation

A fresh remote clone was created in a temporary Ubuntu WSL directory. No vendor,
node_modules, .env, build output or database volume was copied from the existing
development checkout.

The documented environment values were applied to the clone's private .env.
To avoid collisions with the existing application, the test used:

- COMPOSE_PROJECT_NAME=travel-docs-verify.
- APP_PORT=18080, VITE_PORT=15173 and APP_URL=http://localhost:18080.
- PostgreSQL host port 15432; Redis 16379; SMTP 11025; Mailpit UI 18025.
- An untracked compose.override.yaml changing only the application image tag to
  travel-docs-verify/app, so the existing sail-8.5/app image was not replaced.

These are test-isolation overrides, not required project defaults. Default URLs
remain documented in the README. No existing developer settings or database
volumes were changed.

## Commands and results

| Verification | Result |
| --- | --- |
| git clone from GitHub | Passed |
| README Docker Composer bootstrap | Passed; PHP 8.4 bootstrap image, no platform bypass |
| sail up -d --build | Passed; built a new PHP 8.5 image and initialized new volumes |
| sail ps | Application running; PostgreSQL, Redis and Mailpit healthy |
| sail composer check-platform-reqs | Passed on PHP 8.5.13 |
| sail artisan key:generate | Passed |
| sail artisan migrate | All three initial migrations passed |
| sail npm ci | Passed; npm audit reported 0 vulnerabilities |
| sail npm run build | Passed |
| sail composer validate --strict | Passed |
| sail composer check | Pint and Larastan level 5 passed |
| sail composer test | 10 tests passed, 42 assertions |
| sail npm run check | TypeScript, ESLint and Prettier passed |
| Testing database | Automatically created by Sail's PostgreSQL init script |
| Explicit DB_DATABASE=testing migration command | Passed against the separate testing database |
| Application and /up | HTTP 200 |
| /health/live and /health/ready | HTTP 200; PostgreSQL and Redis ok |
| Built JavaScript/font assets | HTTP 200 |
| Mailpit UI | HTTP 200 |
| sail npm run dev | Vite started; React entry point returned HTTP 200 and Laravel referenced its URL |
| README Bash blocks | All nine blocks passed bash -n syntax checks |

The production build emitted the existing optional fontaine warning; it did not
fail. The first Sail build took several minutes to download packages and export
the image. The bootstrap image `laravelsail/php85-composer` was unavailable;
the documented, tested image is `laravelsail/php84-composer:latest`, which satisfies
the current lockfile. The running application still uses PHP 8.5.

The dev server was deliberately stopped after verification. Cleanup of the
temporary Compose project completed successfully using its own project name and
volumes only. The temporary clone and image tag were also removed; the original
development containers and volumes were retained.
