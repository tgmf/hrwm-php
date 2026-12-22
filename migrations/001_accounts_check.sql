-- Read-only check before 001_accounts.sql. Every row must say OK in the last column.

SELECT 'new tables do not exist yet' AS check_name, COUNT(*) AS found, IF(COUNT(*) = 0, 'OK', 'STOP') AS result
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('accounts', 'account_members', 'member_scenarios', 'account_invites', 'access_log')
UNION ALL
SELECT 'users has no status / is_platform_admin yet', COUNT(*), IF(COUNT(*) = 0, 'OK', 'STOP')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME IN ('status', 'is_platform_admin')
UNION ALL
SELECT 'users has id_user and login', COUNT(*), IF(COUNT(*) = 2, 'OK', 'STOP')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME IN ('id_user', 'login')
UNION ALL
SELECT 'users_profiles has the copied columns', COUNT(*), IF(COUNT(*) = 5, 'OK', 'STOP')
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users_profiles'
  AND COLUMN_NAME IN ('id_user', 'company_name_user', 'company_field_of_activity', 'email', 'phone')
UNION ALL
SELECT 'highest user number is below 10000', COALESCE(MAX(id_user), 0), IF(COALESCE(MAX(id_user), 0) < 10000, 'OK', 'STOP')
FROM users;
