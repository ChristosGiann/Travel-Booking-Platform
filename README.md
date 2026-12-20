# Travel Booking Platform

[![CI](https://github.com/ChristosGiann/Travel-Booking-Platform/actions/workflows/ci.yml/badge.svg)](https://github.com/ChristosGiann/Travel-Booking-Platform/actions/workflows/ci.yml)

An accommodation-booking platform built as a modular Laravel monolith with a
React SPA and a REST/JSON API boundary. The intended product enables people to
discover and book accommodation. This repository is currently entering **Stage 1: Identity and Catalogue**; the booking MVP is not implemented yet.

Implemented: React placeholder shell, health endpoints, request logging,
module structure, quality tooling and CI. Session authentication, password recovery and catalogue models are implemented.\nPublic catalogue APIs, search, availability, booking and payment workflows remain future work.
See the [issue tracker](https://github.com/ChristosGiann/Travel-Booking-Platform/issues)
for agreed scope rather than assuming functionality from the planned product.

## Stack and requirements

| Component | Repository configuration |
| --- | --- |
| Backend | Laravel 13; PHP 8.5 in Sail and CI |
| Frontend | React 19, TypeScript, Vite 8, Tailwind CSS 4 |
| Database | PostgreSQL 18 |
| Redis | Sail uses redis:alpine; CI explicitly uses Redis 8 |
| Local email | Mailpit, for capturing development SMTP messages |
| Runtime | Docker Desktop with Ubuntu 24.04 on WSL 2 |
| Tooling | Composer 2 and Node 24/npm through Sail |
| Editor | Windows VS Code with Microsoft WSL extension |

Use Git in Ubuntu and keep the checkout in the Linux filesystem. Docker Desktop
must be running with Ubuntu-24.04 WSL integration enabled. The verified editor
workflow is in [VS Code and WSL development](docs/wsl-development.md).

Host PHP/Composer/Node installations are not required by the instructions below.
The Composer bootstrap uses an available PHP 8.4 image that satisfies the lockfile;
the application runs on the configured PHP 8.5 Sail image. Do not infer the runtime
requirements solely from composer.json's broad PHP constraint: locked dependencies
also impose requirements.

## Fresh-clone installation

Run these commands **inside Ubuntu WSL**, not Windows PowerShell or a UNC working
directory. Internet access is needed for Git, Docker images, package registries
and the configured Bunny font download during the Vite build.

### 1. Clone the existing application

```bash
mkdir -p ~/projects
cd ~/projects
git clone https://github.com/ChristosGiann/Travel-Booking-Platform.git travel-booking-platform
cd travel-booking-platform
cp .env.example .env
code .
```

Do not run a Laravel project generator or sail:install: Laravel and compose.yaml
already exist.

### 2. Configure the local environment

Edit the corresponding values in **.env**, replacing existing entries rather
than adding duplicate keys. The tracked .env.example still contains Laravel's
generic SQLite/localhost defaults; those defaults are not the Sail setup.

```dotenv
APP_NAME="Travel Booking Platform"
APP_URL=http://localhost

DB_CONNECTION=pgsql
DB_HOST=pgsql
DB_PORT=5432
DB_DATABASE=travel_booking
DB_USERNAME=sail
DB_PASSWORD=password

REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
```

The password above is only an example for a disposable local database, never a
production credential. Keep .env untracked. Leave APP_KEY empty until the
key-generation command below. APP_DEBUG=true is for local development only.

Inside containers, use Compose service names (`pgsql`, `redis`, `mailpit`),
not localhost. The existing default session, cache and queue drivers are database
backed, so run migrations before opening the app. Redis is available and required
by readiness; this foundation does not yet use it for a business cache or queue.

### 3. Bootstrap Composer dependencies before Sail exists

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -e COMPOSER_HOME=/tmp/composer \
    -v "$PWD:/var/www/html" \
    -w /var/www/html \
    laravelsail/php84-composer:latest \
    composer install --no-interaction --prefer-dist
```

This installs the locked dependencies, including vendor/bin/sail. It does not
create an application or bypass Composer platform checks. After bootstrap, use
Sail for project PHP, Composer and npm commands.

### 4. Start and initialize the application

```bash
./vendor/bin/sail up -d --build
./vendor/bin/sail ps
```

Wait until PostgreSQL and Redis show healthy, then run:

```bash
./vendor/bin/sail composer check-platform-reqs
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
curl --fail http://localhost/health/live
curl --fail http://localhost/health/ready
```

Open [the application](http://localhost). The production build makes the shell
available without a Vite dev server. For interactive development, run
`./vendor/bin/sail npm run dev` and leave it running in a WSL terminal.
Edit resources/js/components/App.tsx to use React Fast Refresh; open Laravel's
URL, not the Vite port.

### 5. Verify the checkout

```bash
./vendor/bin/sail composer validate --strict
./vendor/bin/sail composer check
./vendor/bin/sail composer test
./vendor/bin/sail npm run check
./vendor/bin/sail npm run build
```

The real-service readiness test requires PostgreSQL and Redis. On a **new**
PostgreSQL volume, Sail's initialization script creates a separate `testing`
database, which phpunit.xml selects. Application data belongs in `travel_booking`.

If an older volume lacks that database, check existing databases first:

```bash
./vendor/bin/sail exec pgsql sh -lc 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -l'
```

Only if `testing` is missing:

```bash
./vendor/bin/sail exec pgsql sh -lc 'createdb -U "$POSTGRES_USER" testing'
```

For test-database migrations, select the database explicitly: phpunit.xml only
applies when running the test suite, not ordinary Artisan commands.

```bash
./vendor/bin/sail exec -e DB_DATABASE=testing laravel.test php artisan migrate
```

## Local services and URLs

| Service | Default host URL/address | Responsibility |
| --- | --- | --- |
| Laravel/React | http://localhost | Serves SPA HTML and backend routes |
| Liveness | http://localhost/health/live | Process availability; no dependency queries |
| Readiness | http://localhost/health/ready | PostgreSQL and Redis connectivity |
| Laravel health | http://localhost/up | Existing framework health route |
| Vite | http://localhost:5173 | Development assets/HMR, not the application URL |
| Mailpit UI | http://localhost:8025 | Inspect captured email |
| SMTP from host | localhost:1025 | Local mail capture; app uses mailpit:1025 |
| PostgreSQL from host | localhost:5432 | SQL clients; app uses pgsql:5432 |
| Redis from host | localhost:6379 | Redis clients; app uses redis:6379 |

Optional .env port overrides are APP_PORT, VITE_PORT, FORWARD_DB_PORT,
FORWARD_REDIS_PORT, FORWARD_MAILPIT_PORT and FORWARD_MAILPIT_DASHBOARD_PORT.
For example, APP_PORT=8080 requires APP_URL=http://localhost:8080 and using that URL.
Keep DB_PORT=5432 and REDIS_PORT=6379 inside the containers even when host ports
change. Recreate services with `sail up -d` after changing port mappings.

For a second independent checkout, use a distinct COMPOSE_PROJECT_NAME and unused
host ports so its containers and volumes do not overlap the first checkout.
Changing DB_* values does not reinitialize an existing PostgreSQL volume.

## Daily commands

All commands below run from the repository root in Ubuntu/VS Code's WSL terminal.

| Task | Command |
| --- | --- |
| Start services | ./vendor/bin/sail up -d |
| Inspect services | ./vendor/bin/sail ps |
| Follow application logs | ./vendor/bin/sail logs -f laravel.test |
| Stop services, retain containers/data | ./vendor/bin/sail stop |
| Remove containers, retain named volumes | ./vendor/bin/sail down |
| Apply migrations | ./vendor/bin/sail artisan migrate |
| Inspect migration status | ./vendor/bin/sail artisan migrate:status |
| Clear cached config after environment changes | ./vendor/bin/sail artisan config:clear |
| Install locked PHP dependencies | ./vendor/bin/sail composer install |
| Install locked frontend dependencies | ./vendor/bin/sail npm ci |
| Frontend dev server | ./vendor/bin/sail npm run dev |
| Production assets | ./vendor/bin/sail npm run build |
| Run tests | ./vendor/bin/sail composer test |
| Format PHP | ./vendor/bin/sail composer format |
| Check PHP formatting | ./vendor/bin/sail composer format:check |
| PHP static analysis | ./vendor/bin/sail composer analyse |
| Combined PHP quality checks | ./vendor/bin/sail composer check |
| TypeScript check | ./vendor/bin/sail npm run typecheck |
| Frontend lint | ./vendor/bin/sail npm run lint |
| Format frontend | ./vendor/bin/sail npm run format |
| Check frontend formatting | ./vendor/bin/sail npm run format:check |
| Combined frontend quality checks | ./vendor/bin/sail npm run check |
| PHP dependency audit | ./vendor/bin/sail composer audit |
| Frontend dependency audit | ./vendor/bin/sail npm audit |

Stop Vite with Ctrl+C before checking production assets. If an interrupted dev
server leaves public/hot pointing at a stopped server, remove that generated file
and rebuild. Do not use `down -v` or `migrate:fresh` on data you intend to keep.

## Architecture and conventions

The architecture is **React SPA → Laravel REST/JSON API**, implemented as one
modular monolith. There is no Inertia or client-side router. The first-party session authentication
API is documented in [authentication](docs/authentication.md).
The `/` route returns resources/views/app.blade.php, which only provides the
HTML bootstrap and React mount point. React owns the UI in resources/js.

- `app/Modules/<ModuleName>`: code owned by a business capability, using the
  existing `App\Modules\<ModuleName>` PSR-4 namespace.
- `app/Shared/Application`: genuinely shared, capability-neutral application
  contracts/helpers.
- `app/Shared/Infrastructure`: reused technical adapters; not a dumping ground
  for domain logic.
- `bootstrap/`, `config/`, `routes/`, `app/Providers/`: conventional Laravel
  bootstrapping, configuration and registration.
- `database/migrations`: schema changes; `tests/Unit` and `tests/Feature`: tests.
- `resources/js` and `resources/css`: React/TypeScript and Tailwind source.
- `public/build`, `vendor`, `node_modules`: generated, untracked output.

| Module layer | Purpose | Dependencies |
| --- | --- | --- |
| Domain | Business rules, value objects, contracts | PHP and own domain types; no Laravel/HTTP/persistence |
| Application | Use cases and coordination | Domain and explicit contracts |
| Infrastructure | Persistence and external adapters | Application/Domain contracts and framework libraries |
| Delivery | Controllers, validation, API resources | Application entry points and Laravel HTTP |

Dependencies point inward. Domain must not import outer layers; Application
must not import Infrastructure or Delivery. Collaborate across modules through
explicit application contracts or published events, not another module's tables,
models or controllers. Avoid circular dependencies and speculative interfaces.
Move code into Shared only when genuine reuse is demonstrated.

The Example module is only an autoload demonstration, not a business feature.
Replace it when introducing the first real module. The existing User model stays
in app/Models until a scoped issue requires a move. Dependency boundaries are
documented conventions; the architecture test verifies autoloading, not every
possible dependency violation.

Pint uses the Laravel preset. Larastan/PHPStan runs at level 5 without a suppression
baseline across app, bootstrap entries, config, database, routes and tests.
TypeScript uses strict/noEmit; ESLint checks TypeScript, React Hooks, Fast Refresh
and root JS configuration. Prettier and .editorconfig use four spaces and LF.
Keep changes scoped, add meaningful regression tests and run quality checks before PRs.

### Health and logging

Liveness returns `{"status":"ok"}`. Readiness returns status `ok` or `unavailable`
and `checks.postgresql` / `checks.redis` values `ok` or `failed`; dependency
failure produces HTTP 503. Health routes do not start sessions.

Each request gets a server-generated X-Request-ID response header and matching
request_id log context. Single/daily logs and default stderr output use JSON.
Readiness failures log statuses without exception details. Do not add credentials,
request bodies, authorization headers or unnecessary personal data to logs.

### Technical design document

No standalone technical design document was found in the tracked repository
during this documentation review. None is fabricated or presented as an approved
design. This README describes the implemented foundation and existing conventions;
the GitHub issues/milestones record planned scope. Add or link the authoritative
design document when it becomes available.

## Git workflow

1. Read the issue, its acceptance criteria and the current implementation.
2. Start from updated main and create one issue branch:

   ```bash
   git switch main
   git fetch origin
   git merge --ff-only origin/main
   git switch -c codex/issue-N-short-description
   ```

3. Implement only that issue; update relevant tests/docs. Run the checks above,
   review `git diff` and `git diff --check`.
4. Stage explicit files, inspect `git diff --cached`, and commit with a concise
   purpose such as `feat:`, `fix:`, `docs:`, `chore:` or `ci:`.
5. Push the branch and open a PR targeting main. Explain behavior, decisions and
   validation; include `Closes #N`.
6. Resolve review findings/conflicts and wait for successful **Quality and tests**
   CI on the latest PR commit. Never merge failing checks.
7. Squash-merge, confirm the issue closed, and fast-forward local main before
   starting the next issue.

Commit lockfiles with dependency changes. Never stage .env, credentials,
dependencies or build output. Personal editor settings stay local. Repository
branch-protection rules are managed separately; the workflow does not set them.

## Continuous integration

[CI workflow](.github/workflows/ci.yml) runs on pull requests and pushes to main.
It uses Ubuntu 24.04, PHP 8.5, Node 24, PostgreSQL 18 and Redis 8; installs locked
dependencies; creates a disposable application key; migrates the testing database;
runs Pint, Larastan, TypeScript, ESLint, Prettier and the Vite build; then runs all
Laravel tests, including real-service readiness.

Any failed command fails the job. Actions are pinned to SHAs, permissions are
read-only, package-download caches are lockfile-keyed, and runs have a 15-minute
timeout with superseded-run cancellation. CI uses runner tools and disposable
service containers instead of building Sail. Its public test password is not a
deployment secret.

## Current limitations and setup verification

This is a development foundation, not a deployed booking product. No production
deployment process or approved detailed MVP design is included. Redis/Mailpit and
bootstrap image tags can move; Composer/npm dependencies are locked. The optional
fontaine warning does not fail the frontend build; font downloads need network access.

The editor workflow was verified on 2026-11-28. Fresh-clone setup verification is
recorded in [setup verification](docs/setup-verification.md), including any
isolation overrides and the checks actually executed.

Catalogue model conventions: [Catalogue foundations](docs/catalogue.md).
