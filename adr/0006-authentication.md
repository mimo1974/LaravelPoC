# 0006 OAuth2 login

Status: Accepted (2026-12-07)

## Decision
Laravel Socialite (v5.33, supports Laravel 13) with Google, GitHub, Facebook. No passwords.

- Routes: `GET /auth/{provider}/redirect`, `GET /auth/{provider}/callback`, `POST /logout`. `{provider}` restricted to an allow-list; rate limited.
- `social_accounts(user_id, provider, provider_user_id)`, unique on `(provider, provider_user_id)`. `users.password` removed, `users.email` nullable and not unique.
- No account linking (decided). Same email at two providers = two users.
- Provider access tokens are not stored.
- Keep Laravel's state check; regenerate the session on login.

## To do by the project owner
Register an OAuth app at each provider; client ID/secret go into `.env`. Check Facebook's redirect URI, HTTPS and app review rules before relying on local testing.

## Alternatives
Hosted identity (Auth0, WorkOS) or Keycloak: extra dependency for three providers Socialite covers natively.

## Consequences
Logging in via Google and later GitHub with the same email creates two accounts. Losing the provider account means losing access.
