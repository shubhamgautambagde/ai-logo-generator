# Backup and restore runbook

The application has two data planes: the MySQL/MariaDB database and the private
`storage/` directory (exported assets, logs, session files). Both must be backed up.
`public/` and `app/` code are reproducible from the released ZIP; include them only for
change tracking.

## 1. What to back up

| Path / object | Contents | Frequency |
|---|---|---|
| Database `ai_logo` | Users, plans, subscriptions, transactions, briefs, projects, concepts, layers, exports metadata + provenance, settings, audit log, webhook events, notifications | Daily, after each billing day |
| `storage/private/exports/` | SVG/PNG/ZIP files referenced by `exports.file_path` (sha256 in row) | Daily (only new files change) |
| `storage/private/sessions/` | Session files (can be excluded; users re-authenticate) | Optional |
| `storage/logs/` | `error.log`, `mail.log`, `cron.log` | Weekly archive |
| `config/config.php` | Live DB credentials and env (secret; store encrypted) | On change |
| `storage/cache/` | Regenerable; exclude | — |

Never place backups under `public/`. Keep backups off the same host (remote object
storage, encrypted archive, or cPanel backup feature).

## 2. Database backup (mysqldump)

```bash
# Complete consistent dump (InnoDB):
mysqldump --single-transaction --routines --triggers --set-gtid-purged=OFF \
  -u ai_logo -p ai_logo > backups/ai_logo-$(date +%F).sql.gz.tmp
gzip -f backups/ai_logo-$(date +%F).sql.gz.tmp

# Table inventory and row counts for a quick health check:
mysql -u ai_logo -p ai_logo -e "
SELECT TABLE_NAME, TABLE_ROWS FROM information_schema.TABLES
WHERE TABLE_SCHEMA='ai_logo' ORDER BY TABLE_NAME;"
```

Recommended crontab (daily 02:20, keep 14 days):

```cron
20 2 * * * /usr/bin/mysqldump --single-transaction -u ai_logo -p'SECRET' ai_logo | gzip > /home/USER/backups/ai_logo-$(date +\%F).sql.gz && find /home/USER/backups -name 'ai_logo-*.sql.gz' -mtime +14 -delete
```

Avoid putting the password in a world-readable crontab; use `~/.my.cnf` with `0600`
containing `[client] user=ai_logo password=…`.

## 3. Filesystem backup

```bash
cd /home/USER/ai-logo-generator
tar -czf backups/storage-$(date +%F).tar.gz \
  storage/private/exports storage/logs config/config.php
```

Exclude `storage/private/sessions/*` and `storage/cache/*` unless you need exact
session continuity.

Verify every archive lists its contents (`tar -tzf`, `zcat … | head`) after creation.

## 4. Restore drill (practice before an incident)

1. Provision a fresh empty database `ai_logo_restore` and database user.
2. Restore schema + data:
   ```bash
   gunzip < ai_logo-YYYY-MM-DD.sql.gz | mysql -u restore -p ai_logo_restore
   ```
3. Restore files:
   ```bash
   mkdir -p storage/private storage/logs
   tar -xzf storage-YYYY-MM-DD.tar.gz -C /path/to/ai-logo-generator
   ```
4. Point `config/config.php` at the restored database (keep the original file aside).
5. Run health checks:
   ```bash
   php8.3 tests/SchemaTest.php 2>/dev/null || php8.3 tests/run_all.php
   ```
   Then manually confirm: admin login, one brief opens, concept SVGs render,
   an old export downloads, settings page loads.
6. Verify file references match rows:
   ```sql
   SELECT e.id, e.file_path, e.sha256 FROM exports e
   LEFT JOIN storage_files_check v ON v.path = CONCAT('storage/private/', e.file_path)
   ```
   (Operator check: every `exports.file_path` exists under `storage/private/exports/`.)
7. Re-run `scripts/cron/cleanup.php` once; rotate any stale session cookie names in
   `config/config.php` after a full restore.

## 5. Retention and data-lifecycle notes

- Soft-deleted accounts (`users.status = 'deleted'`) are anonymized by `cleanup.php`
  after 30 days: email replaced, password hash cleared.
- Expired password-reset tokens, expired sessions and stale rate-limit rows are purged
  daily by `cleanup.php`.
- `webhook_events` keep payloads for reconciliation; prune >180-day `processed_at`
  rows in a future backup policy (see `docs/ROADMAP.md`).
- Export files are never deleted automatically by the application; admin moderation
  removes records, and a housekeeping task should orphan-delete unreferenced files.

## 6. Disaster checklist

- [ ] TLS certificate and web server config documented outside the server.
- [ ] Latest dump restores on a scratch database at least once per release.
- [ ] `config/config.php` backup encrypted; old archives removed securely.
- [ ] Demo/seed accounts removed from production backups before export.
