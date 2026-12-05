# First-party SPA authentication

The React shell is served by Laravel, so API requests use the same origin even
when Vite supplies assets. No separate frontend deployment or permissive CORS
configuration is introduced.

1. GET /sanctum/csrf-cookie with credentials included.
2. Read and URL-decode the XSRF-TOKEN cookie; send it as X-XSRF-TOKEN on mutations.
3. POST /api/register (name, email, password, password_confirmation) or
   /api/login (email, password), with Accept: application/json and credentials.
4. GET /api/me returns the current safe user resource.
5. POST /api/logout invalidates the session and rotates the CSRF token.

Use fetch with credentials: 'include'; unlike Axios, fetch does not automatically
copy the XSRF cookie into the header. Obtain a fresh CSRF cookie after session
rotation or a 419 response. Never put bearer tokens in localStorage/sessionStorage.

Registration returns 201 and login/me return 200 with data.id, data.name and
data.email. Logout returns 200 with a message. Guest protection returns JSON 401,
validation/credentials failures 422 with message/errors, CSRF failures 419, and
rate limiting 429. Passwords require 12 characters and at most 72 bytes for bcrypt.
Emails are normalized to lowercase. Public registration cannot set privileges.

All authentication routes use Laravel's web/session/CSRF middleware despite their
/api prefix. Sanctum authenticates the web session; bearer token fallback is
disabled and no personal-access-token endpoints/tables are introduced.
statefulApi is enabled for later API routes. The existing User model remains in
app/Models; Identity delivery classes own validation/resources/controllers.

Session cookies are HTTP-only and SameSite=Lax. Secure cookies default on in
production; use HTTPS and SESSION_SECURE_COOKIE=true there. Keep local HTTP
development cookies non-secure. Do not mix localhost and 127.0.0.1 in the browser.
For future separately hosted first-party clients, explicitly configure trusted
origins/stateful domains and credentialed CORS; no wildcard policy is provided.

Login is limited by normalized email/IP (5 per minute) and IP (30 per minute);
registration is limited to 10 per minute per IP. Error messages for unknown users
and incorrect passwords are identical. Frontend screens and password recovery
are separate issues.

Tests use PostgreSQL and exercise real CSRF token validation, encrypted cookie
transport, safe resources, password hashing, session rotation/logout, invalid
inputs, guest protection, injection attempts and throttling.
