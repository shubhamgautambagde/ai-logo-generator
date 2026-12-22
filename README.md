# AI Logo Generator

A self-contained **Core PHP 8.3+ / MySQL 8+ (MariaDB 10.6+)** web application that turns a
brand brief into six original procedural SVG logo concepts, lets the user refine
typography, colors and lockup in a browser editor with light/dark preview, and exports
safe SVG plus transparent PNG assets with provenance and standard-licence records.

**Stack (mandatory constraints honored):** plain PHP with no framework, no Composer
packages, no Node/React/Vue/TypeScript/Python; MySQL/MariaDB with PDO prepared
statements; native HTML5, CSS3 and vanilla JavaScript; cPanel/shared-hosting friendly.

> The built-in generator is a **deterministic local procedural SVG engine**
> (`app/Services/LogoGenerator.php`). No external AI provider is called by default.
> The admin settings screen exposes a disabled external-engine slot with an explicit
> "not connected" state; no provider success is ever simulated.

---

## 1. Feature summary

| Module | What works |
|---|---|
| Public site | Home, Features, Pricing, FAQ, Contact, Privacy, Terms; canonical/OG meta, `robots.txt`, `sitemap.xml`; private pages marked `noindex`. |
| Accounts | Registration, login/logout with session regeneration, password reset (token hashed; mail driver defaults to local log), profile view/edit, password change, account export, account deletion. Guests may build briefs; rows migrate to the account on registration. |
| Brand brief | Validated form (company, tagline, industry, mood chips, preferred mark, audience, palette); server-side validation and quota checks. |
| Concept gallery | Six seeded concepts per brief; JSON list; inline safe SVG preview; select a concept. |
| Editor | Brand name/tagline, typeface, lockup (horizontal / vertical / badge), palette slots, tagline visibility, layer visibility; light/dark preview; save round-trips through the database. |
| Export | Server-rendered sanitized SVG; client-canvas transparent PNG validated server-side (MIME, size ≤2 MB, ≤2048 px); exports history; download with provenance JSON (engine, seed, concept, sha256, licence). |
| Plans & billing | Free / Pro / Business catalogue; server-side quota enforcement; checkout records a `pending` transaction only (no live gateway); webhook endpoint validates signature shape and never activates subscriptions without a verified event. |
| Admin | Dashboard metrics, users, plans, settings (provider slot disabled), audit log, job queue, contact messages, export moderation. |
| Security | Bcrypt password hashing, CSRF tokens, HttpOnly/SameSite cookies, rate limits on login/reset, parameterized SQL, object-level ownership checks, SVG allowlist sanitizer, private random-named storage, security headers (CSP, nosniff, frame options, referrer policy). |
| Operations | Web wizard (`public/install.php`) and CLI installer (`install/cli_install.php`), cron scripts, native CLI test suite, SQL schema + seeds + forward migration copy, data dictionary. |

## 2. Quick start (development)

Requirements: PHP 8.1+ recommended (target 8.3+; extensions `pdo_mysql mbstring json fileinfo xml gd curl zip`), MySQL 8 or MariaDB 10.6+.

```bash
# 1. Create an empty database and least-privilege user first (no tables yet).
mysql -e "CREATE DATABASE ai_logo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; \
          CREATE USER 'ai_logo'@'localhost' IDENTIFIED BY 'change-me'; \
          GRANT ALL PRIVILEGES ON ai_logo.* TO 'ai_logo'@'localhost'; FLUSH PRIVILEGES;"

# 2a. CLI installer (non-interactive; env vars)
DB_NAME=ai_logo DB_USER=ai_logo DB_PASS='change-me' \
ADMIN_EMAIL=admin@example.test ADMIN_PASSWORD='StrongPassw0rd!' ADMIN_NAME='Administrator' \
php8.3 install/cli_install.php

# 2b. Or web wizard: serve the tree, open /install.php, fill the form.

# 3. Optional fictional demo data (local only)
php8.3 database/seeds/demo_seed.php

# 4. Run the native test suite (115 assertions on the reference environment)
php8.3 tests/run_all.php

# 5. Local dev server (docroot must be public/)
php8.3 -S 127.0.0.1:8099 -t public scripts/dev_server.php
```

Sign in with the administrator email/password created during install. Full install,
cPanel, HTTPS and cron instructions: see **SETUP.md**.

## 3. Project layout

```text
ai-logo-generator/
├── public/                  # only this folder may be the web document root
│   ├── index.php            # front controller
│   ├── install.php           # temporary installer wizard (locks after success)
│   ├── .htaccess             # front-controller rewrite + hardening (Apache)
│   └── assets/               # app.css, app.js, editor.js
├── app/
│   ├── Core/                 # bootstrap, Db PDO wrapper, Http, Router, Auth,
│   │                         # Acl, Session, Security, Validator, View, Settings…
│   ├── Services/             # LogoGenerator, SvgSanitizer, QuotaService,
│   │                         # ExportService, MailService, PlanService, RateLimiter…
│   ├── Models/               # thin table models (one per table group)
│   ├── Controllers/          # public / auth / app / Admin\* controllers
│   ├── Middleware/           # RequireLogin, RequireAdmin, JsonOnly
│   └── Views/                # layouts, public/auth/app/admin/errors templates
├── routes/                  # web.php (HTML), api.php (JSON)
├── config/                  # config.sample.php (committed) + config.php (generated)
├── database/
│   ├── schema.sql            # clean-install DDL (26 tables, InnoDB, utf8mb4)
│   ├── migrations/           # 001_initial_schema.sql, 002_reference_seeds.sql
│   ├── seeds/                # plans/palettes/roles; idempotent demo seed
│   └── DICTIONARY.md         # per-table data dictionary
├── install/                 # installer helpers + CLI entry point + .locked marker
├── storage/                 # PRIVATE: exports/, sessions/, uploads/, logs/, cache/
├── scripts/cron/            # process_jobs.php, cleanup.php
├── tests/                   # bootstrap + 7 test files + run_all.php
├── docs/                    # SCOPE, BACKUP, ROADMAP, API, VERIFICATION
└── tests/MANUAL_TESTING.md  # manual acceptance checklist
```

## 4. Test suite

```bash
php8.3 tests/run_all.php
```

| Suite | Coverage |
|---|---|
| LogoGeneratorTest | 6 concepts generated deterministically; 3 lockups; safe elements only; layers rebuildable. |
| SvgSanitizerTest | Strips `script`, `foreignObject`, event handlers, `style`, javascript URLs; keeps allowed shape/text/attributes. |
| SecurityAclTest | Bcrypt verify, role grants (guest/user/admin), token entropy. |
| QuotaTest | Allowance/consumed/remaining math and 402 exhaustion path. |
| RouterTest | Known route resolves; unknown route renders 404. |
| SchemaTest | All 26 tables exist; `exports` provenance/sha256 columns; InnoDB + utf8mb4. |
| LintTest | `php -l` over every PHP file in `app/ public/ routes/ config/ install/ scripts/ tests/`. |

Schema tests skip gracefully when no database is configured; they ran against
MariaDB 10.6 in the reference environment (see `docs/VERIFICATION.md`).

## 5. Known limitations (read before production use)

1. **No external AI provider is wired.** Generation is a local deterministic SVG engine; the provider settings screen reports a disabled/local state and never fakes a remote call.
2. **No live payment gateway.** Checkout creates a `pending` `payment_transaction`; the webhook records events with signature validation but never completes subscriptions. Configure an authorized hosted gateway before charging users.
3. **Mail driver defaults to `log`** (`storage/logs/mail.log`); no SMTP account is assumed. Switch driver to `mail` or add SMTP transport in `MailService`.
4. **PNG export renders in the browser canvas**; server-side it only validates the uploaded blob. ZIP brand kits require the PHP `zip` extension and are used for paid-tier packaging.
5. **Shared-hosting cron constraints**: queue processing and retention cleanup are CLI scripts; on hosts without cron, jobs are processed on request and cleanup only runs when scheduled.
6. Legal pages (Privacy/Terms) are drafts for owner review; no legal compliance is claimed.
7. The fictional demo account (`database/seeds/demo_seed.php`) must be deleted or its password changed before any public deployment.

## 6. Licence / assets

Generated SVG marks are original procedural output; the `exports.provenance` JSON records engine, seed, source concept and sha256 for every export. The default `license_kind` is `standard`; trademark/legal clearance is the owner's responsibility.

---

## Demo & pricing note

- Static demo page: https://shubhamgautambagde.github.io/ai-logo-generator/demo/ (demo only — the full PHP + MySQL app needs its own hosting and does not run on GitHub Pages).
- Plan seed prices are in INR: Free Starter ₹0, Pro Creator ₹999/month, Agency Studio ₹2,499/month. Change them in Admin > Plans.
