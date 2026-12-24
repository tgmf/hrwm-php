-- Read-only check before 003_scenario_editors.sql. Select the site's database and run the whole file.
--
-- Good result: the first query says OK next to the name of the site's database, and the other one returns nothing.
-- Anything else, an error included: do not run the migration.

SELECT
  DATABASE() AS selected_database,
  (SELECT COUNT(id_scenario) FROM scenarios) AS scenarios,
  (SELECT COUNT(*) FROM account_members) AS members,
  IF((SELECT COUNT(id_scenario) FROM scenarios) > 0 AND (SELECT COUNT(*) FROM account_members) > 0, 'OK', 'STOP') AS result;

-- This must return nothing: the new table does not exist yet
SHOW TABLES LIKE 'scenario_editors';
