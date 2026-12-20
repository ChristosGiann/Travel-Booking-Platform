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
/api prefix. Sanctum supplies the SPA cookie flow; protected session routes use web authentication
and Laravel's auth.session middleware. Bearer token fallback is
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
and incorrect passwords are identical. The React account screen handles registration, sign-in and sign-out.

Tests use PostgreSQL and exercise real CSRF token validation, encrypted cookie
transport, safe resources, password hashing, session rotation/logout, invalid
inputs, guest protection, injection attempts and throttling.

## Password recovery

POST /api/forgot-password accepts email and returns the same 200 message for known,
unknown and broker-throttled addresses. Both recovery endpoints share an IP limit
of 5 requests per minute (429). The broker allows one email per account per 60 seconds.

POST /api/reset-password accepts email, token, password and password_confirmation.
It returns 200 on success or 422 for invalid, expired or consumed tokens. Password
rules match registration. Tokens are hashed in PostgreSQL, expire after 60 minutes
and are deleted after use. Passwords are hashed and remember tokens rotate.
Login/registration snapshot the password hash; auth.session rejects old sessions
after a reset, including other browsers. Reset invalidates the requesting session
and does not sign the user in.

Notifications explicitly use SMTP, never log or log-fallback delivery. Configure
MAIL_HOST=mailpit, MAIL_PORT=1025 locally (README); configure authenticated SMTP
and HTTPS APP_URL in production. Delivery is synchronous. Protect Mailpit access:
development reset links are sensitive. Never paste tokens into logs or reports.

Links use trusted APP_URL, with reset_token and email query parameters. No React
reset form is included yet: the shell does not consume these parameters. Until UI
work is implemented, use the token from Mailpit in a CSRF-protected POST to the reset
endpoint. Future UI must promptly remove sensitive query parameters.

Tests fake notifications and cover hashed token storage, generic responses,
throttling, single use, expiry, wrong-account tokens, weak-password validation,
remember-token rotation and stale-session rejection.

## Browser verification

Open /account in the Laravel-served SPA at APP_URL (rather than the Vite asset server).
Create an account, reload and verify that the account name is still visible.
Sign out, try a wrong password and confirm a validation message, then sign in
with the correct password. Try a duplicate email in the registration form.
Inspect Network to confirm the CSRF-cookie request precedes each mutation and
that /api/me returns 401 when signed out. The session remains server-authoritative.
