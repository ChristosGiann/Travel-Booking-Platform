# VS Code and WSL development

Use Windows VS Code as the editor, connected to Ubuntu 24.04 through WSL 2.
Keep the checkout in the Linux filesystem, not under /mnt/c or /mnt/d.
Run project commands in Ubuntu or the VS Code **WSL integrated terminal**.

## Prerequisites

- Ubuntu 24.04 running under WSL 2.
- Docker Desktop running with its WSL 2 engine and integration enabled for Ubuntu-24.04.
- Windows VS Code with Microsoft's **WSL** extension (`ms-vscode-remote.remote-wsl`).
- Git in Ubuntu. PHP, Composer, Node and npm commands run through Laravel Sail.

References: [VS Code WSL guide](https://code.visualstudio.com/docs/remote/wsl)
and [Docker Desktop WSL integration](https://docs.docker.com/desktop/features/wsl/).

## Open the existing checkout

From an Ubuntu terminal:

```bash
cd /home/joker/projects/travel-booking-platform
code .
```

The absolute path above is the verified maintainer checkout; another developer
should use their own Linux home directory. If starting from Windows, enter
`wsl -d Ubuntu-24.04` first.

Check the remote indicator in VS Code: it should identify **WSL: Ubuntu-24.04**.
If the folder opened as a Windows/UNC workspace, use the Command Palette's
**WSL: Reopen Folder in WSL** command. Open **Terminal → New Terminal** and verify:

```bash
pwd
uname -r
docker version
docker compose version
```

For the maintainer checkout, `pwd` should be
`/home/joker/projects/travel-booking-platform`, and the kernel should identify WSL.
The terminal must be a Linux shell, not Windows PowerShell.

## Daily workflow

After the initial dependency/environment setup described in the [README](../README.md):

```bash
./vendor/bin/sail up -d
./vendor/bin/sail ps
./vendor/bin/sail npm run dev
```

Leave Vite running in that terminal. Use a second WSL terminal for checks:

```bash
./vendor/bin/sail composer check
./vendor/bin/sail composer test
./vendor/bin/sail npm run check
./vendor/bin/sail npm run build
curl --fail http://localhost/health/ready
```

Open [the application](http://localhost), not port 5173, in your Windows browser.
Vite serves development assets on port 5173. PostgreSQL and Redis readiness should
both report `ok`. Before checking production assets, stop Vite with Ctrl+C.

When finished, stop Vite and run `./vendor/bin/sail stop`. To remove containers
while preserving database volumes, use `./vendor/bin/sail down`.
Do not add `-v` unless intentionally deleting local database data.

## Troubleshooting

- **Docker unavailable in Ubuntu:** start Docker Desktop and check its Ubuntu-24.04
  integration. Do not work around this by running project npm/Composer commands
  on Windows.
- **Missing vendor/bin/sail:** complete the fresh-clone dependency bootstrap in the
  README. Do not create a new Laravel application over this repository.
- **Windows Node/native package errors:** install dependencies with
  `./vendor/bin/sail npm ci` in WSL. Do not share installed dependencies between
  Windows Node and Sail.
- **Port already in use:** inspect `./vendor/bin/sail ps` and the README port
  settings before changing anything. Keep personal port overrides in ignored .env.
- **Editor configuration:** no tracked VS Code settings or extensions file is
  required. Existing .editorconfig and quality commands define repository style.
  Personal .vscode settings are ignored; do not commit machine-specific paths.

## Verification record

Verified on 2026-11-28 against the existing checkout:

- VS Code 1.145.2 and Microsoft WSL extension 1.104.7 were already installed.
- `code .` ran successfully from Ubuntu; VS Code's remote server and integrated
  Bash shells were running in WSL.
- Both inspected integrated terminals had the project directory as their cwd.
  An existing terminal was running `sail npm run dev` through the installed Sail script.
- Docker Engine 29.6.2 was accessible from Ubuntu. Laravel, PostgreSQL, Redis and
  Mailpit containers were running; PostgreSQL/Redis/Mailpit were healthy.
- The application returned HTTP 200 at localhost; readiness returned PostgreSQL
  and Redis `ok`.
- Sail PHP quality checks, 10 Laravel tests (42 assertions), frontend quality
  checks and the production build passed.

These are observed versions, not exact version pins for developers. No Windows,
Docker Desktop, WSL, shell-profile or VS Code settings were changed.
