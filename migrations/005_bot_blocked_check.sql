-- Read-only check before 005_bot_blocked.sql. Select the site's database and run the whole file.
--
-- Good result: the first query says OK next to the name of the site's database, and the second returns nothing.
-- Anything else, an error included: do not run the migration.

SELECT
  DATABASE() AS selected_database,
  (SELECT COUNT(*) FROM subscribers) AS subscribers,
  IF((SELECT COUNT(*) FROM subscribers) > 0, 'OK', 'STOP') AS result;

-- This must return nothing: the column does not exist yet
SHOW COLUMNS FROM subscribers LIKE 'bot_blocked_at';
