-- ============================================================================
-- AI Logo Generator — clean-install schema
-- Target: MySQL 8+ / MariaDB 10.6+, InnoDB, utf8mb4. Forward-only DDL.
-- Run against an EMPTY database owned by the least-privileged app user.
-- The installer never drops an existing database; this file is for clean installs.
-- All timestamps are stored in UTC; display timezone is applied per user.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- Identity, roles and workspaces
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug        VARCHAR(40) NOT NULL,
  name        VARCHAR(80) NOT NULL,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug        VARCHAR(60) NOT NULL,
  name        VARCHAR(120) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_permissions_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id        BIGINT UNSIGNED NOT NULL,
  permission_id  BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  KEY idx_rp_permission (permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plans (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug                VARCHAR(40) NOT NULL,
  name                VARCHAR(80) NOT NULL,
  price_monthly       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency            VARCHAR(3) NOT NULL DEFAULT 'INR',
  credits_per_month   INT NOT NULL DEFAULT 0,
  features            JSON NULL,
  export_svg          TINYINT(1) NOT NULL DEFAULT 1,
  export_png          TINYINT(1) NOT NULL DEFAULT 1,
  export_zip          TINYINT(1) NOT NULL DEFAULT 0,
  sort_order          INT NOT NULL DEFAULT 0,
  is_active           TINYINT(1) NOT NULL DEFAULT 1,
  created_at          DATETIME NOT NULL,
  updated_at          DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_plans_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id     BIGINT UNSIGNED NULL,
  email            VARCHAR(190) NOT NULL,
  password_hash    VARCHAR(255) NOT NULL,
  full_name        VARCHAR(120) NOT NULL,
  role             VARCHAR(20) NOT NULL DEFAULT 'user',
  status           VARCHAR(20) NOT NULL DEFAULT 'active',
  plan_id          BIGINT UNSIGNED NULL,
  credits_balance  INT NOT NULL DEFAULT 0,
  locale           VARCHAR(10) NOT NULL DEFAULT 'en',
  timezone         VARCHAR(64) NOT NULL DEFAULT 'UTC',
  email_verified_at DATETIME NULL,
  last_login_at    DATETIME NULL,
  created_at       DATETIME NOT NULL,
  updated_at       DATETIME NOT NULL,
  deleted_at       DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_status (status),
  KEY idx_users_plan (plan_id),
  KEY idx_users_created (created_at),
  CONSTRAINT fk_users_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS workspaces (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  owner_user_id BIGINT UNSIGNED NULL,
  name          VARCHAR(120) NOT NULL,
  plan_id       BIGINT UNSIGNED NULL,
  status        VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at    DATETIME NOT NULL,
  updated_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_ws_owner (owner_user_id),
  CONSTRAINT fk_ws_owner FOREIGN KEY (owner_user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_ws_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users ADD CONSTRAINT fk_users_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS workspace_members (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id  BIGINT UNSIGNED NOT NULL,
  user_id       BIGINT UNSIGNED NOT NULL,
  role          VARCHAR(20) NOT NULL DEFAULT 'member',
  created_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ws_member (workspace_id, user_id),
  KEY idx_wsm_user (user_id),
  CONSTRAINT fk_wsm_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  CONSTRAINT fk_wsm_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscriptions (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id               BIGINT UNSIGNED NOT NULL,
  plan_id               BIGINT UNSIGNED NOT NULL,
  status                VARCHAR(20) NOT NULL DEFAULT 'none',
  provider              VARCHAR(40) NOT NULL DEFAULT 'none',
  provider_ref          VARCHAR(140) NULL,
  current_period_end    DATETIME NULL,
  created_at            DATETIME NOT NULL,
  updated_at            DATETIME NOT NULL,
  canceled_at           DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_sub_user (user_id),
  KEY idx_sub_plan (plan_id),
  KEY idx_sub_status (status),
  CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_sub_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_transactions (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id          BIGINT UNSIGNED NOT NULL,
  provider         VARCHAR(40) NOT NULL DEFAULT 'none',
  provider_ref     VARCHAR(140) NULL,
  amount           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency         VARCHAR(3) NOT NULL DEFAULT 'INR',
  status           VARCHAR(20) NOT NULL DEFAULT 'pending',
  description      VARCHAR(160) NULL,
  payload          JSON NULL,
  created_at       DATETIME NOT NULL,
  updated_at       DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_pt_user (user_id, created_at),
  KEY idx_pt_status (status),
  CONSTRAINT fk_pt_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usage_events (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         BIGINT UNSIGNED NULL,
  workspace_id    BIGINT UNSIGNED NULL,
  event_type      VARCHAR(40) NOT NULL,
  credits_delta   INT NOT NULL DEFAULT 0,
  balance_after   INT NULL,
  ref_type        VARCHAR(40) NULL,
  ref_id          BIGINT UNSIGNED NULL,
  created_at      DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_ue_user_type (user_id, event_type, created_at),
  KEY idx_ue_type (event_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Sessions, resets, audit, notifications, settings
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS auth_sessions (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         BIGINT UNSIGNED NOT NULL,
  session_hash    VARCHAR(64) NOT NULL,
  ip              VARCHAR(45) NOT NULL,
  user_agent      VARCHAR(255) NOT NULL DEFAULT '',
  last_active_at  DATETIME NOT NULL,
  created_at      DATETIME NOT NULL,
  expires_at      DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_session_hash (session_hash),
  KEY idx_as_user (user_id, expires_at),
  CONSTRAINT fk_as_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     BIGINT UNSIGNED NOT NULL,
  token_hash  VARCHAR(64) NOT NULL,
  expires_at  DATETIME NOT NULL,
  used_at     DATETIME NULL,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reset_token (token_hash),
  KEY idx_reset_user (user_id),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  skey        VARCHAR(120) NOT NULL,
  svalue      TEXT NULL,
  sgroup      VARCHAR(40) NOT NULL DEFAULT 'general',
  updated_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_settings_key (skey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       BIGINT UNSIGNED NULL,
  action        VARCHAR(80) NOT NULL,
  entity_type   VARCHAR(60) NOT NULL DEFAULT '',
  entity_id     BIGINT UNSIGNED NULL,
  ip            VARCHAR(45) NOT NULL DEFAULT '',
  detail        JSON NULL,
  created_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_audit_entity (entity_type, entity_id),
  KEY idx_audit_user (user_id, created_at),
  KEY idx_audit_action (action),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     BIGINT UNSIGNED NOT NULL,
  type        VARCHAR(40) NOT NULL DEFAULT 'info',
  title       VARCHAR(160) NOT NULL,
  body        TEXT NULL,
  read_at     DATETIME NULL,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_notif_user (user_id, read_at, created_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_events (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  provider        VARCHAR(40) NOT NULL,
  event_ref       VARCHAR(160) NULL,
  payload         MEDIUMTEXT NULL,
  signature_valid TINYINT(1) NOT NULL DEFAULT 0,
  processed_at    DATETIME NULL,
  created_at      DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_webhook_ref (provider, event_ref),
  KEY idx_webhook_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  bucket        VARCHAR(120) NOT NULL,
  identity      VARCHAR(160) NOT NULL,
  hits          INT NOT NULL DEFAULT 1,
  window_start  DATETIME NOT NULL,
  expires_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rate_bucket_identity (bucket, identity),
  KEY idx_rate_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Jobs (generic queue + product-specific generation jobs)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS job_queue (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_type      VARCHAR(60) NOT NULL,
  status        VARCHAR(20) NOT NULL DEFAULT 'pending',
  payload       JSON NULL,
  result        JSON NULL,
  attempts      INT NOT NULL DEFAULT 0,
  max_attempts  INT NOT NULL DEFAULT 3,
  run_after     DATETIME NULL,
  locked_at     DATETIME NULL,
  last_error    VARCHAR(255) NULL,
  created_at    DATETIME NOT NULL,
  started_at    DATETIME NULL,
  finished_at   DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_queue_status (status, run_after)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS generation_jobs (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brief_id      BIGINT UNSIGNED NOT NULL,
  project_id    BIGINT UNSIGNED NULL,
  status        VARCHAR(20) NOT NULL DEFAULT 'queued',
  engine        VARCHAR(40) NOT NULL DEFAULT 'local_svg',
  seed          BIGINT NOT NULL DEFAULT 0,
  attempts      INT NOT NULL DEFAULT 0,
  result_count  INT NOT NULL DEFAULT 0,
  last_error    VARCHAR(255) NULL,
  created_at    DATETIME NOT NULL,
  started_at    DATETIME NULL,
  finished_at   DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_genjob_status (status, created_at),
  KEY idx_genjob_brief (brief_id),
  KEY idx_genjob_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Product core: briefs, projects, concepts, layers, palettes, exports
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS palettes (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name           VARCHAR(80) NOT NULL,
  colors         JSON NOT NULL,
  creator_user_id BIGINT UNSIGNED NULL,
  is_system      TINYINT(1) NOT NULL DEFAULT 0,
  status         VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at     DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_palette_status (status),
  CONSTRAINT fk_palette_creator FOREIGN KEY (creator_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS brand_briefs (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id        BIGINT UNSIGNED NULL,
  user_id             BIGINT UNSIGNED NULL,
  guest_id            VARCHAR(64) NULL,
  company_name        VARCHAR(120) NOT NULL,
  tagline             VARCHAR(200) NULL,
  industry            VARCHAR(60) NOT NULL,
  mood                JSON NULL,
  symbol_style        VARCHAR(40) NOT NULL DEFAULT 'abstract',
  audience            VARCHAR(160) NULL,
  preferred_palette_id BIGINT UNSIGNED NULL,
  brief_data          JSON NULL,
  status              VARCHAR(20) NOT NULL DEFAULT 'draft',
  created_at          DATETIME NOT NULL,
  updated_at          DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_brief_user (user_id, status),
  KEY idx_brief_guest (guest_id),
  KEY idx_brief_ws (workspace_id),
  CONSTRAINT fk_brief_palette FOREIGN KEY (preferred_palette_id) REFERENCES palettes (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS logo_projects (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brief_id            BIGINT UNSIGNED NOT NULL,
  workspace_id        BIGINT UNSIGNED NULL,
  user_id             BIGINT UNSIGNED NULL,
  guest_id            VARCHAR(64) NULL,
  name                VARCHAR(160) NOT NULL,
  status              VARCHAR(20) NOT NULL DEFAULT 'draft',
  selected_concept_id BIGINT UNSIGNED NULL,
  config              JSON NULL,
  created_at          DATETIME NOT NULL,
  updated_at          DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_proj_brief (brief_id),
  KEY idx_proj_user (user_id, status),
  KEY idx_proj_guest (guest_id),
  CONSTRAINT fk_proj_brief FOREIGN KEY (brief_id) REFERENCES brand_briefs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE generation_jobs
  ADD CONSTRAINT fk_genjob_brief FOREIGN KEY (brief_id) REFERENCES brand_briefs (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_genjob_project FOREIGN KEY (project_id) REFERENCES logo_projects (id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS concepts (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id     BIGINT UNSIGNED NOT NULL,
  seq_no         INT NOT NULL,
  title          VARCHAR(120) NOT NULL,
  seed           BIGINT NOT NULL DEFAULT 0,
  engine_version VARCHAR(20) NOT NULL DEFAULT '1.0',
  style_key      VARCHAR(40) NOT NULL DEFAULT 'abstract',
  summary        JSON NULL,
  status         VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at     DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_concept_seq (project_id, seq_no),
  KEY idx_concept_project (project_id),
  CONSTRAINT fk_concept_project FOREIGN KEY (project_id) REFERENCES logo_projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS logo_layers (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  concept_id   BIGINT UNSIGNED NOT NULL,
  layer_type   VARCHAR(20) NOT NULL DEFAULT 'shape',
  name         VARCHAR(80) NOT NULL,
  z_index      INT NOT NULL DEFAULT 0,
  visible      TINYINT(1) NOT NULL DEFAULT 1,
  attrs        JSON NULL,
  content      TEXT NULL,
  created_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_layer_concept (concept_id, z_index),
  CONSTRAINT fk_layer_concept FOREIGN KEY (concept_id) REFERENCES concepts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exports (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id     BIGINT UNSIGNED NOT NULL,
  concept_id     BIGINT UNSIGNED NULL,
  user_id        BIGINT UNSIGNED NULL,
  workspace_id   BIGINT UNSIGNED NULL,
  guest_id       VARCHAR(64) NULL,
  format         VARCHAR(10) NOT NULL,
  width          INT NOT NULL DEFAULT 512,
  height         INT NOT NULL DEFAULT 512,
  file_path      VARCHAR(255) NOT NULL,
  file_size      INT NULL,
  sha256         CHAR(64) NULL,
  provenance     JSON NULL,
  license_kind   VARCHAR(30) NOT NULL DEFAULT 'standard',
  status         VARCHAR(20) NOT NULL DEFAULT 'ready',
  created_at     DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_export_user (user_id, created_at),
  KEY idx_export_guest (guest_id),
  KEY idx_export_project (project_id),
  KEY idx_export_concept (concept_id),
  CONSTRAINT fk_export_project FOREIGN KEY (project_id) REFERENCES logo_projects (id) ON DELETE CASCADE,
  CONSTRAINT fk_export_concept FOREIGN KEY (concept_id) REFERENCES concepts (id) ON DELETE SET NULL,
  CONSTRAINT fk_export_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(120) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  subject    VARCHAR(160) NOT NULL,
  body       TEXT NOT NULL,
  status     VARCHAR(20) NOT NULL DEFAULT 'new',
  ip         VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_contact_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
