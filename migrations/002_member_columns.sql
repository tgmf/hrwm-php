-- 002: who created what. Only adds empty columns: the code that is live now keeps working after it.
-- Run 002_member_columns_check.sql first and take a backup. Order and rollback: migrations/README.md

-- Guard: in a wrong database these fail with "unknown table/column" before anything is changed. Stop if they do.
SELECT id_account FROM accounts LIMIT 0;
SELECT id_user FROM schedules LIMIT 0;
SELECT id_user FROM analytics_templates LIMIT 0;
SELECT id_user FROM gamification_configs LIMIT 0;
SELECT id_user FROM bulk_messages LIMIT 0;
SELECT id_user FROM subscriber_groups LIMIT 0;
SELECT storage_url FROM media_library LIMIT 0;

-- The person who created the row (users.id_user). NULL for everything made before: only owners and managers of the
-- whole account may change those, unless a scenario that uses them is granted
ALTER TABLE schedules ADD COLUMN created_by INT NULL;
ALTER TABLE analytics_templates ADD COLUMN created_by INT NULL;
ALTER TABLE gamification_configs ADD COLUMN created_by INT NULL;
ALTER TABLE bulk_messages ADD COLUMN created_by INT NULL;
ALTER TABLE subscriber_groups ADD COLUMN created_by INT NULL;

-- The account that uploaded the file first; the library itself is still shared
ALTER TABLE media_library ADD COLUMN id_account INT NULL;
