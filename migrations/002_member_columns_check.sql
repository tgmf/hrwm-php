-- Read-only check before 002_member_columns.sql. Select the site's database and run the whole file.
--
-- Good result: the first query says OK next to the name of the site's database, and the other seven return nothing.
-- Anything else, an error included: do not run the migration.

SELECT
  DATABASE() AS selected_database,
  (SELECT COUNT(*) FROM accounts) AS accounts,
  (SELECT COUNT(DISTINCT id_account) FROM account_members WHERE role = 'owner') AS accounts_with_owner,
  (SELECT COUNT(id_user) FROM schedules)
    + (SELECT COUNT(id_user) FROM analytics_templates)
    + (SELECT COUNT(id_user) FROM gamification_configs)
    + (SELECT COUNT(id_user) FROM bulk_messages)
    + (SELECT COUNT(id_user) FROM subscriber_groups)
    + (SELECT COUNT(storage_url) FROM media_library) AS existing_rows,
  IF((SELECT COUNT(*) FROM accounts) > 0
     AND (SELECT COUNT(*) FROM accounts) = (SELECT COUNT(DISTINCT id_account) FROM account_members WHERE role = 'owner'),
     'OK', 'STOP') AS result;

-- These must return nothing: the new columns do not exist yet
SHOW COLUMNS FROM schedules LIKE 'created_by';
SHOW COLUMNS FROM analytics_templates LIKE 'created_by';
SHOW COLUMNS FROM gamification_configs LIKE 'created_by';
SHOW COLUMNS FROM bulk_messages LIKE 'created_by';
SHOW COLUMNS FROM subscriber_groups LIKE 'created_by';
SHOW COLUMNS FROM media_library LIKE 'id_account';

-- This too: a login made from an invite fills only the columns listed here, so any other must have a default
SHOW COLUMNS FROM users WHERE `Null` = 'NO' AND `Default` IS NULL AND Extra NOT LIKE '%auto_increment%'
  AND Field NOT IN ('login', 'password', 'ip', 'rights', 'id_user_tg');
