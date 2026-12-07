# 0005 Frontend

Status: Accepted (2026-12-07)

## Context
Blade templates are required.

## Decision
Plain Blade + Vite (npm), no starter kit. Pages: landing (login buttons), protected dashboard, logout. Assets built in a Node stage of the Dockerfile.

## Alternative
Livewire starter kit: Blade-based, ready UI, but brings password login, registration, 2FA that we would remove.

## Consequences
We write the few pages ourselves; no UI kit.
