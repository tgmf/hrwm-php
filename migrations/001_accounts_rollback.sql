-- Undo 001_accounts.sql. Put the previous code back FIRST: the new code does not work without these tables.
-- Deletes accounts, members, invites and the access log. Bots, scenarios, candidates and logins are not touched.

-- Guard: in a wrong database these fail before anything is deleted. Stop if they do.
SELECT id_user, login, password FROM users LIMIT 0;
SELECT id_account, field_of_activity FROM accounts LIMIT 0;

DROP TABLE IF EXISTS access_log;
DROP TABLE IF EXISTS account_invites;
DROP TABLE IF EXISTS member_scenarios;
DROP TABLE IF EXISTS account_members;
DROP TABLE IF EXISTS accounts;

-- If 001 stopped before its step 2, these columns do not exist and this statement fails: that is fine
ALTER TABLE users
  DROP COLUMN is_platform_admin,
  DROP COLUMN status;
