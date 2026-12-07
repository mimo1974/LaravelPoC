# 0007 RabbitMQ and workers

Status: Accepted (2026-12-07)

## Decision
- Laravel queued jobs over RabbitMQ via `vladimir-yuldashev/laravel-queue-rabbitmq` (v15, supports Laravel 13). `QUEUE_CONNECTION=rabbitmq`.
- `worker` service: `php artisan queue:work rabbitmq`, with `--tries`, backoff, timeout. Scale: `docker compose up --scale worker=3`.
- Failed jobs stored in MariaDB (`failed_jobs`).
- Jobs idempotent (delivery is at-least-once), dispatched after DB commit.

## Registration email
First message: registration email, a queued notification (`ShouldQueue`) sent once, when the first OAuth login creates the user.

- No email from the provider: no mail, log it.
- Dev SMTP is Mailpit (0003). A real mail provider is chosen before production.

## Alternatives
Database or Redis queue: simpler, but RabbitMQ is required. Raw AMQP consumers: only needed if non-Laravel services exchange messages.

## Consequences
One more service to run. Workers must be restarted after code changes.
