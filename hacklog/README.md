# Hacklog

Project management tool built with Laravel 12, Bootstrap 5, HTMX, and SQLite.

## Features

- **Kanban Board** — drag-and-drop task cards across customizable columns
- **Projects & Phases** — projects contain phases; tasks belong to a phase (optional) and a column
- **Task Tracking** — status (planned/active/completed), start/due dates, multi-assignee, comments (Trix rich text), position ordering
- **Activity Log** — per-task activity history and an org-wide admin activity log with date/project/user/type filters
- **Schedule View** — tasks by due date, per-project and org-wide, filterable by assignee
- **Timeline View** — Gantt-style weekly view per-project and org-wide
- **Resources** — links and notes attached to a project
- **Project Sharing** — share projects with specific users
- **User Management** — admin-only; create/edit/deactivate users, LDAP lookup.

## Stack

| Layer | Technology |
|-------|------------|
| Backend | Laravel 12 (PHP 8.2+) |
| Frontend | Blade templates, Bootstrap 5 (CSS only, no JS bundle) |
| Interactivity | HTMX for inline updates; vanilla JS for drag-and-drop |
| Database | SQLite |
| Rich Text | Trix editor |
| Auth | Microsoft Entra ID (NetID) via Socialite OIDC, with masquerade mode for local dev |
| Directory | LDAP via `directorytree/ldaprecord-laravel` for user lookups |

## Authentication

Entra-based single sign-on via Socialite (`socialiteproviders/openidconnect`). Local email/password remains available when `AUTH_DRIVER=local`. Entra flow:

1. User visits `/login` → clicks NetID login → `/entra/redirect`
2. Entra returns claims → app resolves NetID and checks for matching active local user
3. If authorized (or auto-create is enabled), Laravel session is created

Access and permissions stay local: `users.netid`, `active`, roles (`admin`/`team`/`client`), and project sharing rules are unchanged.

Set `ENTRA_MASQUERADE=<netid>` in `.env` to bypass Entra during local development.

## Roles

Two roles: **admin** and **user**. Enforced via middleware. Admins get access to user management, bulk task operations, and the activity log.

## Data Model

- **Project** → has many Phases, Columns, Resources, Shares
- **Phase** → has many Tasks (optional grouping)
- **Column** → has many Tasks (board workflow)
- **Task** → belongs to Project + Column, optionally to Phase; has many Assignees (users), Comments, Activities
- **TaskActivity** / **ProjectActivity** — append-only logs of changes (status, assignee, column, phase, due date, etc.)

## Getting Started

Requires PHP 8.2+, Composer, Node.js, and SQLite.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install && npm run build
```

Run the dev environment (server + queue + logs + Vite):

```bash
composer dev
```

Or just the server:

```bash
php artisan serve
```

## Local Ollama Configuration (Phase 1)

Hacklog can send a prompt to a locally hosted Ollama server and display the response in the app.

Add these values to your `.env` file:

```bash
OLLAMA_BASE_URL=http://127.0.0.1:11434
OLLAMA_MODEL=gemma4
OLLAMA_TIMEOUT_SECONDS=30
OLLAMA_CONNECT_TIMEOUT_SECONDS=5
OLLAMA_GENERATE_PATH=/api/generate
OLLAMA_CHAT_PATH=/api/chat
OLLAMA_MAX_TOOL_ROUNDS=4
```

Then ensure Ollama is running locally and the selected model is available.

Phase 1 UI path after login:

- Open `/ollama` (AI Test)
- Enter a prompt
- Submit to see the model response rendered in Hacklog

## License

MIT
