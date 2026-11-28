For the verified editor and terminal workflow, see [VS Code and WSL development](docs/wsl-development.md).

## Frontend development

The React 19 + TypeScript application lives in resources/js. Laravel serves
resources/views/app.blade.php at / as the HTML host; React owns the UI.
Future backend communication will use the JSON API, without Inertia.
No client router or domain features are included in this foundation.

From Ubuntu WSL with Docker Desktop WSL integration enabled:

~~~bash
./vendor/bin/sail up -d
./vendor/bin/sail npm ci
./vendor/bin/sail npm run dev
~~~

Open the Laravel application URL (http://localhost with the default APP_PORT),
not the Vite port. Sail already exposes Vite on port 5173. The Laravel Vite
plugin detects Sail; @viteReactRefresh enables React Fast Refresh.

To verify hot reload, edit the heading in resources/js/components/App.tsx
while the page is open, confirm it updates without manually refreshing, then
revert the temporary edit.

~~~bash
./vendor/bin/sail npm run typecheck
./vendor/bin/sail npm run build
./vendor/bin/sail composer test
~~~

The build first runs TypeScript in strict, no-emit mode, then Vite generates
the production assets and manifest. Stop the dev server to check production
assets through Laravel. The PHP shell test disables Vite asset resolution;
the separate frontend build verifies the actual assets.

Use npm ci inside Sail when switching from Windows Node: native frontend
dependencies are platform-specific. Commit package-lock.json with dependency
changes for reproducible installs. Keep the repository's ignore-scripts policy.

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Health and logging

- GET /health/live returns 200 with {"status":"ok"} without using PostgreSQL or Redis.
- GET /health/ready probes the configured pgsql connection and default Redis connection.
  It returns status (ok/unavailable) and checks.postgresql/checks.redis (ok/failed),
  with HTTP 200 only when both dependencies respond, otherwise HTTP 503.
- These routes do not start sessions. The existing Laravel /up endpoint remains available.
- Each request receives a server-generated X-Request-ID response header. Application
  logs include the same request_id context. Single/daily logs and the default stderr
  formatter emit JSON. Readiness failures log only dependency states, never exception
  messages, connection credentials, request bodies, headers, or personal data.
- Check live services with curl http://localhost/health/live and
  curl http://localhost/health/ready after starting Sail.

## Modular monolith

Business capabilities belong under app/Modules/<ModuleName>, using the existing
App\Modules\<ModuleName> namespace. Composer already maps App\ to app/; no
custom loader, framework, or module auto-discovery is needed. The Example module
exists only to prove autoloading and should be replaced by the first real module.

Each module can use these layers (add classes only when needed):

| Layer | Responsibility | Allowed dependencies |
| --- | --- | --- |
| Domain | Business rules, value objects and domain contracts | PHP and its own domain types; no Laravel, HTTP or persistence dependencies |
| Application | Use cases and coordination | Its Domain and explicitly defined contracts |
| Infrastructure | Database, Redis and external-service adapters | Its Application/Domain contracts and framework libraries |
| Delivery | HTTP controllers, request validation and API resources | Its Application entry points and Laravel HTTP facilities |

Dependencies point inward: Domain does not import Application, Infrastructure or
Delivery; Application does not import Infrastructure or Delivery. Infrastructure
implements inward-facing contracts. Delivery delegates business work to Application.
Do not create interfaces or extra layers until a real use case needs them.

Modules must not reach into another module's infrastructure, tables, models or
controllers. Cross-module collaboration should use the owning module's explicit
application contracts or published events. Avoid circular module dependencies.

Shared code is capability-neutral code needed by multiple modules:
app/Shared/Application is for genuinely shared application contracts/helpers;
app/Shared/Infrastructure is for reusable technical adapters. Keep business rules
inside their owning module, and avoid a generic Shared dumping ground or moving
code there before reuse is demonstrated. Empty folders are intentional.

Keep framework bootstrapping in bootstrap/, configuration in config/, route
registration in routes/, and service-provider registration in bootstrap/providers.php.
Keep migrations in database/migrations and tests in tests/Unit or tests/Feature
(group by module when business tests are introduced). Existing health endpoints
and request logging remain conventional cross-cutting Laravel infrastructure.
The existing User model stays in app/Models until an issue requires a domain move.

React continues to own the UI and will call the Laravel JSON API. Blade is only
the SPA host; modules do not introduce server-rendered business interfaces or Inertia.
These dependency rules are documented conventions, not an automated dependency
checker. The architecture test proves module autoloading, while feature tests
verify Laravel still boots and serves the application.

## Code quality

Run from Ubuntu WSL with Sail running (PHP 8.5 and Node 24 in the current Sail image):

~~~bash
./vendor/bin/sail composer format          # Format PHP with the Laravel Pint preset
./vendor/bin/sail composer format:check    # Check PHP formatting without changing files
./vendor/bin/sail composer analyse         # Larastan/PHPStan level 5
./vendor/bin/sail composer check           # Both PHP quality checks
./vendor/bin/sail composer test
./vendor/bin/sail npm run format           # Format frontend source and configuration
./vendor/bin/sail npm run check            # TypeScript + ESLint + Prettier check
./vendor/bin/sail npm run build
~~~

Individual frontend checks are npm run typecheck, npm run lint and npm run
format:check; npm run lint:fix applies safe ESLint fixes. ESLint checks TypeScript,
React Hooks, Fast Refresh boundaries and root JavaScript configuration. Prettier
uses four spaces, single quotes and LF endings, consistent with .editorconfig.

Static analysis covers app (including modules/shared code), bootstrap entry files,
config, database, routes and tests. Level 5 is the initial practical baseline;
there is no suppression baseline. PHPStan cache lives in ignored storage.
Dependencies, built assets and .env secrets remain ignored. Commit Composer and
npm lockfiles, but never vendor/, node_modules/, public/build/ or .env files.

When introducing the checks, targeted updates within existing dependency constraints
cleared the advisories reported by Composer audit (including Laravel 13). Check
./vendor/bin/sail composer audit and ./vendor/bin/sail npm audit when changing dependencies.

## Continuous integration

[![CI](https://github.com/ChristosGiann/Travel-Booking-Platform/actions/workflows/ci.yml/badge.svg)](https://github.com/ChristosGiann/Travel-Booking-Platform/actions/workflows/ci.yml)

The CI workflow runs on every pull request and push to main. The Quality and tests
job uses Ubuntu 24.04, PHP 8.5, Node 24, PostgreSQL 18 and Redis 8. It installs locked
dependencies, prepares a disposable testing database, runs migrations, checks PHP
formatting and static analysis, checks TypeScript/ESLint/Prettier, builds production
assets, and runs the Laravel test suite. Any failing command fails the job; no
quality gate uses continue-on-error. The readiness integration test connects to
real PostgreSQL and Redis, so service availability is tested rather than assumed.

Locally, use the Sail commands in Code quality. Tests now require the PostgreSQL
testing database initialized by Sail and a running Redis service. CI runs the
same Composer/npm scripts directly on the runner with disposable service containers
instead of building the full Sail image. Its database credential is public and
valid only for the ephemeral CI container; no repository or deployment secrets
are required. An application key is generated for each run.

Only package download caches are restored (keyed by lockfiles); vendor and
node_modules are installed fresh. Actions are pinned to commit SHAs. The workflow
uses read-only repository permissions, has a 15-minute timeout, and cancels
superseded runs on the same PR/ref. The Quality and tests status can be required
in branch protection; this workflow does not modify repository protection settings.
