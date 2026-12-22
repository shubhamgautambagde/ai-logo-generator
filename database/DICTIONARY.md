# Data dictionary (summary)

Conventions: every table has `created_at` (UTC DATETIME); money uses `DECIMAL(10,2)` plus a `currency` ISO code; no floats are used for billing. Soft-delete: `users.status = 'deleted'` with `deleted_at`. Guest rows carry `guest_id` (session token) and nullable `user_id`; on registration they migrate to the account.

| Table | Purpose | Key columns |
|---|---|---|
| `users` | Accounts; role user/admin; plan link; credit balance | email unique, password_hash, status, plan_id FK, credits_balance |
| `plans` | Public/private plan catalogue; monthly credit allowance | slug unique, price_monthly, currency, credits_per_month, export_* flags |
| `subscriptions` | Current/historical plan state; provider ref empty until a gateway exists | status none/trialing/active/canceled/past_due, provider, provider_ref |
| `payment_transactions` | Money events; pending rows never auto-completed | provider, provider_ref, amount DECIMAL, currency, status, payload JSON (redacted) |
| `usage_events` | Credit ledger; negative deltas on consumption | event_type generation/export/grant/purchase, credits_delta, balance_after, ref_type/ref_id |
| `roles` / `permissions` / `role_permissions` | RBAC reference data; app enforces `Acl` map | slug unique, junction PK(role_id,permission_id) |
| `workspaces` / `workspace_members` | Tenant isolation root; one personal workspace per user at MVP | owner_user_id FK; unique(workspace_id,user_id) |
| `auth_sessions` | Server-side record of logins for the security panel | session_hash unique, ip, user_agent, expires_at |
| `password_reset_tokens` | Single-use reset tokens; hash only | token_hash unique, expires_at, used_at |
| `settings` | Key/value site + provider configuration; secrets redacted in UI/logs | skey unique |
| `audit_logs` | Append-only security/state-change trail | action, entity_type, entity_id, ip, detail JSON |
| `notifications` | In-app messages | user_id FK, type, title, body, read_at |
| `webhook_events` | Inbound provider events; signature_valid flag; idempotency key | provider, event_ref unique(provider,event_ref) |
| `rate_limits` | Login/reset/public endpoint throttling | bucket, identity unique, hits, expires_at |
| `job_queue` | Generic retriable background jobs | status pending/running/succeeded/failed, attempts, run_after |
| `generation_jobs` | Product-specific logo generation jobs | brief_id FK, project_id FK, engine local_svg, seed, result_count |
| `brand_briefs` | Inputs: company, industry, mood chips, palette, symbol preference | company_name, industry, mood JSON, symbol_style, preferred_palette_id FK, status |
| `logo_projects` | One project per brief; holds editor config snapshot | brief_id FK, selected_concept_id, config JSON, status |
| `concepts` | Generated design alternatives for a project | project_id FK, seq_no unique(project,seq), seed, style_key, summary JSON |
| `logo_layers` | Editable building blocks per concept | concept_id FK, layer_type text/shape/decoration, z_index, visible, attrs JSON, content |
| `palettes` | System + saved color sets | colors JSON (4–6 hex), is_system, creator_user_id |
| `exports` | Provenance-bearing output records; files live outside web root | project_id/concept_id/user_id FK, format svg/png/zip, sha256, provenance JSON, license_kind |
| `contact_messages` | Public contact form inbox | name, email, subject, body, status |

**Indexes** cover FKs, status columns, `(user_id, created_at)` listing queries and unique business keys. Retention: expired reset tokens/rate rows are purged by `scripts/cron/cleanup.php`; audit logs and exports follow the documented owner retention policy (default: retain account lifetime, delete with account on request).
