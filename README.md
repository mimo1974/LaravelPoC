# LPoc

Laravel 13, OAuth2 login (Google, GitHub, Facebook), welcome mail via RabbitMQ worker. Decisions: [adr/](adr/README.md).

## Start

```sh
cp .env.example .env   # set DB_PASSWORD and RABBITMQ_PASSWORD
docker compose build
docker compose run --rm app sh -c 'composer install && npm install --ignore-scripts && npm run build && php artisan key:generate'
docker compose up -d
docker compose exec app php artisan migrate
```

| URL | What |
|-----|------|
| http://localhost:8000 | app |
| http://localhost:8025 | Mailpit (dev mail) |
| http://localhost:15672 | RabbitMQ UI |

## OAuth apps

Register one per provider; put ID and secret into `.env` (`GOOGLE_*`, `GITHUB_*`, `FACEBOOK_*`).
Redirect URI: `http://localhost:8000/auth/{google|github|facebook}/callback`.

## Daily

- Tests: `docker compose exec app php artisan test`
- After code changes: `docker compose restart worker`
- Assets: `docker compose exec app npm run build`
