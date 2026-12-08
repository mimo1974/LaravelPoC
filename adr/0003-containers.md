# 0003 Images and compose.yaml

Status: Accepted (2026-12-07)

## Context
No official Laravel 13 image exists. `bitnami/laravel` was last updated 2025-12.

## Decision
App image: `serversideup/php:8.5-fpm-nginx` with Laravel 13 installed inside it (0002), `docker/Dockerfile`. Add missing PHP extensions there (check `sockets`, `bcmath` for RabbitMQ).

| Service | Image | Purpose |
|---------|-------|---------|
| `app` | own | HTTP, internal only (TLS in front, 0009) |
| `worker` | same as `app` | queue consumer, scalable |
| `db` | MariaDB (0004) | data, named volume |
| `mailpit` | `axllent/mailpit` | catches dev mail, UI on 8025 |
| `rabbitmq` | `rabbitmq:4.3-management` | broker, named volume, UI on 15672 |

- Healthchecks on `db` and `rabbitmq`; `app`/`worker` wait for healthy.
- Credentials from a gitignored `.env`.
- DB and broker ports bound to `127.0.0.1` or not published.
- Local development only; production hardening is out of scope.

## Alternatives
- FrankenPHP image: one process, newer setup; no need yet.
- Laravel Sail: dev-only wrapper with its own layout, we want a plain `compose.yaml`.

## Consequences
We maintain a small Dockerfile. `app` and `worker` are always the same version.
