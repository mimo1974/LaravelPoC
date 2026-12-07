# 0009 Local HTTPS

Status: Accepted (2026-12-07)

## Context
Facebook login requires an `https` redirect URI.

## Decision
A `caddy` container terminates TLS on `https://localhost:8000` (`tls internal`) and proxies to `app:8080`. `app` publishes no port; Laravel trusts the proxy headers.

## Alternative
The app image's built-in SSL: no extra container, but an untrusted self-signed certificate.

## Consequences
Developers trust Caddy's local CA once. Redirect URIs of all providers use `https`. Local development only.
