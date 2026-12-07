# Architecture Decision Records

Status of all: **Accepted** (2026-12-07).

| ADR | Topic |
|-----|-------|
| [0001](0001-project-structure.md) | Project structure |
| [0002](0002-bootstrap.md) | Laravel installation |
| [0003](0003-containers.md) | Images and `compose.yaml` |
| [0004](0004-database.md) | Database |
| [0005](0005-frontend.md) | Frontend |
| [0006](0006-authentication.md) | OAuth2 login |
| [0007](0007-async-messaging.md) | RabbitMQ and workers |
| [0008](0008-sessions-cache.md) | Sessions, cache, Redis |
| [0009](0009-local-https.md) | Local HTTPS (Caddy) |

Implementation order: 0002 → 0003/0004 → 0005/0006 → 0007.

