# Platypus — Thinkervolt Telegram Ticketing (Detailed Plan)

## Mission
Build a small Laravel (latest) web app for **https://thinkervolt.com** that captures every text message received by a Telegram bot and turns it into a tech ticket that can be reviewed, commented on, and marked as fixed.

This document is the execution plan for this repository. The app branding/UI must match thinkervolt.com (color palette + navbar style).

## Hard constraints (must follow)
- **Work only inside `/svcs/platypus`.** Do not create or modify files in any other project under `/svcs`.
- **Try/test only in containers.** Any runtime verification (PHP, Composer, Artisan, Node, tests, DB, web server) must run via containers (Docker/Compose). Do not rely on host-installed PHP/Node/Composer.
- **Stack:** latest Laravel + Livewire (nice default frontend). Use Breeze (Livewire stack) for auth scaffolding.
- **Inbound source:** Telegram Bot API webhook (chosen over Meta WhatsApp). Inbound-only for v1 (no outbound reply required, but design should not block adding it).
- **Core behavior:** save every received Telegram text message; create a tech ticket for it; allow comment + mark fixed.

## Scope (v1)
### In scope
- Telegram webhook endpoint that receives updates and persists every inbound text message.
- Idempotent message ingestion (safe against Telegram retries/duplicate deliveries).
- Automatic ticket creation from inbound text messages.
- Admin/authenticated UI to list tickets, view ticket + original message/payload, add comments, mark as fixed / reopen.
- Minimal, clean Livewire UI (Tailwind via Breeze) with status filters and search.
- Feature tests covering webhook verification/validation, ingestion, dedupe, ticket creation, and ticket workflow.

### Out of scope (v1)
- Outbound replies to Telegram (optional v2; see "Future").
- Non-text media handling beyond safe storage of payload/type (text is the required path).
- Multi-tenant/org support.
- SLA/assignment/notifications beyond basic status.

## Key product decisions (defaults)
- **One ticket per inbound text message** (default). Rationale: matches "saves every text received..." and guarantees nothing is merged/lost. (Alternative: one ticket per chat/thread; see "Configurable option".)
- **Ticket statuses:** `open` -> `in_progress` -> `fixed` (and allow reopen to `open`).
- **Access:** authenticated users only. First user is seeded/created via normal registration; ticket management requires auth. (Can be tightened to an admin flag later.)
- **Source of truth:** store the raw Telegram update payload JSON for audit/debug.

## Architecture overview
1. Telegram sends an HTTPS POST webhook to our app for each update.
2. `TelegramWebhookController` validates the secret token header, returns `200` quickly, and dispatches processing.
3. `ProcessTelegramUpdate` job (queued; sync ok in dev) parses the update, dedupes by `update_id`, stores a `telegram_messages` row, and creates a `tickets` row.
4. Livewire UI reads tickets/messages/comments and supports comment + status changes.
5. All state in DB (SQLite for local/container simplicity by default; MySQL/Postgres compatible via Laravel config).

## Planned directory/app structure (inside `platypus/`)
```
platypus/
  AGENT.md
  docker-compose.yml              # app + node (and optional queue) for container-only dev/test
  Dockerfile                      # php-fpm/cli image with required extensions
  .env.example                    # includes TELEGRAM_* vars
  (Laravel app root lives here)
  app/
    Http/Controllers/TelegramWebhookController.php
    Jobs/ProcessTelegramUpdate.php
    Models/Ticket.php
    Models/TelegramMessage.php
    Models/TicketComment.php
    Services/Telegram/WebhookProcessor.php
    Livewire/Tickets/Index.php
    Livewire/Tickets/Show.php
  config/services.php             # telegram config block
  database/migrations/*create_tickets_table.php
  database/migrations/*create_telegram_messages_table.php
  database/migrations/*create_ticket_comments_table.php
  resources/views/livewire/tickets/index.blade.php
  resources/views/livewire/tickets/show.blade.php
  routes/api.php                  # POST /api/webhooks/telegram
  routes/web.php                  # ticket UI routes (auth)
  tests/Feature/TelegramWebhookTest.php
  tests/Feature/TicketWorkflowTest.php
```

## Data model (detailed)

### `tickets`
| column | type | notes |
|---|---|---|
| id | bigint pk | |
| source | string, default `telegram` | future-proof (`whatsapp`, `email`) |
| subject | string | e.g. `Telegram from @handle (chat_id)` or first 80 chars |
| description | text | message text |
| status | string, default `open` | `open` / `in_progress` / `fixed` |
| priority | string, default `normal` | `low`/`normal`/`high` (optional use) |
| reporter_chat_id | string, nullable, indexed | Telegram chat id |
| reporter_username | string, nullable | Telegram username (no @) |
| reporter_name | string, nullable | first + last name |
| fixed_at | timestamp, nullable | set when marked fixed |
| fixed_by | foreignId nullable -> users | who fixed it |
| created_at/updated_at | timestamps | |

### `telegram_messages`
| column | type | notes |
|---|---|---|
| id | bigint pk | |
| ticket_id | foreignId nullable -> tickets | linked ticket (set on creation) |
| update_id | bigint, unique | **idempotency key** (Telegram update id) |
| chat_id | string, indexed | |
| message_id | bigint, nullable | Telegram message id |
| from_username | string, nullable | |
| from_name | string, nullable | |
| type | string, default `text` | `text` required; others recorded if present |
| body | text, nullable | text content |
| payload | json | raw update (audit/debug) |
| message_at | timestamp, nullable | from `message.date` (unix) |
| created_at/updated_at | timestamps | |

Indexes/constraints:
- `telegram_messages.update_id` UNIQUE (dedupe).
- `telegram_messages.chat_id` index (lookup/threading).
- `tickets.status`, `tickets.reporter_chat_id` indexes.

### `ticket_comments`
| column | type | notes |
|---|---|---|
| id | bigint pk | |
| ticket_id | foreignId -> tickets cascadeOnDelete | |
| user_id | foreignId nullable -> users nullOnDelete | null = system comment |
| body | text | |
| created_at/updated_at | timestamps | |

### Model relations
- `Ticket hasMany TelegramMessage`, `Ticket hasMany TicketComment`, `Ticket belongsTo fixer (User)`.
- `TelegramMessage belongsTo Ticket`.
- `TicketComment belongsTo Ticket`, `belongsTo User`.

## Telegram API — clear setup & how it works

### How Telegram bot webhooks work (mental model)
- You create a bot via **@BotFather**. You get a **bot token** that authenticates all Bot API calls.
- You tell Telegram "send updates to this HTTPS URL" via `setWebhook`. After that, whenever someone messages your bot, Telegram POSTs a JSON Update to your URL.
- Your endpoint must answer HTTP 200 quickly. If it fails, Telegram retries — so ingestion MUST be idempotent.
- A user must **/start** the bot before they can private-message it. Messages to the bot (private chats) are delivered as updates.

### Step-by-step: make it work
1. **Create the bot**
   - In Telegram, open `@BotFather`.
   - Send `/newbot`, follow prompts (name, then username ending in `bot`).
   - Copy the bot token (format like `123456789:AA...`). Treat as a secret.

2. **Configure the app env** (`.env` / `.env.example`)
   - `TELEGRAM_BOT_TOKEN=` (the token from BotFather)
   - `TELEGRAM_WEBHOOK_SECRET=` (a long random string you invent, e.g. 32+ chars)
   - `TELEGRAM_TICKET_MODE=per_message` (default; or `per_chat` if you later want threading)
   - Map in `config/services.php`:
     - `telegram.bot_token => env('TELEGRAM_BOT_TOKEN')`
     - `telegram.webhook_secret => env('TELEGRAM_WEBHOOK_SECRET')`
     - `telegram.ticket_mode => env('TELEGRAM_TICKET_MODE', 'per_message')`

3. **Expose a public HTTPS URL** (Telegram cannot reach localhost)
   - Production: `https://your-domain.com/api/webhooks/telegram` (valid TLS cert required).
   - Local/container dev: run the app, then expose it with a tunnel, e.g. `ngrok http 8080` -> use the printed `https://<id>.ngrok-free.app/api/webhooks/telegram`.
   - The webhook path in this app: `POST /api/webhooks/telegram` (defined in `routes/api.php` to avoid CSRF).

4. **Register the webhook with Telegram** (run once per environment; use curl)
   ```bash
   curl -sS -X POST "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/setWebhook" \
     -d "url=https://YOUR_DOMAIN/api/webhooks/telegram" \
     -d "secret_token=${TELEGRAM_WEBHOOK_SECRET}" \
     -d 'allowed_updates=["message"]' \
     -d "drop_pending_updates=true"
   ```
   - `secret_token`: Telegram will send it back as header `X-Telegram-Bot-Api-Secret-Token` on every request; we verify it.
   - `allowed_updates=["message"]` limits noise to messages (the ones we care about).
   - `drop_pending_updates=true` is useful on first setup to avoid a flood of old messages (omit if you want to drain backlog).

5. **Verify webhook is set**
   ```bash
   curl -sS "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/getWebhookInfo"
   ```
   Confirm: `url` is correct, `has_custom_certificate` false (for normal certs), `pending_update_count` is sane, and `last_error_message` is empty.

6. **Test end-to-end**
   - Open your bot in Telegram and press **Start** (sends `/start`).
   - Send a plain text message, e.g. "printer is broken".
   - Confirm the webhook returned 200 (ngrok inspector / app logs) and a row exists in `telegram_messages` and `tickets`.
   - Send the same message again is a NEW message (new update_id) -> new ticket (per_message mode). Re-delivery of same update_id -> ignored (dedupe).

7. **Remove webhook (if needed)**
   ```bash
   curl -sS -X POST "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/deleteWebhook"
   ```

### Inbound update payload (reference)
Text message update (the case we must handle):
```json
{
  "update_id": 100000001,
  "message": {
    "message_id": 42,
    "from": {"id": 11111111, "is_bot": false, "first_name": "Jane", "last_name": "Doe", "username": "jane", "language_code": "en"},
    "chat": {"id": 11111111, "first_name": "Jane", "last_name": "Doe", "username": "jane", "type": "private"},
    "date": 1710000000,
    "text": "Printer is down on 3rd floor"
  }
}
```
Notes:
- `update_id` is the dedupe key (unique per bot). Store it with a UNIQUE constraint and ignore duplicates.
- `message.text` holds the text for normal messages. Commands like `/start` also arrive as text — v1 will store them like any other text (so nothing is lost); optionally filter commands later.
- Other update shapes exist (edited_message, channel_post, callback_query, etc.). We only subscribe to `message` and only create tickets for updates containing `message.text`; we still return 200 for anything else.
- `chat.id` is the stable identifier for the conversation/user (use as `reporter_chat_id`). For private chats it equals `from.id`.

### Webhook security (must implement)
- Require and validate header `X-Telegram-Bot-Api-Secret-Token` equals `config('services.telegram.webhook_secret')`. Reject with 403 if missing/wrong.
- Route is under `api` middleware (no CSRF). Keep it POST-only.
- Do not log the bot token. Log update_id and a safe summary on errors.
- Return 200 even on handled/ignored updates to prevent pointless retries; return 200 after enqueueing work (do heavy work in job). Only 403 on bad secret.

## Application behavior (detailed)

### Ingestion flow (`WebhookProcessor`)
1. Validate secret (controller) -> dispatch `ProcessTelegramUpdate($payload)` -> return `200 {"ok":true}`.
2. Job/processor:
   - Extract `update_id`; if missing/invalid -> log & exit.
   - `TelegramMessage::firstOrCreate(['update_id' => $update_id], [...])` (or insert-ignore) for atomic dedupe. If it already existed -> exit (no duplicate ticket).
   - If no `message.text` -> store message row with `type=non_text`/body null, no ticket, exit.
   - Build ticket fields: subject = `Telegram: <first 80 chars of text>`; description = full text; reporter_* from chat/from.
   - Create `Ticket` and link `telegram_message.ticket_id` in a DB transaction.
   - (per_chat mode, future toggle): find latest non-fixed ticket for `reporter_chat_id` and attach message instead of creating a new ticket; create new if none.
3. Any exception: log with `update_id` + stack; let job retry (idempotent because of unique `update_id`).

### Ticket UI (Livewire, auth required)
- **Tickets/Index** (`/tickets`): paginated table/list of tickets (newest first) showing id, subject, reporter, status badge, created_at. Filters: status (all/open/in_progress/fixed), text search (subject/description/reporter). Click -> detail.
- **Tickets/Show** (`/tickets/{ticket}`): 
  - header: subject, status badge, reporter (name/username/chat_id), created_at, fixed_at/by.
  - message panel: body text + metadata (message_at, message_id, chat_id) + collapsible raw payload JSON.
  - status actions: `Start` (-> in_progress), `Mark fixed` (-> fixed, sets fixed_at/fixed_by=current user), `Reopen` (-> open, clears fixed_at/fixed_by) as appropriate.
  - comments thread (newest-last or newest-first, consistent): list + add-comment form (textarea, submit). Validates non-empty.
- Navigation: link to Tickets in authenticated layout.

### Routes
- `POST /api/webhooks/telegram` -> `TelegramWebhookController@receive` (name `webhooks.telegram`).
- `GET /tickets` -> Tickets\Index (auth middleware).
- `GET /tickets/{ticket}` -> Tickets\Show (auth middleware).
- `GET /` redirect to `/tickets` (or Breeze dashboard linking to tickets).

## Container-only dev & test strategy
All commands run via Docker/Compose from inside `platypus/`. No host PHP/Node required.

Planned containers (`docker-compose.yml`):
- `app`: PHP 8.3+ CLI/FPM image (composer installed) with extensions `pdo_sqlite`, `mbstring`, `pcntl`, `bcmath`, `intl`, `zip`; working dir `/var/www/html`; mounts project.
- `web`: nginx or `php artisan serve` via app container; exposes port (e.g. 8080) for ngrok tunnel.
- `node`: node:20 image for asset build (`npm install && npm run build`) mounting project.
- DB: SQLite file in `database/` (simplest, no extra container). Volume-mounted so it persists.

Expected commands (examples, to be finalized in README/compose):
- Build/start: `docker compose up -d --build`
- Install deps: `docker compose exec app composer install`
- App setup: `docker compose exec app php artisan key:generate && php artisan migrate`
- Frontend: `docker compose run --rm node npm install && docker compose run --rm node npm run build`
- Tests: `docker compose exec app php artisan test`
- Lint (if pint installed): `docker compose exec app ./vendor/bin/pint --test`
- Queue (if not sync): `docker compose exec app php artisan queue:work`
- Set webhook (from host or a container with curl): use the curl command above with the public ngrok URL.

Local webhook testing flow (containerized):
1. `docker compose up -d --build`
2. `ngrok http 8080` (ngrok runs on host as a tunnel tool; it only forwards to the exposed container port — acceptable infra; alternatively run ngrok container). The app itself runs in container.
3. Register webhook with the ngrok https URL.
4. Send Telegram message -> confirm ticket in UI / DB.

## Implementation steps (execution order)
1. **Scaffold** Laravel latest into `platypus/` (via composer container) + Breeze Livewire stack; install deps; build assets via node container.
2. **Dockerize**: add `Dockerfile`, `docker-compose.yml`, `.env.example` with TELEGRAM_* and DB defaults (sqlite).
3. **Config**: add `services.telegram` config block; ensure `api` routes loaded; confirm no CSRF on api.
4. **Migrations & models**: `tickets`, `telegram_messages`, `ticket_comments` with constraints/indexes/relations.
5. **Ingestion**: `WebhookProcessor` service + `ProcessTelegramUpdate` job + `TelegramWebhookController` (secret check, 200-fast, dispatch); route `POST /api/webhooks/telegram`.
6. **UI**: Livewire `Tickets/Index` and `Tickets/Show` + views; routes under `auth`; nav link; status + comment actions.
7. **Tests**: feature tests for (a) valid text update creates message+ticket, (b) duplicate update_id does not create duplicate, (c) bad/missing secret -> 403, (d) non-text update -> 200 no ticket, (e) comment added, (f) mark fixed sets status/fixed_at/fixed_by and reopen clears them.
8. **Polish**: README with exact setup/webhook commands, `.env.example`, seed/demo notes, run pint/tests in container.

## Security & reliability notes
- Verify `X-Telegram-Bot-Api-Secret-Token` on every webhook request.
- Unique `update_id` for idempotency; wrap create in transaction.
- Never expose bot token to client/logs; keep secrets in env only.
- Return 200 quickly; process in queue to avoid Telegram retries/timeouts.
- Validate/sanitize display (Blade escapes by default) — never render raw payload as HTML.
- Rate/abuse: Telegram only sends bot updates, but still guard with secret + basic size limits.

## Acceptance criteria (definition of done)
- [ ] All work resides under `/svcs/platypus`; no other project modified.
- [ ] App runs via containers; tests run via container command.
- [ ] Setting webhook per README results in Telegram messages reaching the endpoint (verified by getWebhookInfo + real message).
- [ ] Every received text message is stored in `telegram_messages` with raw payload.
- [ ] A ticket is created per inbound text message (default mode) and visible in UI.
- [ ] Duplicate Telegram update delivery does not create duplicate message/ticket.
- [ ] User can add a comment to a ticket and mark it fixed / reopen it; fixed metadata recorded.
- [ ] Feature tests pass in container.
- [ ] `.env.example` documents all required TELEGRAM_* variables and setup steps are in README.

## Future (v2, not built now)
- Outbound reply from ticket to Telegram chat (`sendMessage` API) with audit log.
- Per-chat ticket threading mode (`TELEGRAM_TICKET_MODE=per_chat`).
- Handle media/captions/attachments.
- Admin roles, assignment, SLAs, notifications.
- WhatsApp provider adapter (same Ticket model, different message table/webhook) if needed later.

## Brand / UI style (must match thinkervolt.com — `handcrafted` branch)
Source reference: `/svcs/thinkervolt.com` branch `handcrafted` (read-only reference; do not copy the whole project). Use `handcrafted` only.

### Visual identity
- **Brand:** Thinkervolt — "Business Web Applications" / ticketing for thinkervolt.com.
- **Logos (copied into `docs/brand/`):** `docs/brand/dark-blue.svg` (primary, for light bg/navbar), `docs/brand/flash-white.svg` (for dark footer/bg), `docs/brand/favicon.svg`.
- **Fonts:** `rubik-regular` for UI/nav/body, `bebas-neue` for display headings, `roboto-serif` for serif accents (see `docs/brand/handcraft.css`). Fallback sans: Arial/Helvetica/sans-serif.
- **Feel:** handcrafted, clean, white content surfaces, bold navy/orange accents, playful "comic" buttons, dark-navy footer.

### Color palette (from `handcrafted` `public/thinkervolt/css/handcraft.css`)
- `dark-blue` / primary dark: `#0A1128` (navbar text, dark surfaces/footer bg, borders/shadows)
- `blue`: `#001F54` (primary text/links, primary buttons)
- `orange` (accent): `#FCA311` (hover/active accent, CTA highlight)
- `sky-blue`: `#5CC8FF` (secondary accent)
- `flash-white`: `#EEF0F2` (light text on dark, light button bg)
- Neutrals: white `#FFFFFF` content background.
- Status mapping (ticket UI): `open` = blue `#001F54`, `in_progress` = orange `#FCA311` (or sky-blue), `fixed` = green `#198754`/success (keep readable) — align accents with this palette.

### Navbar (match handcrafted `components/navbar.blade.php`)
- Markup/style: `navbar navbar-expand-lg navbar-light px-4 px-md-2 py-4 rubik-regular` on white background (Bootstrap 5).
- Brand: `thinkervolt/brand/dark-blue.svg` (class `brand-logo`, ~180x40) linking home.
- Nav links: `nav-link` in `#001F54`, hover `#FCA311`; active/current route rendered bold (`fw-bolder`). Centered menu (`mx-auto`), right-side icon links (GitHub, mail) using fontawesome.
- Toggler: custom animated 3-bar hamburger (borderless) that morphs to X when open; collapse target `#navbar-menu`.
- Ticket-app adaptation: Brand + `Tickets` (+ Login/Register or user menu when authed), same navbar classes/colors/typography.

### Layout / component styling (match handcrafted)
- Page: white content background, `rubik-regular` base font; headings may use `bebas-neue`.
- Buttons: "comic" style (`.btn-comic`) — 1px/2px dark border/shadow (`#0A1128`), offset on active. Variants: `btn-blue` (bg `#001F54` hover orange), `btn-orange` (bg `#FCA311`), `btn-flash-white`, `btn-dark-blue`, `btn-sky-blue`.
- Links: `.blue-link` (`#001F54`, hover `#FCA311` underline) and `.flash-white-link` on dark.
- Footer: `bg-dark-blue` (`#0A1128`), flash-white logo/text, rubik font, links to pages + legal + copyright.
- Cards/forms: clean white with light borders; use palette for focus/primary actions (no default Breeze indigo).

### Implementation note
- When scaffolding Breeze (Livewire), replace default indigo with the handcrafted palette above and rebuild the navbar/footer to match handcrafted structure/classes (Bootstrap 5 / Tailwind utilities mapped to these colors — pick one CSS stack and stay consistent; prefer Tailwind + custom theme colors matching this palette for a Laravel+Livewire build, but reproduce the same look).
- Copy `docs/brand/dark-blue.svg`, `flash-white.svg`, `favicon.svg` into `public/thinkervolt/brand/` during app setup and reference them.
- Reference `docs/brand/handcraft.css` for exact color/component values.
