# Routes, API and permissions reference

Base URL: the site root (e.g. `https://logo.example.test`). HTML routes return rendered
pages or redirects; `/api/*` and `/webhooks/*` return JSON. State-changing browser
requests require a CSRF token (form field `csrf_token`, header `X-CSRF-Token` for Fetch).

## 1. Conventions

### JSON envelope

Success:

```json
{ "data": { ... } }
```

Error:

```json
{ "error": { "code": "validation_failed", "message": "Please correct the brief form.", "errors": { "company_name": ["..."] } } }
```

| HTTP | Meaning in this app |
|---|---|
| 200 | OK |
| 201 | Created (export, brief, transaction record) |
| 302 | Redirect (HTML flow after POST/logout) |
| 401 | Unauthenticated (redirects to login for HTML; JSON `unauthenticated`) |
| 403 | Authenticated but forbidden (ownership/role); `forbidden` |
| 404 | Not found or not owned by caller (`not_found`) |
| 419 | CSRF token missing/invalid (`csrf_invalid`) |
| 402 | Quota exhausted (`quota_exceeded`) |
| 422 | Validation failed (`validation_failed`) |
| 429 | Rate limited (`rate_limited`) |
| 500 | Server error; production hides details (`internal_error`) |

### Roles and grants (`App\Core\Acl`)

| Permission | guest | user | admin |
|---|:-:|:-:|:-:|
| public pages (home, features, pricing, faq, contact, privacy, terms) | ✓ | ✓ | ✓ |
| create/read own brand briefs, concepts (guest rows by `guest_id`) | ✓ | ✓ | ✓ |
| generate concepts (quota enforced) | ✓ | ✓ | ✓ |
| use editor, read own layers | – | ✓ | ✓ |
| create/download own exports (quota enforced) | ✓ (daily cap) | ✓ (plan credits) | ✓ |
| view billing plans/history | – | ✓ | ✓ |
| edit own profile, change password, export/delete own account | – | ✓ | ✓ |
| admin dashboard, users, plans, settings, audit, jobs, moderation | – | – | ✓ |

Object-level checks: every record query filters by `user_id = :uid OR guest_id = :gid`;
admin screens operate across rows but log every mutation to `audit_logs`.

## 2. HTML routes (`routes/web.php`)

| Method | Path | Auth | Permission / notes |
|---|---|---|---|
| GET | `/` | public | Landing page |
| GET | `/features` | public | Feature overview |
| GET | `/pricing` | public | Plan comparison (gateway state shown) |
| GET | `/faq` | public | FAQ |
| GET/POST | `/contact` | public | Contact form; POST validates `name,email,subject,body(10–4000)` |
| GET | `/privacy`, `/terms` | public | Draft legal pages (noindexed) |
| GET | `/auth/register`, POST `/auth/register` | guest only | Validator: name, email, password ≥10 with letter+digit, confirm match; migrates guest rows |
| GET | `/auth/login`, POST `/auth/login` | guest only | Rate-limited (5 / 300 s); session regenerated on login |
| POST | `/auth/logout` | login | Destroys session, records audit |
| GET/POST | `/auth/forgot-password` | public | Rate-limited; token hashed in DB; mail logged locally |
| GET/POST | `/auth/reset-password` | public | Requires valid unused unexpired token |
| GET | `/app/dashboard` | login | RequireLogin middleware; metrics from own data |
| GET | `/app/briefs` | public (guest rows visible) | Own brief list + pagination |
| GET | `/app/briefs/new` | public | Brief form |
| POST | `/app/briefs` | public | Validated brief + synchronous generation; JSON accepted via `wantsJson()` |
| GET | `/app/briefs/{id}` | ownership | Brief detail + projects |
| GET | `/app/concepts/{projectId}` | ownership | Gallery with inline safe SVG |
| GET | `/app/editor/{projectId}` | ownership | Editor page (light/dark client toggle) |
| GET | `/app/exports` | ownership | Export history |
| POST | `/app/exports` | ownership | No-JS fallback: create SVG export |
| GET | `/app/exports/{id}/download/{format}` | ownership | `svg` or `png`; streams from private storage; safe-path check |
| GET | `/app/billing/plans` | login | Plan catalogue + quota state |
| POST | `/app/billing/checkout` | login | Stores `pending` transaction when gateway disabled; never marks paid |
| GET | `/app/billing/history` | login | Transactions + usage events |
| GET/POST | `/app/profile`, POST `/app/profile/password`, GET `/app/profile/export`, POST `/app/profile/delete` | login | Own profile; data export; soft delete |
| GET | `/admin` | admin | RequireAdmin; operational dashboard |
| GET/POST | `/admin/users`, `/admin/users/{id}` | admin | List/search/filter; role/status changes audited |
| GET/POST | `/admin/plans`, `/admin/plans/{id}` | admin | Plan catalogue; server-side quota source |
| GET/POST | `/admin/settings`, POST `/admin/settings/provider-test` | admin | Settings map; provider test returns disabled/local state explicitly |
| GET | `/admin/audit` | admin | Filterable audit log |
| GET | `/admin/jobs`, POST `/admin/jobs/{id}/retry` | admin | Queue + generation jobs |
| GET | `/admin/messages` | admin | Contact submissions |
| GET | `/admin/exports`, POST `/admin/exports/{id}/delete` | admin | Moderation list; destructive action confirmed + logged |

## 3. JSON / AJAX routes (`routes/api.php`)

| Method | Path | CSRF | Request | Response / failure |
|---|---|:-:|---|---|
| POST | `/api/generate` | yes | JSON: `company_name` (2–40 letters/spaces), `tagline?`, `industry` (fixed list), `mood[]` (fixed list), `symbol_style` (fixed list), `audience?`, `palette_id?` | 201 `{data:{brief_id, project_id, job_id, concept_count}}`; 422 field errors; 402 quota; 419 CSRF |
| GET | `/api/concepts/{projectId}` | no | – | 200 `{data:{project, concepts:[{id,title,style_key,svg}]}}`; 404 if not owned |
| POST | `/api/concepts/{projectId}/{id}/select` | yes | – | 200 `{data:{selected_concept_id}}`; 404 cross-tenant |
| GET | `/api/concepts/{id}/svg` | no | – | `image/svg+xml` sanitized SVG; 403/404 on ownership failure |
| GET | `/api/editor/{projectId}/state` | no | – | Project, selected concept, layers, current SVG, config |
| POST | `/api/editor/{projectId}/state` | yes | `name,tagline,font,lockup,palette_colors[],show_tagline,hidden_layers[],style_key` | 200 `{data:{svg,layers,config}}`; 422 invalid; persists layers + project config |
| POST | `/api/export/prepare` | yes | `project_id, concept_id?, format=svg|png` | SVG: 201 `{data:{id,format,download_url,remaining}}`; PNG: readiness payload, then upload; 402 quota |
| POST | `/api/export/png` | yes | multipart `project_id, concept_id?, png` (PNG ≤2 MB, ≤2048 px, finfo-verified) | 201 `{data:{id,download_url,remaining}}`; 422 invalid file; 402 quota |
| POST | `/webhooks/payments` | **no** (signature verified instead) | Raw JSON; header `X-Signature`, `X-Event-Id` | 200 `{data:{received:true,processed:false,reason}}`; records `webhook_events`; no subscription change without valid signature and enabled gateway |

### Export provenance shape (`exports.provenance`)

```json
{
  "engine": "local_svg",
  "generated_at": "2026-12-22T15:03:00Z",
  "project_id": 6,
  "concept_id": 11,
  "concept_title": "Monogram I",
  "seed": 37297,
  "style_key": "monogram",
  "format": "svg",
  "sha256": "8c7647…",
  "license": "standard",
  "note": "Original procedural SVG; verify marks against your jurisdiction before trademark filing."
}
```

## 4. Data and entity map (summary)

Full dictionary: `database/DICTIONARY.md`. Core relations:

- `users 1—1 workspaces` (owner) ; `workspaces M—N users` via `workspace_members`
- `users 1—N brand_briefs / logo_projects / exports / payment_transactions / usage_events`
- `brand_briefs 1—N logo_projects 1—N concepts 1—N logo_layers`
- `concepts 1—N exports` ; `palettes 1—N brand_briefs (preferred)`
- `plans 1—N subscriptions / users (plan_id)` ; `plans` flags gate export formats
- `generation_jobs N—1 brand_briefs/project`; `job_queue` generic queue; `webhook_events` idempotent by `(provider,event_ref)`
- `audit_logs` references `entity_type + entity_id`; `notifications` per user; `auth_sessions` server-side session record.

## 5. Server-side enforcement points

- Quota: `App\Services\QuotaService` (guest: daily counters from `generation_jobs`/`exports`;
  users: plan credits via `usage_events`); `assertAvailable()` throws 402 before creation.
- Ownership: model `owned()` methods with `user_id = :uid OR guest_id = :gid`; middleware
  gates route groups; JSON handlers return 404 instead of leaking existence.
- SVG safety: `App\Services\SvgSanitizer` (DOMDocument allowlist) applied on build and
  before storage; no `script`, `foreignObject`, `on*` handlers, inline `style`, or
  scripted `href`/`xlink:href`.
- Uploads: `finfo` MIME, byte size, pixel dimensions; random names; stored outside web root.
- CSRF: `Session::checkCsrf()` on all unsafe routes except the signature-verified webhook.
- Rate limits: login and password-reset buckets in `rate_limits` (`App\Services\RateLimiter`).
