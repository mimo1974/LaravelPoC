# 0002 Laravel installation

Status: Accepted (2026-12-07)

## Context
Requested installer: `curl -fsSL https://laravel.com/install.sh | sh` (installs `laravel` into `~/.laravel/bin` and edits the shell profile). No official Laravel image exists, so Laravel is installed inside the container (requirement). https://laravel.com/for/agents is the setup guide.

## Decision
- Run the installer and `laravel new` (PHP, MariaDB, PHPUnit, npm, Boost) in a container built from the app image (0003), writing to the mounted project directory. Exact flags: check `laravel new --help` first.
- `composer`, `artisan`, `npm` also run in containers, so host PHP is not used.
- Read the Boost-generated `CLAUDE.md`/`AGENTS.md` after creation.

## Deviations from the agents guide (explicit requirements win)
| Guide | Here |
|-------|------|
| React starter kit | Blade (0005) |
| SQLite | MariaDB (0004) |
| `composer run dev` on host | app runs in Docker (0003) |
| (other steps) | kept: `composer global require laravel/cloud-cli`, `cloud skills:install` (on host: developer tooling, not part of the app) |

## Consequences
Host needs only Docker for the app. The dev image stage needs Node/npm.
