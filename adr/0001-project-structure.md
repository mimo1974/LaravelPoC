# 0001 Project structure

Status: Accepted (2026-12-07)

## Context
One Laravel app, several containers. Stub files that blocked `laravel new` were removed (2026-12-07).

## Decision
One monolith: "API" and Blade frontend are the same app (assumption). `routes/web.php` now; `routes/api.php` only when an API client exists.

```
LPoc/
├── adr/
├── compose.yaml
├── docker/          # Dockerfile
└── (Laravel app: app/, routes/, resources/, tests/, ...)
```

App at repo root: scaffold into a temp directory, move it here. Standard Laravel layout, no path mapping.

## Alternative
App in `src/`: cleaner split from infrastructure, but every artisan/composer/IDE path gets a prefix.

## Consequences
One codebase and one image. A separate frontend later needs a real API and token auth.
