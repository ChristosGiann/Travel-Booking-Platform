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
