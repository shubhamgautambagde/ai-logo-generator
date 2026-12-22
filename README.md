<div align="center">

# 🎨 AI Logo Generator

### From brand brief to six logo concepts you actually own

A self-contained logo studio: turn a brand brief into six original procedural SVG
logo concepts, refine typography, colors and lockup in a browser editor with
light/dark preview, and export safe SVG plus transparent PNG assets with provenance
and standard-license records. Plain PHP + MySQL, no framework, no build step.

[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL 8 / MariaDB](https://img.shields.io/badge/MySQL-8%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Live Demo](https://img.shields.io/badge/Live%20Demo-Try%20it%20now-2ea44f)](https://shubhamgautambagde.github.io/ai-logo-generator/demo/)
[![No framework](https://img.shields.io/badge/Framework-None%20%C2%B7%20Vanilla%20JS-f7df1e)](#-tech-stack)

</div>

---

## 🚀 Live Demo

### 👉 [**Try the interactive demo**](https://shubhamgautambagde.github.io/ai-logo-generator/demo/)

A working interactive demo — try the tools in your browser: write a brand brief,
generate six logo concepts, edit the selected concept with light/dark preview, and
download real SVG and PNG files. No sign-up, nothing to install.

> The demo is a static page (`demo/index.html`) that runs entirely in your browser.
> The full PHP + MySQL application runs on your own hosting — see [Installation](#-installation)
> and `SETUP.md`.

---

## ✨ Features

### 📋 Brand brief
- Validated form: company, tagline, industry, mood chips, preferred mark, audience, palette
- Guests may build briefs; their work migrates to the account on registration
- Server-side validation and quota checks on every generation

### 🔷 Six concepts per brief
- Six seeded, original procedural SVG concepts per brief, with inline safe-SVG preview
- Deterministic local engine (`app/Services/LogoGenerator.php`) — the same brief and seed always produce the same concepts

### ✏️ Browser editor
- Brand name/tagline, typeface, lockup (horizontal / vertical / badge), palette slots, tagline and layer visibility
- Light/dark preview; edits save round-trip through the database

### 📦 Safe SVG + PNG export
- Server-rendered, sanitized SVG (allowlist sanitizer strips scripts, event handlers, and unsafe URLs)
- Transparent PNG rendered in the browser canvas and validated server-side (MIME, ≤2 MB, ≤2048 px)
- Export history with re-downloads; every export carries a provenance record (engine, seed, concept, sha256, license)

### 💳 Plans & quotas
- Free Starter / Pro Creator / Agency Studio catalogue with server-side quota enforcement
- Brand-kit ZIP exports on paid tiers (requires the PHP `zip` extension)

### 👤 Accounts & admin
- Registration, login/logout with session regeneration, password reset, profile, password change, account export and deletion
- Admin: dashboard metrics, users, plans, settings, audit log, job queue, contact messages, export moderation
- Public site included: home, features, pricing, FAQ, contact, privacy, terms, canonical/OG meta, `robots.txt`, `sitemap.xml`

---

## 🛠 Tech Stack

| Layer | Technology |
|---|---|
| Backend | Plain PHP 8.1+ (target 8.3+), no framework, no Composer |
| Database | MySQL 8 / MariaDB 10.6+, InnoDB, `utf8mb4`, PDO prepared statements |
| Frontend | Native HTML5, CSS3, vanilla JavaScript |
| Generation | Deterministic local procedural SVG engine; optional external-engine slot (disabled) |
| Exports | Sanitized SVG, transparent PNG (browser canvas, server-validated), brand-kit ZIP |
| Hosting | Apache `mod_rewrite` or Nginx; cPanel/shared-hosting friendly |

---

## 💰 Pricing

Default plan catalogue, priced in ₹ and editable any time in **Admin → Plans**:

|  | **Free Starter** | **Pro Creator** ⭐ Most popular | **Agency Studio** |
|---|---|---|---|
| Price | **₹0** / month | **₹999** / month | **₹2,499** / month |
| Credits | 10 concept generations / month | 100 generations / month | 500 generations / month |
| Exports | Safe SVG, transparent PNG | SVG, transparent PNG, brand-kit ZIP (all lockups) | Everything in Pro Creator |
| Extras | Six concepts per brief, browser editor with light/dark preview, community support | License + provenance record per export, export history and re-downloads, priority email support | Built for teams and client work, priority review queue |

> Multiple brand workspaces and team seat management are listed as *upcoming* in the
> Agency Studio catalogue seed — they are not shipped features yet.

---

## 📦 Installation

Full install, cPanel, HTTPS and cron instructions: see **`SETUP.md`**.

### Requirements
- PHP **8.1+** recommended (target 8.3+), extensions: `pdo_mysql`, `mbstring`, `json`, `fileinfo`, `xml`, `gd`, `curl`, `zip`
- MySQL 8 or MariaDB 10.6+
- Only `public/` may be the web document root

### Quick start (development)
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
#     The wizard locks after a successful install.

# 3. Optional fictional demo data (local only)
php8.3 database/seeds/demo_seed.php

# 4. Run the native test suite
php8.3 tests/run_all.php

# 5. Local dev server (docroot must be public/)
php8.3 -S 127.0.0.1:8099 -t public scripts/dev_server.php
```

Sign in with the administrator email/password created during install. Generated
config lives in `config/config.php` (from `config/config.sample.php`); never commit
real credentials.

---

## 🧪 Demo vs. Full App — Honest Limits

- **No external AI provider is wired.** Generation is a local deterministic
  procedural SVG engine. The admin settings screen exposes a disabled
  external-engine slot with an explicit "not connected" state; no provider success
  is ever simulated. The browser demo runs the same procedural idea in JavaScript.
- **No live payment gateway.** Checkout creates a `pending` `payment_transaction`;
  the webhook records events with signature validation but never completes
  subscriptions. Configure an authorized hosted gateway before charging users.
- **Mail driver defaults to `log`** (`storage/logs/mail.log`); no SMTP account is
  assumed. Switch the driver to `mail` or add SMTP transport in `MailService`
  before production password resets.
- **PNG export renders in the browser canvas**; the server validates the uploaded
  blob. ZIP brand kits require the PHP `zip` extension.
- **Shared-hosting cron constraints**: queue processing and retention cleanup are
  CLI scripts (`scripts/cron/`); on hosts without cron, jobs process on request and
  cleanup only runs when scheduled.
- Legal pages (Privacy/Terms) are drafts for owner review; no legal compliance is claimed.
- The fictional demo account (`database/seeds/demo_seed.php`) must be deleted or its
  password changed before any public deployment.
- Generated marks are original procedural output with a `standard` license record;
  trademark/legal clearance is the owner's responsibility.

---

## 📁 Project Structure

```
ai-logo-generator/
├── public/                  # only this folder may be the web document root
│   ├── index.php            # front controller
│   ├── install.php          # temporary installer wizard (locks after success)
│   ├── .htaccess            # front-controller rewrite + hardening (Apache)
│   └── assets/              # app.css, app.js, editor.js
├── app/
│   ├── Core/                # Db PDO wrapper, Http, Router, Auth, Acl, Session, Security, Validator, View…
│   ├── Services/            # LogoGenerator, SvgSanitizer, QuotaService, ExportService, MailService…
│   ├── Models/              # thin table models (one per table group)
│   ├── Controllers/         # public / auth / app / Admin controllers
│   ├── Middleware/          # RequireLogin, RequireAdmin, JsonOnly
│   └── Views/               # layouts, public/auth/app/admin/errors templates
├── routes/                  # web.php (HTML), api.php (JSON)
├── config/                  # config.sample.php (committed) + config.php (generated)
├── database/
│   ├── schema.sql           # clean-install DDL (26 tables, InnoDB, utf8mb4)
│   ├── migrations/          # 001_initial_schema.sql, 002_reference_seeds.sql
│   ├── seeds/               # plans/palettes/roles; idempotent demo seed
│   └── DICTIONARY.md        # per-table data dictionary
├── demo/index.html          # interactive static demo (GitHub Pages)
├── install/                 # installer helpers + CLI entry point + lock marker
├── storage/                 # PRIVATE: exports/, sessions/, uploads/, logs/, cache/
├── scripts/cron/            # process_jobs.php, cleanup.php
├── tests/                   # bootstrap + 7 test files + run_all.php
├── docs/                    # SCOPE, BACKUP, ROADMAP, API, VERIFICATION
└── SETUP.md                 # full install / cPanel / HTTPS / cron guide
```

Run the tests with `php8.3 tests/run_all.php` — concept generation, SVG sanitizer,
security/ACL, quota math, router, schema, and PHP lint. Schema tests skip
gracefully when no database is configured. Manual checklist: `tests/MANUAL_TESTING.md`.

---

## 🔐 Security Notes

- Bcrypt password hashing; CSRF tokens; HttpOnly/SameSite cookies; rate limits on login/reset
- Parameterized SQL everywhere; object-level ownership checks on briefs, concepts and exports
- SVG allowlist sanitizer strips `script`, `foreignObject`, event handlers, `style`, and javascript: URLs
- Private, random-named storage outside the web root; security headers (CSP, nosniff, frame options, referrer policy)
- Every export records provenance (engine, seed, source concept, sha256) and license kind

---

## 🗺️ Owner Setup Checklist & Roadmap

Before charging real users, the owner still needs to:

- [ ] Integrate an authorized hosted payment gateway (checkout is `pending`-only today)
- [ ] Configure real mail transport (replace the `log` driver)
- [ ] Delete or re-password the fictional demo account; confirm the installer is locked
- [ ] Review Privacy/Terms drafts and trademark-clearance process
- [ ] Schedule cron cleanup/queue scripts; set up backups (`docs/BACKUP.md`)

Roadmap: `docs/ROADMAP.md` · Scope: `docs/SCOPE.md` · API: `docs/API.md` ·
Verification record: `docs/VERIFICATION.md`

---

<div align="center">

**Built by Shubham Bagde** · [Live Demo](https://shubhamgautambagde.github.io/ai-logo-generator/demo/) · [Source](https://github.com/shubhamgautambagde/ai-logo-generator)

</div>
