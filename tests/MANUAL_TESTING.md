# Manual acceptance test guide (brief §12)

Native CLI tests live in `tests/run_all.php`; this guide covers the browser/flow cases
that require a human or a running server. Commands assume the project root and PHP 8.3.

## 0. Prepare

```bash
# database installed; then:
php8.3 tests/run_all.php                       # expect 0 failures
php8.3 database/seeds/demo_seed.php            # optional fictional data
php8.3 -S 127.0.0.1:8099 -t public scripts/dev_server.php
```

Admin: created during installer (`ADMIN_EMAIL` / `ADMIN_PASSWORD`). Demo seed:
`demo@example.test` / `DemoPassw0rd!` (local only — remove before production).

Legend: G = guest browser (no login), U = registered user, A = administrator.

## 1. Mandatory business acceptance cases (brief §12)

### 1.1 Export a transparent PNG and a safe SVG from supported layers

| # | Actor | Steps | Expected |
|---|---|---|---|
| 1.1.1 | G | Open `/app/briefs/new`, submit a valid brief → gallery opens | 6 concepts; each renders inline SVG; job shows succeeded |
| 1.1.2 | G | Open a concept in editor; switch Light/Dark preview | Preview swaps background; mark unchanged; aspect ratio preserved |
| 1.1.3 | G | Save editor changes (name/tagline/lockup/palette) | 200 JSON; reopen page → values persisted |
| 1.1.4 | G | Download SVG (`/api/export/prepare` format=svg, then download) | `image/svg+xml`, valid XML, starts with `<svg xmlns="http://www.w3.org/2000/svg">`; history row has sha256 + provenance |
| 1.1.5 | G | Download transparent PNG (canvas upload to `/api/export/png`) | `image/png`, stored file exists, dimensions match canvas viewBox ratio; `exports` row records width/height/sha256 |

Aspect ratio check: horizontal 640×320 (2:1), vertical/badge 512×512 (1:1); raster output
keeps the same ratio; no cropping on the preview stage.

### 1.2 Prevent unsafe SVG markup

| # | Steps | Expected |
|---|---|---|
| 1.2.1 | Unit: `php8.3 tests/run_all.php` → `SvgSanitizerTest` | Strips `<script>`, `foreignObject`, `onload/onclick`, inline `style`, `javascript:`/`data:text/html` hrefs; keeps shapes/text/allowed attrs |
| 1.2.2 | Inspect any downloaded SVG | No `on`, `script`, `foreignObject`, `style=` attributes; no external `href` scripts |
| 1.2.3 | Editor SVG payloads served via `/api/concepts/{id}/svg` | `Content-Type: image/svg+xml`; markup identical to sanitized file |

### 1.3 Quota failures and provenance

| # | Steps | Expected |
|---|---|---|
| 1.3.1 | G repeatedly generates until guest daily cap (`quota.guest_generations_per_day`, default 5) | Next request → HTTP 402 `quota_exceeded`; message points to plans; no new `generation_jobs` row |
| 1.3.2 | Exports beyond guest daily cap (`quota.guest_exports_per_day`, default 3) | 402 on prepare; history unchanged |
| 1.3.3 | Open `/app/exports` | Each row shows format, dimensions, size, sha256, `engine=local_svg`, licence `standard` |
| 1.3.4 | Sign in; quota switches to plan credits; remaining counts shown in sidebar | Free plan monthly credits enforced server-side; `usage_events` row recorded per consumption |

## 2. Release tests (brief §12 common cases)

### 2.1 Clean install, auth lifecycle

| # | Steps | Expected |
|---|---|---|
| 2.1.1 | Fresh empty DB → run CLI installer or `/install.php` | Schema + seeds imported; `config/config.php` written; `install/.locked` created; `/install.php` → 403 |
| 2.1.2 | Login/logout/reset | Login rotates session; logout clears cookie and `auth_sessions`; reset token lands in `storage/logs/mail.log`; after reset old password fails, new password works |
| 2.1.3 | Guest route behavior | Guest can open brief form/gallery/own exports; `/app/dashboard`, `/admin` redirect to login (302); registration migrates guest brief/project/export rows to the account |
| 2.1.4 | Registration validation | Short/weak password, mismatched confirm, duplicate email, invalid email → 422/flash errors; no row created |

### 2.2 Permission and cross-tenant negatives

| # | Steps | Expected |
|---|---|---|
| 2.2.1 | U opens another user's project URL/API (`/api/concepts/{otherId}`) | 404; no markup/leak of owner data |
| 2.2.2 | U tries `/admin/*` | Redirect/403; no admin nav; `RequireAdmin` logs `forbidden` |
| 2.2.3 | Download another user's export id | 403/404; file not streamed |
| 2.2.4 | Direct POST to editor/export endpoints without CSRF header/field | 419; DB unchanged |
| 2.2.5 | ID tampering: change `project_id`/`concept_id` to IDs owned by another account | 404 before any write |

### 2.3 Injection / XSS fixtures

| # | Fixture | Expected |
|---|---|---|
| 2.3.1 | Brief company name: `<script>alert(1)</script>'; DROP TABLE users;--` | Rejected or escaped; table intact; page renders text, never executes script; SQL remains parameterized |
| 2.3.2 | Contact message containing markup/URLs | Stored as text; escaped in admin messages view; no inline HTML |
| 2.3.3 | Search/filter parameters in admin lists | Parameterized; invalid integers cast; no SQL error leakage |
| 2.3.4 | Malicious SVG upload via export endpoints | Rejected (PNG path) or sanitized (SVG path); `storage/private` keeps random names outside web root |
| 2.3.5 | Path traversal in download id/path (`../config/config.php`) | Safe-path guard; 404; credentials never served |

### 2.4 CRUD, validation, concurrency and recovery

| # | Steps | Expected |
|---|---|---|
| 2.4.1 | Create brief → gallery → select concept → editor save → export | States: draft/ready → concepts_ready → in_editor → export ready; `audit_logs` entries per transition |
| 2.4.2 | Invalid inputs on every form (empty required, over-length, bad email, bad hex) | Field-level errors; old values retained; no partial write |
| 2.4.3 | Duplicate registration email | Rejected with clear message; no duplicate users row |
| 2.4.4 | Two tabs editing same project save sequentially | Last valid save wins; layers replaced transactionally; no orphan layer rows |
| 2.4.5 | Dashboard totals | Counts derive from real rows (briefs, concepts, exports, usage) |
| 2.4.6 | Account deletion (profile → delete) | Soft-delete; anonymization after retention window; data export available before deletion |

### 2.5 Billing, webhook, disabled credentials

| # | Steps | Expected |
|---|---|---|
| 2.5.1 | U opens `/app/billing/plans` | Catalogue shows Free/Pro/Business; gateway banner states not connected |
| 2.5.2 | Checkout on a paid plan while gateway disabled | `payment_transactions.status = pending`, provider `none`; no subscription change; flash explains no payment taken |
| 2.5.3 | POST `/webhooks/payments` without/with bad signature | 200 `processed:false`, reason `gateway_disabled_or_bad_signature`; event stored, subscription untouched |
| 2.5.4 | Admin → Settings provider test with external engine selected but no key/endpoint | `configured:false` message; no network success claim; local engine remains active |
| 2.5.5 | No-credential state after reinstall | Provider fields empty/masked; no stored secret in responses or client HTML |

### 2.6 Responsive and accessibility (brief §4)

| Viewport | Check |
|---|---|
| 375 px (phone) | Sidebar collapses, nav toggle works, forms single column, no horizontal scroll; gallery cards stack |
| 768 px (tablet) | Two-column editor controls where applicable; tap targets ≥ 40 px |
| 1440 px (desktop) | Full sidebar, max-width content, palette/preview side by side |
| Keyboard | Tab order reaches every control; visible focus; buttons/links have real href/submit; Esc/aria status in editor (`#editor-status` live region) |
| Empty states | Empty briefs/exports/history show guidance text, not a blank panel |
| Errors | 403/404/500 pages usable; 500 in production shows generic message (no trace) |

### 2.7 Operations

| # | Steps | Expected |
|---|---|---|
| 2.7.1 | `php8.3 tests/run_all.php` | All suites PASS; SchemaTest connects; LintTest covers all PHP files |
| 2.7.2 | Run `scripts/cron/process_jobs.php` and `scripts/cron/cleanup.php` | Exit 0; `storage/logs/cron.log` lines; expired rows pruned |
| 2.7.3 | Backup + restore drill per `docs/BACKUP.md` | Site logs in and old exports download after restore |
| 2.7.4 | Delete/lock installer after install | `/install.php` 403; no setup route reachable post-install |
| 2.7.5 | Static checks | `grep -R "password" config/config.sample.php` shows no secret; `storage/.htaccess` denies web access; debug=false in production config |

## 3. Known untested / environment-limited items

- Real external AI provider calls (disabled by design; adapter slot only).
- Real payment gateway signature success path (no live credentials; pending/webhook-negative verified).
- SMTP delivery (driver `log`; format/token verified in `mail.log`).
- Load/concurrency stress beyond single-row transaction guards; browser PNG conversion
  was exercised with a generated test PNG; actual canvas pixel output should be eyeballed per concept.
- Theme/legal copy remains owner-review drafts.
