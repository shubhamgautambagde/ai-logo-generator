-- Reference seed data (fictional). Safe to re-run: rows are keyed on unique slugs.
-- Prices are examples in INR; the owner changes them in Admin > Plans.

INSERT INTO roles (slug, name, created_at) VALUES
 ('user', 'Creator', NOW()),
 ('admin', 'Administrator', NOW())
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO permissions (slug, name) VALUES
 ('dashboard.view', 'View own dashboard'),
 ('brief.create', 'Create brand briefs'),
 ('brief.view', 'View own briefs'),
 ('concept.view', 'View own concepts'),
 ('concept.generate', 'Generate concepts'),
 ('editor.use', 'Use the SVG editor'),
 ('export.create', 'Create exports'),
 ('export.download', 'Download own exports'),
 ('billing.view', 'View plan and usage'),
 ('profile.edit', 'Edit own profile'),
 ('admin.view', 'View admin dashboard'),
 ('admin.users', 'Manage users'),
 ('admin.plans', 'Manage plans'),
 ('admin.settings', 'Manage settings'),
 ('admin.audit', 'View audit log'),
 ('admin.jobs', 'Manage jobs'),
 ('admin.moderate', 'Moderate exports and messages')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.slug = 'user' AND p.slug IN (
 'dashboard.view','brief.create','brief.view','concept.view','concept.generate',
 'editor.use','export.create','export.download','billing.view','profile.edit')
ON DUPLICATE KEY UPDATE role_id = VALUES(role_id);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.slug = 'admin'
ON DUPLICATE KEY UPDATE role_id = VALUES(role_id);

INSERT INTO plans (slug, name, price_monthly, currency, credits_per_month, features, export_svg, export_png, export_zip, sort_order, is_active, created_at, updated_at) VALUES
 ('free', 'Free Starter', 0.00, 'INR', 10,
  JSON_ARRAY('10 concept generations / month','Safe SVG export','Transparent PNG export','Community support'),
  1, 1, 0, 1, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE name = VALUES(name), price_monthly = VALUES(price_monthly), credits_per_month = VALUES(credits_per_month);

INSERT INTO plans (slug, name, price_monthly, currency, credits_per_month, features, export_svg, export_png, export_zip, sort_order, is_active, created_at, updated_at) VALUES
 ('pro', 'Pro Creator', 999.00, 'INR', 100,
  JSON_ARRAY('100 generations / month','SVG + transparent PNG exports','Brand-kit ZIP (all lockups)','Priority email support','Editable typography presets'),
  1, 1, 1, 2, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE name = VALUES(name), price_monthly = VALUES(price_monthly), credits_per_month = VALUES(credits_per_month);

INSERT INTO plans (slug, name, price_monthly, currency, credits_per_month, features, export_svg, export_png, export_zip, sort_order, is_active, created_at, updated_at) VALUES
 ('business', 'Agency Studio', 2499.00, 'INR', 500,
  JSON_ARRAY('500 generations / month','Everything in Pro','Multiple brand workspaces (upcoming)','Team seat management (upcoming)','Priority review queue'),
  1, 1, 1, 3, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE name = VALUES(name), price_monthly = VALUES(price_monthly), credits_per_month = VALUES(credits_per_month);

INSERT INTO palettes (name, colors, is_system, status, created_at) VALUES
 ('Indigo Night',   JSON_ARRAY('#4f46e5','#7c3aed','#1e1b4b','#f8fafc','#6366f1'), 1, 'active', NOW()),
 ('Forest Calm',    JSON_ARRAY('#166534','#22c55e','#052e16','#f0fdf4','#86efac'), 1, 'active', NOW()),
 ('Ember Mark',     JSON_ARRAY('#c2410c','#f97316','#431407','#fff7ed','#fdba74'), 1, 'active', NOW()),
 ('Ocean Line',     JSON_ARRAY('#0e7490','#06b6d4','#083344','#ecfeff','#67e8f9'), 1, 'active', NOW()),
 ('Slate Mono',     JSON_ARRAY('#334155','#0f172a','#94a3b8','#f8fafc','#475569'), 1, 'active', NOW()),
 ('Rose Studio',    JSON_ARRAY('#be185d','#ec4899','#500724','#fdf2f8','#f9a8d4'), 1, 'active', NOW())
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO settings (skey, svalue, sgroup, updated_at) VALUES
 ('site.name', 'AI Logo Generator', 'general', NOW()),
 ('site.brand_color', '#4f46e5', 'general', NOW()),
 ('provider.image_engine', 'local', 'provider', NOW()),
 ('maintenance.enabled', '0', 'general', NOW())
ON DUPLICATE KEY UPDATE svalue = VALUES(svalue);
