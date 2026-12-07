# Social Login App Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Dockerized Laravel 13 app: Blade landing page, OAuth2 login (Google, GitHub, Facebook), registration email sent by a RabbitMQ worker.

**Architecture:** One Laravel monolith in a bind-mounted container; `worker` runs the same image. MariaDB, RabbitMQ, Mailpit beside it.

**Tech Stack:** PHP 8.5, Laravel 13, Socialite 5, vladimir-yuldashev/laravel-queue-rabbitmq 15, PHPUnit, Blade, Vite.

**Spec:** `adr/` (README + 0001-0008)

## Global Constraints
- Images: `serversideup/php:8.5-fpm-nginx`, `mariadb:12.3`, `rabbitmq:4.3-management`, `axllent/mailpit` (pin the current tag).
- PHP, Composer, npm, artisan run in containers only.
- `declare(strict_types=1);` in new PHP files; lint with `php -l`.
- Providers: exactly `google`, `github`, `facebook`. No passwords, no account linking, no stored provider tokens. No Redis.
- Never print or commit `.env`.
- Commit steps apply only if the project is a git repo with the user's OK.

## Review Focus
1. User cancels at the provider (`?error=access_denied`): landing page with message, not 500. (Task 4)
2. Stale/forged `state`: same. (Task 4)
3. Provider returns no name: use nickname, else "User". (Task 4)
4. Same callback twice: one user, one mail. (Tasks 4, 5)
5. RabbitMQ down at registration: login still succeeds, error logged. (Task 5)

---

### Task 1: Image and scaffold
**Files:** Create `docker/Dockerfile`; Laravel skeleton at root.
**Interfaces:** Produces image `lpoc-app`, app at `/var/www/html`.

- [ ] Dockerfile: from the PHP image; as root `install-php-extensions sockets bcmath`; install Node 22+ and npm; back to `USER www-data`.
- [ ] `docker build -t lpoc-app docker/` succeeds; `php -m` in it lists `pdo_mysql`, `pcntl`, `sockets`, `bcmath`.
- [ ] In a one-off container: `curl -fsSL https://laravel.com/install.sh | sh`, then `~/.laravel/bin/laravel new --help`.
- [ ] Scaffold into `/tmp/app` in the container (PHP, MariaDB, PHPUnit, npm, Boost, no starter kit, no interaction), copy to the mounted root. `adr/`, `docs/`, `docker/`, `.idea/` stay untouched.
- [ ] Read the generated `CLAUDE.md`/`AGENTS.md`.
- [ ] On host: `composer global require laravel/cloud-cli && cloud skills:install` (ADR 0002).
- [ ] Verify: `php artisan --version` in the container prints 13.x. Check `.gitignore` covers `.env`, `vendor`, `node_modules`.
- [ ] Commit `chore: scaffold laravel 13 in docker`

### Task 2: compose.yaml
**Files:** Create `compose.yaml`, `docker/db-init.sh`; modify `.env`, `.env.example`, `phpunit.xml`.
**Interfaces:** Produces services `app`, `worker`, `db`, `rabbitmq`, `mailpit`; databases `app`, `app_test`.

- [ ] `compose.yaml`: `app` builds `docker/`, bind-mounts `.`, `8000:8080`; `db` and `rabbitmq` have healthchecks, named volumes, no public ports except `127.0.0.1:15672`; `mailpit` on `127.0.0.1:8025`; `app` waits for healthy. No `env_file`. Credentials only as `${VAR:?}` interpolation.
- [ ] `worker`: same image and mount, `php artisan queue:work rabbitmq --tries=3 --backoff=10 --timeout=60`, image healthcheck disabled, `restart: unless-stopped`; first started in Task 5.
- [ ] `docker/db-init.sh` creates `app_test` and grants the app user.
- [ ] `.env`/`.env.example`: `APP_URL=http://localhost:8000`, `DB_CONNECTION=mariadb`, `DB_HOST=db`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`.
- [ ] `phpunit.xml`, all with `force="true"` (otherwise tests can wipe the dev DB): `DB_CONNECTION=mariadb`, `DB_DATABASE=app_test`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`, `SESSION_DRIVER=array`, `CACHE_STORE=array`.
- [ ] Verify: `docker compose up -d app db rabbitmq mailpit`; `composer install`, `npm install && npm run build`, `php artisan migrate`, `php artisan test` pass via `docker compose exec app`; `curl -sf localhost:8000` succeeds.
- [ ] Amend ADR 0005: assets built in the container, no separate Node build stage.
- [ ] Commit `chore: add compose stack`

### Task 3: User schema
**Files:** Modify users migration, `app/Models/User.php`, `database/factories/UserFactory.php`, seeder; create `app/Models/SocialAccount.php`; Test `tests/Feature/UserSchemaTest.php`.
**Interfaces:** Produces `User::socialAccounts(): HasMany`; `SocialAccount` with fillable `provider`, `provider_user_id`, `user()`.

- [ ] Failing test:
```php
$a = User::factory()->create(['email' => null]);
User::factory()->count(2)->create(['email' => 'x@example.com']);
$a->socialAccounts()->create(['provider' => 'github', 'provider_user_id' => '1']);
$this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
$a->socialAccounts()->create(['provider' => 'github', 'provider_user_id' => '1']);
```
- [ ] Edit the original users migration (nothing deployed): drop `password`, `password_reset_tokens`; `email` nullable, not unique; add `social_accounts` with unique `(provider, provider_user_id)`, cascade delete. Remove password from model, factory.
- [ ] `php artisan migrate:fresh` and tests pass. Commit `feat: add social accounts schema`

### Task 4: Login flow and pages
**Files:** Create `app/Http/Controllers/SocialAuthController.php`, `resources/views/{landing,dashboard}.blade.php`; modify `routes/web.php`, `config/services.php`, `.env.example`; Test `tests/Feature/SocialLoginTest.php`.
**Interfaces:** `redirect(string $provider)`, `callback(Request $request, string $provider): RedirectResponse`, `logout(Request $request): RedirectResponse`. Routes `home` `/`, `auth.redirect`, `auth.callback`, `dashboard` (auth), `logout` (POST).

- [ ] `composer require laravel/socialite`.
- [ ] Failing tests, using `Socialite::fake($provider, $socialiteUser)`:
  - `test_first_login_creates_user`: redirects to `/dashboard`, authenticated, 1 user, 1 social account.
  - `test_repeat_login_reuses_user`: callback twice, counts stay 1.
  - `test_same_email_other_provider_creates_second_user`: users = 2.
  - `test_missing_name_falls_back`: name = nickname; both null gives `User`.
  - `test_cancel_and_invalid_state_return_home`: `?error=access_denied` and an `InvalidStateException` redirect to `/` with session `error`, guest.
  - `test_unknown_provider_404`; `test_dashboard_requires_login` (redirects to `/`); `test_logout`.
- [ ] Implement. Routes: `whereIn('provider', ['google','github','facebook'])`, `throttle:10,1`. User + social account created in one transaction; on unique violation re-read the existing account. `Auth::login`, `session()->regenerate()`. Log failures. Guests redirect to `home` (`bootstrap/app.php`).
- [ ] `config/services.php`: per provider `client_id`, `client_secret`, `redirect` = `/auth/{provider}/callback`; empty keys in `.env.example`.
- [ ] Views: three labelled login links, error message, dashboard with name and logout form (`@csrf`).
- [ ] Tests pass. Commit `feat: add oauth2 login`

### Task 5: Registration mail via RabbitMQ
**Files:** Create `app/Notifications/WelcomeNotification.php`; modify controller, `config/queue.php`, `.env`, `.env.example`; Test `tests/Feature/WelcomeNotificationTest.php`.
**Interfaces:** `WelcomeNotification extends Notification implements ShouldQueue`, `via(): ['mail']`, dispatched after commit.

- [ ] Failing tests with `Notification::fake()`: sent once on first login; not on repeat login; not when email is null (log entry). One test makes dispatch throw: login still succeeds.
- [ ] Implement; dispatch inside try/catch with `report($e)`.
- [ ] `composer require vladimir-yuldashev/laravel-queue-rabbitmq`; add the `rabbitmq` connection per package README; `QUEUE_CONNECTION=rabbitmq`, `RABBITMQ_HOST=rabbitmq`, user/password matching compose.
- [ ] Tests pass. `docker compose up -d worker`.
- [ ] End to end: in tinker create a user with an email and `notify(new WelcomeNotification)`; message appears at `localhost:8025`; worker log shows DONE.
- [ ] Add `README.md` section: start commands, OAuth app registration, redirect URIs, `docker compose restart worker` after code changes.
- [ ] Commit `feat: send welcome mail asynchronously`
