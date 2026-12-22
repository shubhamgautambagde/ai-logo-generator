# Roadmap and prioritized backlog

Priorities combine customer value, dependency order and security/privacy review.
All items stay within the allowed stack: Core PHP, MySQL/MariaDB, native HTML/CSS/JS;
new third-party services require owner authorization, credentials and legal review.

## P0 — production readiness (before charging users)

1. **Authorized payment gateway (hosted checkout)**. Server-side creation of checkout
   sessions, idempotent webhook signature verification (HMAC, timestamp tolerance,
   replay guard), pending/paid/failed/refunded state machine, receipt rows, invoice
   numbering, and reconciliation against `payment_transactions`. Current state:
   `pending` rows only; gateway UI explicitly disabled (`PlanService::gatewayConfigured()`).
2. **SMTP/mail queue**. Replace `log` driver with queued transport (PHPMailer-style
   plain SMTP via native sockets or `mail()`) with failures retried by `process_jobs.php`.
3. **Security review and hardening pass**: dependency/headers review, CSP report-URI,
   logged audit review, rate-limit tuning, penetration checklist from `tests/MANUAL_TESTING.md`.
4. **Legal content replacement**: Privacy/Terms/contact disclaimers approved by owner;
   cookie/consent banner if required by deployment region.
5. **Automated deploy/restore drill**: packaged restore test, checksum of released ZIP,
   release notes and version stamp (`app/Core/Config` version constant).

## P1 — core product depth

6. **External image-provider adapter (optional, opt-in)**. Behind admin toggle
   `provider.image_engine = external`; only when endpoint+key are present; per-request
   timeout, SSRF guards (scheme allowlist, private-IP block, redirect bounds), response
   normalization back into the same concept/layer schema; never blended silently with
   local output; provenance records `provider` vs `local_svg`.
7. **Concept refinement**: more style families (line-art, monogram variants, wordmark
   weights), grid/snap alignment, layer order controls, undo history, compare two
   concepts side by side.
8. **Asset export expansion**: EPS/PDF via server-side conversion only where a vetted
   local converter exists; social/avatar size presets; transparent raster at multiple
   resolutions with aspect-ratio lock; animated SVG favicon set.
9. **Brand kit ZIP for paid tiers**: already scaffolded (`ExportService::buildKitZip`,
   needs `ext-zip`); add README/licence file, multiple lockups, fonts-listed text plan,
   and per-tier entitlement checks from plans table flags.
10. **Usage dashboard charts**: real aggregates from `usage_events`/`generation_jobs`;
    monthly totals, trend sparkline; server-rendered charts (no chart library required).

## P2 — collaboration and operations

11. **Workspace membership**: invite roles (owner/editor/viewer), pending invites with
    hashed tokens, `workspace_members` enforced on every query (table exists; UI pending).
12. **Team folders/projects sharing** and brand palette library saved per workspace.
13. **Admin moderation queue v2**: pending review for paid exports, provenance diff,
    bulk actions with CSRF + confirmation, audit correlation.
14. **Notifications center**: email + in-app digest, read/unread, per-user preferences
    (table and service scaffolded; UI minimal).
15. **Search and filters**: briefs/projects search, tag filters, pagination cursor,
    indexed sort keys; exports search by format/licence.

## P3 — platform polish

16. **Internationalization**: dictionary files for `en`/additional locales, date/number
    formatting from `users.locale/timezone`, accessible language switcher.
17. **Accessibility audit**: focus-visible styles, reduced-motion support, screen-reader
    labels on canvas editor, keyboard layer reordering.
18. **Performance**: asset manifest hashing, response caching for public pages only,
    indexed-query review, lazy-loaded gallery thumbnails (server-generated PNG thumbs).
19. **Theming engine**: brand CSS variables (already partly in settings), public landing
    blocks switchable without code edits.
20. **Public API keys** for authenticated programmatic generation, with per-key scopes,
    rotation and rate limits (tables: extend `auth_sessions`/new `api_tokens`).

## Explicit non-goals / rejected directions

- No framework migration (Laravel/Symfony/CI), no React/Vue/Angular, no Node build step.
- No client-side payment collection or storing card data; gateway must be hosted/PCI-scoped.
- No auto-publication of generated marks to marketplaces; owner retains clearance flow.
- No scraping external accounts or bypassing provider terms of service.

## Architecture debt to pay down with these items

- Extract editor state normalization into a dedicated `EditorState` service (controller
  currently holds assembly logic).
- Introduce a `Job` dispatcher abstraction so web, CLI cron and queue workers share one
  handler; current `process_jobs.php` acknowledges queue rows while generation runs
  synchronously.
- Replace ad-hoc `Db::query()` calls in services with small repository methods for the
  tables touched by quotas and billing.
