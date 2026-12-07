# 0004 Database

Status: Accepted (2026-12-07)

## Context
A separate MySQL/MariaDB container is required.

## Decision
`mariadb:12.3` (current LTS) in its own container, tag pinned (no `latest`, no RC). `DB_CONNECTION=mariadb`, dedicated app user (not root). Schema via migrations only.

Tests run against a MariaDB test database, not Laravel's default in-memory SQLite, to avoid dialect differences. (Own proposal, not a requirement.)

## Alternative
MySQL: equally supported; MariaDB is fully open source.

## Consequences
Running tests needs the `db` container, a test database and a grant for it.
