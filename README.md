# Platypus

Laravel + Livewire app that receives Telegram bot messages, saves every inbound text message, and creates tech tickets that can be commented on and marked as fixed.

## What it does
- `POST /api/webhooks/telegram` receives Telegram updates (secret-token verified).
- Every inbound text message is stored in `telegram_messages` (raw payload kept) and creates a `tickets` row.
- Duplicate Telegram deliveries are ignored by unique `update_id`.
- Authenticated UI (`/tickets`) lets you review tickets, add comments, and mark status: `open` / `in_progress` / `fixed`.

## Stack
- Laravel (latest) + Livewire + Breeze (Livewire auth scaffolding)
- SQLite by default
- Docker Compose for local runtime (single container, no host PHP/Node required)

## Run (development, one container)
From `/svcs/platypus`:

```bash
cp .env.example .env            # first time only, then set APP_KEY
docker compose up --build       # builds the image and starts the single `app` container
```

App: http://localhost:8080. Code is bind-mounted, so PHP/Blade changes apply immediately.
Frontend assets are compiled during the image build; after changing CSS/JS, run `docker compose up --build` again.

Generate a key if `APP_KEY` is empty:
```bash
docker compose run --rm app php artisan key:generate
```

## Production (Google Cloud Run)
The `production` target of the `Dockerfile` is a self-contained image: FrankenPHP serves Laravel on `$PORT` (default 8080), dependencies are installed with `--no-dev`, assets are prebuilt, and config/routes/views are cached at start.

```bash
docker build --target production -t platypus .
```

Set these as Cloud Run environment variables or secrets (do not bake `.env` into the image):
- `APP_KEY` (required), `APP_URL` (your Cloud Run URL)
- `TELEGRAM_BOT_TOKEN`, `TELEGRAM_WEBHOOK_SECRET`, and the other `TELEGRAM_*` values

Notes:
- The database is SQLite inside the container (`/app/database/database.sqlite`). Cloud Run's filesystem is ephemeral, so data is lost when an instance restarts. For durable data, switch to Cloud SQL (MySQL/Postgres) by changing the `DB_*` variables, and run the service with `--max-instances=1` while using SQLite.
- Migrations run automatically at container start (`docker/entrypoint.sh`).

## Telegram setup (required to receive messages)
1. Create a bot with `@BotFather` (`/newbot`) and copy the bot token.
2. Set env values in `.env`:
   - `TELEGRAM_BOT_TOKEN=...`
   - `TELEGRAM_WEBHOOK_SECRET=...` (long random string you choose)
3. Expose the app over HTTPS (Telegram requires HTTPS). For local dev:
   - `ngrok http 8080`
4. Register webhook:
```bash
curl -sS -X POST "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/setWebhook" \
  -d "url=https://YOUR_DOMAIN/api/webhooks/telegram" \
  -d "secret_token=${TELEGRAM_WEBHOOK_SECRET}" \
  -d 'allowed_updates=["message"]'
```

Auto-reply (optional): set `TELEGRAM_AUTO_REPLY=true` and customize `TELEGRAM_AUTO_REPLY_MESSAGE` in `.env`. The bot will reply once per new incoming message (duplicates ignored).
5. Verify:
```bash
curl -sS "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/getWebhookInfo"
```
6. Open the bot in Telegram, press Start, send a text message. A ticket should appear in `/tickets`.

## Tests
```bash
docker compose run --rm app php artisan test
```

## Notes
- Webhook is idempotent on Telegram `update_id`.
- Inbound-only by design (no outbound Telegram replies yet).
- Branding follows Thinkervolt handcrafted style (`docs/brand` / `public/thinkervolt`).
