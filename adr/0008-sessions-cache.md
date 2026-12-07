# 0008 Sessions, cache, Redis

Status: Accepted (2026-12-07)

## Decision
No Redis. Sessions and cache use Laravel's `database` driver in MariaDB. Works with several app containers sharing that DB.

## Add Redis when
- session/cache queries measurably load the DB, or
- high-volume rate limiting or locking is needed, or
- Horizon is wanted (needs a Redis queue, so would not cover RabbitMQ anyway).

Switching is configuration plus one compose service; users get logged out once.

## Consequences
Fewer services; session and cache traffic hits MariaDB.
