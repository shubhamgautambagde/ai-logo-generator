# Final verification report

Application: AI Logo Generator (Core PHP 8.3+, MySQL/MariaDB, native HTML/CSS/JS)
Reference environment: Ubuntu 22.04 VM, PHP 8.3.37 (`/usr/bin/php8.3`; system default PHP 8.1 remains compatible by syntax), MariaDB 10.6.23 on 127.0.0.1:3306, InnoDB/utf8mb4.
Date of verification: 2026-12-22 (local container time).

## 1. How to reproduce

```bash
# 1) empty database + least-privilege user
sudo mysql -e "CREATE DATABASE ai_logo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'ai_logo'@'localhost' IDENTIFIED BY '…';
  GRANT ALL PRIVILEGES ON ai_logo.* TO 'ai_logo'@'localhost'; FLUSH PRIVILEGES;"

# 2) install (CLI shown; /install.php web wizard equivalent)
DB_NAME=ai_logo DB_USER=ai_logo DB_PASS='…' ADMIN_EMAIL=admin@example.test \
ADMIN_PASSWORD='AdminPassw0rd_2026' ADMIN_NAME='Administrator' APP_ENV=local \
php8.3 install/cli_install.php

# 3) optional fictional demo data
php8.3 database/seeds/demo_seed.php

# 4) automated checks
php8.3 tests/run_all.php

# 5) local smoke server
php8.3 -S 127.0.0.1:8099 -t public scripts/dev_server.php
```

Production steps, cPanel layout, HTTPS and cron: `SETUP.md`. Backup/restore: `docs/BACKUP.md`.

## 2. Automated results (recorded output)

```
PASS LogoGeneratorTest   [64 assertions]
PASS SvgSanitizerTest    [ 9 assertions]
PASS SecurityAclTest     [ 9 assertions]
PASS QuotaTest           [ 4 assertions]
PASS RouterTest          [ 2 assertions]
PASS SchemaTest          [32 assertions]
PASS LintTest            [ 1 assertion] (115 files linted)
Summary: 121 assertions, 0 failed test(s), 0 skipped test(s).
```

- `php -l` executed by LintTest over `app/ public/ routes/ config/ install/ scripts/ tests/`;
  live `config/config.php` excluded from lint. No syntax errors.
- SchemaTest connected to MariaDB and asserted: all 26 tables present; `exports` has
  `provenance`, `sha256`, `format`, `file_path`; engine InnoDB; collation utf8mb4.
- Determinism: identical seed → identical concept payloads; six concepts per brief;
  horizontal 640×320, vertical/badge 512×512 viewBoxes asserted.
- Sanitizer: `script`, `foreignObject`, event handlers, inline `style`, scripted
  `javascript:`/`data:text/html` references removed; safe shape/text attributes kept.

## 3. Code inventory

| Area | Files / facts |
|---|---|
| PHP sources | 115 linted files across `app/Core` (17), `app/Services` (8), `app/Models` (16), `app/Controllers` (14 + 6 admin), middleware (3), views (37) |
| Routes | 49 web routes (`routes/web.php`), 9 JSON/webhook routes (`routes/api.php`) |
| Database | 26 InnoDB tables; `database/schema.sql`; forward copies in `database/migrations/001_initial_schema.sql` and `002_reference_seeds.sql`; `database/DICTIONARY.md` |
| Frontend | `public/assets/css/app.css` (215 lines), `app.js` (48), `editor.js` (127); deferred scripts; no framework libraries |
| Docs | `README.md`, `SETUP.md`, `docs/SCOPE.md`, `docs/API.md`, `docs/BACKUP.md`, `docs/ROADMAP.md`, `docs/VERIFICATION.md`, `tests/MANUAL_TESTING.md`, `database/DICTIONARY.md` |
| Operations | `install/lib.php`, `install/cli_install.php`, `public/install.php` (locked after use), `scripts/cron/process_jobs.php`, `scripts/cron/cleanup.php` |

## 4. Manual smoke matrix (executed against the running server)

| Case | Result | Evidence |
|---|---|---|
| Public pages `/`, `/features`, `/pricing`, `/faq`, `/contact`, `/privacy`, `/terms` | 200 | curl matrix |
| `/install.php` after lock | 403 | wizard refuses post-install access |
| Guest `/app/dashboard`, `/admin` without session | 302 → login | middleware `RequireLogin` / `RequireAdmin` |
| Guest `/app/briefs/new`, gallery, editor state | 200; editor page 200 after fixes | JSON state returns project + layers + SVG |
| Guest generation `POST /api/generate` | 201 `{brief_id, project_id, job_id, concept_count:6}` | rows: brief 6, project 6, six concepts, 30 layers |
| SVG export prepare + download | 201; `image/svg+xml`, Content-Disposition attachment; DOMDocument valid | row `exports #2`, sha256, provenance `engine=local_svg` |
| Transparent PNG upload (`/api/export/png`) | 201; 240×240 `image/png`, sha256 recorded | `exports #3`; quota `remaining` decremented |
| Aspect ratio | viewBoxes asserted in tests; raster dimensions preserved on upload check | LogoGeneratorTest |
| Admin login | 302 → dashboard; `/admin`, `/admin/users`, `/admin/plans`, `/admin/settings`, `/admin/audit`, `/admin/jobs`, `/admin/messages`, `/admin/exports` all 200 | curl matrix; audit rows recorded |
| Admin settings save | 302; settings rows updated (`site.*`, `quota.*`) | MySQL check |
| Admin plan save | 302; Pro plan `price_monthly=12.00`, credits 30, flags on | `plans` table |
| Registration over guest session | 302; user #3; guest brief/project/export rows migrated (`user_id` set) | `users`, `brand_briefs`, `exports` |
| Password reset | reset request writes `storage/logs/mail.log` with one-time token; reset POST 302; new password logs in; old rejected | Auth flow end to end |
| Logout | 302 `/`; protected route 302 afterward; `auth_sessions` row removed | session flow |
| Checkout (gateway disabled) | 302 to history; `payment_transactions` row `pending/provider=none/amount=12.00`; subscription unchanged | billing negative path |
| Payment webhook bad signature | 200 `{received:true, processed:false, reason: gateway_disabled_or_bad_signature}`; `webhook_events.signature_valid=0`; no subscription change | route test |
| Provider test (no external creds) | `engine=local`, explicit local-only message; no fake external call | admin endpoint |
| Contact form | 302; `contact_messages` row; message copied to mail log | admin messages queue |
| Negative: missing CSRF on POST | 419 | curl without token |
| Negative: invalid brief payload | 422 with per-field errors (`company_name`, `industry`, `symbol_style`) | validation envelope |
| Negative: cross-tenant IDOR (admin cookie on guest project) | 404 | `/api/concepts/6` with admin jar |
| Negative: download traversal/missing file | 404; safe path resolution inside `storage/private/exports` | download controller |
| Quota 402 path | covered by `QuotaTest` (`assertAvailable` throws `QuotaException`, HTTP 402); live guest cap defaults 5 generations / 3 exports/day | unit + service code |

## 5. Implemented vs verified vs not tested vs limited

### Implemented and verified (this environment)

- Plain-PHP layered architecture: bootstrap/autoloader, PDO wrapper with prepared
  statements, front controller router, request/response, sessions, ACL, view renderer,
  validator, security headers, error handler separating CLI/web.
- 26-table schema with InnoDB, utf8mb4, FKs/indexes; reference seed (roles, permissions,
  grants, three plans, six palettes, default settings); idempotent demo seed.
- Brief → six-concept gallery → editor (name/tagline/typeface/lockup/palette/layer
  visibility, light/dark client preview) → sanitized SVG export + validated transparent
  PNG export with provenance JSON (engine, seed, concept, sha256, standard licence).
- Guests with cookie `guest_id`; optional accounts; row migration on registration;
  profile edit, password change, data export, soft delete.
- Server-side quotas (guest daily; plan monthly credits + balance), 402 on exhaustion,
  usage/event records, transaction history; pending-only checkout; signed-webhook-ready
  endpoint that does not activate anything without a verified gateway.
- Admin area: dashboard, users, plans, settings with disabled provider slot and probe,
  audit log, jobs, contact messages, export moderation.
- Security: bcrypt hashing, session regeneration, HttpOnly/SameSite cookies, CSRF on
  unsafe browser routes, login/reset rate limits, parameterized SQL, object ownership
  checks, SVG allowlist sanitizer, private random-named storage with safe-path download,
  CSP/nosniff/frame/referrer headers, debug-mode error separation.
- Installer (web wizard + CLI) with environment checks, empty-DB guard, config writer,
  first-admin creation, lock file; cron queue/retention scripts; native test suite.

### Implemented but not exercised end-to-end in this environment

- **ZIP brand kit** (`ExportService::buildKitZip`; requires `ext-zip`; present in this
  VM but no paid-tier kit request was triggered in smoke tests).
- Editor save round-trip over the browser UI (`POST /api/editor/{id}/state`) code path
  exists and loads state; automated tests cover layer rebuild, but the JS save button
  should be clicked manually per `tests/MANUAL_TESTING.md` §1.1.3.
- Concurrent edits / duplicate-event idempotency beyond transaction nesting guards;
  pagination on longer lists (structure in place, few seeded rows).
- Real production TLS/HSTS behavior (headers gated on HTTPS; local HTTP used).

### Blocked by missing external prerequisites (explicitly disabled, not faked)

1. **External AI/image provider**: no vendor account/API key/contract. UI reports local
   engine active; adapter slot, SSRF guards and provenance field ready for an authorized
   integration (`docs/ROADMAP.md` P1-6).
2. **Live payment gateway**: no Stripe/PayPal/etc. credentials or legal/compliance review.
   Only `pending` transactions and unsigned/locked webhook records exist; no card data
   can enter the system.
3. **SMTP delivery**: mail driver `log`; reset/notification bodies verified in
   `storage/logs/mail.log`; real transport requires host mail configuration.
4. **Shared-host cron availability**: scripts are CLI; hosts without cron rely on
   request-time processing (documented in `SETUP.md` §7).

### Known limitations (product decisions)

- Procedural generator draws six geometric/typographic style families; it is not a
  diffusion model and does not reproduce third-party trademarks.
- Legal pages (privacy/terms/contact disclaimer) are drafts marked for owner review.
- `demo@example.test / DemoPassw0rd!` is fictional local data and must be removed in production.
- No multi-file image processing server-side; PNG arrives from the browser canvas.
- No team invitations/roles UI yet (`workspace_members` table exists; roadmap P2).

## 6. Archive check

`ai-logo-generator.zip` (175 files) excludes live `config/config.php`, `install/.locked`,
logs, generated exports, sessions and cache; `.gitkeep` placeholders remain. Extracted to
an empty directory and run with no database configured: 89 assertions pass, `SchemaTest`
skips gracefully (`Database unavailable`), `LintTest` lints 114 files (live config excluded),
and the lock file / live config are absent. Re-running the installer on that copy restores a
fresh database.

## 7. Release checklist status

- [x] Runnable source tree in allowed stack; no Composer/Node/framework dependencies
- [x] README, setup guide (incl. cPanel), data dictionary, migrations, config sample without secrets
- [x] Route/permission documentation (`docs/API.md`), scope doc (`docs/SCOPE.md`)
- [x] Fictional demo data; native test scripts with recorded results
- [x] Backup/restore runbook (`docs/BACKUP.md`), prioritized roadmap (`docs/ROADMAP.md`)
- [x] Manual acceptance guide (`tests/MANUAL_TESTING.md`) covering brief §12 cases
- [x] ZIP archive of the application (excluding live config, logs and generated exports)
- [x] Known-limitations list and explicit blocked/unverified items above
