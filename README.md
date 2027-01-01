# Thinkervolt Tickets (Platypus)

Laravel + Livewire app that receives Telegram bot messages, saves every inbound text message, and creates tech tickets that can be commented on and marked as fixed.

## What it does
- `POST /api/webhooks/telegram` receives Telegram updates (secret-token verified).
- Every inbound text message is stored in `telegram_messages` (raw payload kept) and creates a `tickets` row.
- Duplicate Telegram deliveries are ignored by unique `update_id`.
- Authenticated UI (`/tickets`) lets you review tickets, add comments, and mark status: `open` / `in_progress` / `fixed`.

## Stack
- Laravel (latest) + Livewire + Breeze (Livewire auth scaffolding)
- SQLite by default
- Docker Compose for local runtime (no host PHP/Node required)

## Run (containers only)
From `/svcs/platypus`:

```bash
docker compose build
docker compose run --rm app composer install
cp .env.example .env   # if .env not present
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate
docker compose run --rm node sh -c "npm install && npm run build"
docker compose up -d
```

App: http://localhost:8080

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
