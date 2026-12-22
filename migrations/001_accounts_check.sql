-- Read-only check before 001_accounts.sql. Every row must say OK in the last column.
--
-- This is ONE query: select the site's database and run the whole file. It returns six rows.
--   check_name  the text in quotes, only a label that says what the row checks
--   found       what was found in the database
--   result      OK, or STOP: then do not run the migration
-- It reads only the server's list of tables and columns, so a different table layout gives STOP, not an error.

SELECT 'database selected' AS check_name, COALESCE(DATABASE(), 'none') AS found, IF(DATABASE() IS NULL, 'STOP', 'OK') AS result
UNION ALL
SELECT 'tables with id_user, login and password (must include users)', COALESCE(GROUP_CONCAT(t.TABLE_NAME), 'none'),
       IF(COALESCE(SUM(t.TABLE_NAME = 'users'), 0) = 1, 'OK', 'STOP')
FROM (
  SELECT TABLE_NAME FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME IN ('id_user', 'login', 'password')
  GROUP BY TABLE_NAME HAVING COUNT(*) = 3
) t
UNION ALL
SELECT 'new tables do not exist yet', COUNT(*), IF(COUNT(*) = 0, 'OK', 'STOP')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('accounts', 'account_members', 'member_scenarios', 'account_invites', 'access_log')
UNION ALL
SELECT 'users has no status / is_platform_admin yet', COUNT(*), IF(COUNT(*) = 0, 'OK', 'STOP')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME IN ('status', 'is_platform_admin')
UNION ALL
SELECT 'users_profiles has the 5 copied columns', COUNT(*), IF(COUNT(*) = 5, 'OK', 'STOP')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users_profiles'
  AND COLUMN_NAME IN ('id_user', 'company_name_user', 'company_field_of_activity', 'email', 'phone')
UNION ALL
SELECT 'next user number is 10000 or lower', COALESCE(MAX(AUTO_INCREMENT), 'unknown'), IF(MAX(AUTO_INCREMENT) <= 10000, 'OK', 'STOP')
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users';
