-- Read-only check before 001_accounts.sql. Select the site's database and run the whole file.
--
-- Good result: the first query says OK next to the name of the site's database, and the other four return nothing.
-- Anything else, an error included: do not run the migration.
-- It reads the site's own tables and not information_schema: phpMyAdmin may switch to a database a query mentions.

SELECT
  DATABASE() AS selected_database,
  (SELECT COUNT(CONCAT(login, password)) FROM users) AS logins,
  (SELECT COALESCE(MAX(id_user), 0) FROM users) AS highest_user_number,
  (SELECT COUNT(CONCAT_WS('', id_user, company_name_user, company_field_of_activity, email, phone)) FROM users_profiles) AS profiles,
  IF((SELECT COALESCE(MAX(id_user), 0) FROM users) < 10000, 'OK', 'STOP') AS result;

-- These must return nothing: the migration has not been run, and its names are free
SHOW TABLES LIKE 'account%';
SHOW TABLES LIKE 'member_scenarios';
SHOW TABLES LIKE 'access_log';
SHOW COLUMNS FROM users WHERE Field IN ('status', 'is_platform_admin');
