# AI Logo Generator — Scope, Page Map, Data Model, Roles & Phases

> Product-specific design document produced before implementation (spec §11 phase 1, §4 "list the actual page map, menus, permissions… before implementation").
> All fictional. No real company data, payments, external credentials or third-party marks are included.

## 1. Product scope

**What it is:** A self-service branding web app. A founder/creator describes a brand brief (industry, mood, colors, symbol preference), the app generates original **local SVG logo concepts** (deterministic procedural generator — no external AI vendor required), the user picks a concept, edits typography/colors/lockup in an in-browser SVG editor with light/dark preview, and exports safe SVG and transparent PNG assets with a provenance/licence record.

**In scope (MVP):**

1. Public marketing site (home, features, pricing, FAQ, contact, privacy, terms).
2. Optional accounts: registration, login, password reset, profile, password change, account deletion/data export. Guests may draft briefs and generate concepts; persisted saved work requires an account.
3. Brand brief wizard → generation job → concept gallery.
4. SVG composition editor: text content, type family, palette/colors, lockup (horizontal/vertical/badge), layer visibility, light/dark background preview.
5. Exports: sanitized SVG, transparent PNG (browser Canvas), provenance + licence record, optional ZIP brand kit on paid tiers.
6. Credits/quota with server-side enforcement, monthly plan allowances, usage history. Payment gateway **disabled by default** with an explicit unavailable state; no simulated success.
7. Admin area: dashboard metrics, user/role management, plan configuration, settings, audit log, job queue oversight, moderation of exports.
8. Security: CSRF, password hashing, session hardening, rate limiting, SVG sanitization, private uploads, object-level ownership checks, security headers.
9. Installer wizard (with lock), CLI test suite, cron scripts, backup/runbook docs.

**Out of scope / documented limitations (see README "Known limitations"):**

- No external generative-AI provider (e.g. image API) is wired to a live key; a settings screen with a disabled/not-connected state and provider hook exists for a future consented integration. The local procedural SVG engine is the working generator, not a mocked external AI call.
- No real payment processor; webhook verification logic ships but no live gateway is configured.
- No real transactional mail; MailService logs messages to storage/logs when `mail()` is unavailable.
- Multi-member collaboration invitations beyond personal workspace records; team roles read-only in MVP.

## 2. Page map, menus and permissions

Legend: **G** guest, **U** logged-in user, **A** admin. Public pages are indexable; `/app/*`, `/admin/*`, `/auth/*` send `X-Robots-Tag: noindex`.

### 2.1 Public site (`/`)

| Route | Method | Audience | Purpose / content |
|---|---|---|---|
| `/` | GET | G | Landing: value proposition, how it works, feature cards, CTA, sample mark previews |
| `/features` | GET | G | Feature overview (brief, gallery, editor, exports, brand kits) |
| `/pricing` | GET | G | Plan comparison table from `plans`; sign-up CTA |
| `/faq` | GET | G | FAQ accordion |
| `/contact` | GET/POST | G | Contact form → `contact_messages`; disabled-mail notice |
| `/privacy` | GET | G | Placeholder policy clearly marked "for owner review" |
| `/terms` | GET | G | Placeholder terms clearly marked "for owner review" |
| `/robots.txt`, `/sitemap.xml` | GET | G | SEO rules and public URL list |
| `/*` unknown | GET | all | Accessible 404 page |

Public header nav: Logo · Features · Pricing · FAQ · Contact; right: Log in / Start free.

### 2.2 Account (`/auth`)

| Route | Method | Audience | Purpose |
|---|---|---|---|
| `/auth/register` | GET/POST | G | Registration (name, email, password, strength rule); auto login + personal workspace |
| `/auth/login` | GET/POST | G | Login, rate limited, session rotation on success |
| `/auth/logout` | POST | U | Invalidate session |
| `/auth/forgot-password` | GET/POST | G | Request reset token (rate limited); mail-disabled notice |
| `/auth/reset-password?token=` | GET/POST | G | Set new password, single-use token |
| `/auth/verify` placeholder | GET | G/E | Email verification stub row (`email_verified_at`; no live mail) |

### 2.3 Application (`/app`) — auth required; owner-scoped records

| Route | Method | Permission | Purpose |
|---|---|---|---|
| `/app/dashboard` | GET | dashboard.view | Real counts: briefs, projects, concepts, exports, credits remaining, recent work |
| `/app/briefs` | GET | brief.list | User's brief list with status filters |
| `/app/briefs/new` | GET | brief.create | Brief wizard form (company, tagline, industry, mood chips, palette, symbol, audience) |
| `/app/briefs/{id}` | GET | brief.view | Brief detail + linked projects |
| `/app/briefs` | POST | brief.create | Validate, persist draft brief, create project, dispatch generation job |
| `/app/concepts/{projectId}` | GET | concept.view | Gallery of concepts for a project (thumbnails, style tag, "open in editor") |
| `/app/editor/{projectId}` | GET | editor.use | SVG editor (canvas, text controls, palette, lockup, light/dark toggle, layer list) |
| `/app/editor/{projectId}/concept/{id}` | GET | concept.view | Select working concept; persists `selected_concept_id` |
| `/app/editor/{projectId}/save` | POST | editor.use | Persist edited layer/config snapshot |
| `/app/exports` | GET | export.list | Export history with format, size, provenance link, download actions |
| `/app/exports` | POST | export.create | Create export record; client uploads PNG blob; server stores sanitized SVG; quota check |
| `/app/exports/{id}/download/{format}` | GET | export.download | Ownership-checked private file download |
| `/app/billing/plans` | GET | billing.view | Current plan, usage meter, plan comparison, upgrade button (gateway disabled state) |
| `/app/billing/checkout` | POST | billing.upgrade | Creates **pending** transaction; shows disabled-gateway message; never completes |
| `/app/billing/history` | GET | billing.view | Transactions + usage events |
| `/app/profile` | GET/POST | profile.edit | Name, locale, timezone, email change |
| `/app/profile/password` | POST | profile.edit | Change password |
| `/app/profile/export` | GET | profile.delete | Download personal data export (JSON/CSV of own records) |
| `/app/profile/delete` | POST | profile.delete | Confirm-password soft-delete account, anonymize rows |

Guest flow: `/app/briefs/new` works for guests in read-only session storage; generation allowed within guest quota; on register, guest rows migrate to the account (by `guest_id`).

### 2.4 Admin (`/admin`) — admin role only

| Route | Method | Permission | Purpose |
|---|---|---|---|
| `/admin` | GET | admin.view | Dashboard: users, projects, exports, jobs, signups over time, recent audit entries |
| `/admin/users` | GET | admin.users | Search/filter/paginate users; role change; lock/unlock; force password reset flag |
| `/admin/users/{id}` | GET | admin.users | Detail: owned records, sessions, transactions, audit entries (no password hashes shown) |
| `/admin/plans` | GET/POST | admin.plans | Plan CRUD: price, currency, credits, feature flags, active flag |
| `/admin/settings` | GET/POST | admin.settings | Site name, brand color, quota defaults, provider (AI image API) disabled state + connection test button (no key stored in browser), mail settings, maintenance flag |
| `/admin/audit` | GET | admin.audit | Filterable audit log (actor, action, entity, date), paginated |
| `/admin/jobs` | GET/POST | admin.jobs | Queue/generation job status; retry failed; cancel queued; clear old completed |
| `/admin/exports` | GET/DELETE | admin.moderate | Moderate exports; delete unsafe records (logged) |
| `/admin/messages` | GET | admin.messages | Contact messages inbox |

Admin cannot view another user's full private export bytes beyond moderation listing; destructive actions require confirmation and are audited.

### 2.5 JSON endpoints (Fetch API; JSON error envelope `{error: {code, message, field?}}`)

| Route | Method | Auth | Purpose |
|---|---|---|---|
| `/api/generate` | POST | G/U | Validate brief, create job, return generated concepts (or queued job id) |
| `/api/concepts/{projectId}` | GET | owner | Concept list JSON with SVG markup |
| `/api/concepts/{projectId}/{id}/select` | POST | owner | Select working concept |
| `/api/editor/{projectId}/state` | GET | owner | Layers + config snapshot |
| `/api/editor/{projectId}/state` | POST | owner | Save snapshot (CSRF + ownership) |
| `/api/export/prepare` | POST | owner | Quota check; returns token + format options |
| `/api/export/{id}/file` | GET | owner | Download (HTML route also available) |
| `/api/settings/provider/test` | POST | admin | Provider connectivity test with configured key; disabled state documented |
| `/webhooks/payments` | POST | public (signature verified) | Stubbed verifier; no active provider; records `webhook_events` |

## 3. Role / permission matrix

| Permission | guest | user | admin |
|---|---|---|---|
| Browse public pages, contact form | ✓ | ✓ | ✓ |
| Create brief (guest quota) | ✓ | ✓ | ✓ |
| Generate concepts (local engine) | limited (5/day) | per plan | per plan |
| Own concept gallery, editor | own session rows | own rows | n/a (moderation) |
| Export SVG | limited 3/day guest | per plan | per plan |
| Export transparent PNG | limited 3/day guest | per plan | per plan |
| ZIP brand kit (paid) | — | ✓ on eligible plan | ✓ |
| Save/history across sessions | — | ✓ | ✓ |
| Profile, password change, data export, account deletion | — | own row | own row |
| Admin dashboard/users/plans/settings/audit/jobs/moderation | — | — | ✓ |
| View another user's records | — | — | audit/moderation metadata only; no private bytes bulk access |

Server-side enforcement on every page, JSON endpoint, job and download; route middleware checks role; repository methods filter by `user_id`/`workspace_id` (IDOR defense).

## 4. Data model (relationships, abbreviated)

```
users 1—* brand_briefs ; users 1—* logo_projects ; users 1—* exports
users 1—1 workspaces (owner) ; workspaces *—* users (workspace_members)
brand_briefs 1—1 logo_projects ; logo_projects 1—* concepts
concepts 1—* logo_layers ; projects 1—* exports ; concepts 1—* exports
plans 1—* users ; plans 1—* subscriptions ; users 1—* subscriptions
users 1—* usage_events ; users 1—* payment_transactions
generation_jobs *→ brand_briefs / logo_projects ; job_queue (generic cron)
palettes (system rows + user rows) referenced by briefs/concepts via JSON snapshot
users 1—* password_reset_tokens ; users 1—* auth_sessions
admins → audit_logs, notifications, contact_messages, webhook_events
```

Key rules: InnoDB, `utf8mb4`, `DATETIME UTC`, `DECIMAL(10,2)` money + `currency` code, no floats for totals, `created_at/updated_at` everywhere, soft `deleted_at` for users, unique constraints on email/token hash/provider event ref, indexes on FKs/status/date ranges. Full DDL: `database/schema.sql`; data dictionary: `database/DICTIONARY.md`.

## 5. End-to-end workflow (happy path + failure path)

**Happy path:**
1. Guest/user opens `/app/briefs/new`, submits valid brief → `brand_briefs` (status `ready`) + `logo_projects` (`concepts_ready` after generation) + `generation_jobs` (`succeeded`).
2. Generator seeds from brief id; produces 6 concepts; each has 3–8 `logo_layers`; gallery renders sanitized SVG thumbnails.
3. User clicks a concept → `/app/editor/{projectId}`; adjusts name/typeface/palette/lockup/toggles layers; light/dark preview; state saved to project `config` + layer overrides.
4. "Export" → quota check passes → chooses SVG / PNG / (paid) ZIP; uploads PNG blob; server validates, sanitizes SVG, stores under `storage/private/exports/<random>`, inserts `exports` row with provenance (project, concept, seed, layers snapshot hash, timestamps, actor), usage event recorded.
5. `/app/exports` lists downloads; billing page shows consumed credits.

**Failure paths:** invalid brief field → inline errors, no row created; quota exhausted → 402 JSON with plan CTA, row not charged; PNG upload rejected (bad MIME/too large/empty) → 422; foreign concept id → 403; provider disabled → clearly labeled state; job failure → `failed`, admin retry, user shown empty/error state with retry action; reset token expired/used → error state, no login.

## 6. Implementation phases (traceable to spec §11)

1. **Discovery** — this document; assumptions recorded in README "Known limitations".
2. **Foundation** — front controller, autoloader, config, PDO layer, sessions/auth/RBAC, schema, installer.
3. **Interface** — public/app/admin responsive layouts, forms, tables, empty/error/loading states.
4. **Core product** — brief → generator → gallery → editor → export loop with persistence and quota.
5. **Integrations/jobs** — disabled provider adapter with test button; job queue + cron retry; rate limits.
6. **Commercial** — plans, monthly quota, usage history; disabled checkout + signed-webhook skeleton.
7. **Quality** — `php -l`, CLI unit/security/schema tests, manual UI test guide, fixes.
8. **Release** — SETUP.md, BACKUP.md, cron guide, release checklist, known limitations, roadmap.
9. **Backlog** — `docs/ROADMAP.md` prioritized list under the permitted stack.

## 7. Assumptions

- Single-product SaaS with optional personal workspaces; team invitation/deep permissions deferred.
- "AI" generation delivered as deterministic local procedural SVG composition; external image APIs optional future integration behind explicit consent and settings.
- Local development database: MariaDB/MySQL 8-compatible SQL; schema avoids vendor-only syntax beyond InnoDB/utf8mb4.
- Currencies and prices are owner-configured; seeds use fictional INR/EUR example rows clearly marked demo.
