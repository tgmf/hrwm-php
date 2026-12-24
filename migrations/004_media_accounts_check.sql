-- Read-only check before 004_media_accounts.sql. Select the site's database and run the whole file.
--
-- Good result: the first query says OK next to the name of the site's database, and the second returns nothing.
-- Anything else, an error included: do not run the migration.
-- The third query is for information: files that published scenarios of several accounts use. Each of them keeps the file.

SELECT
  DATABASE() AS selected_database,
  (SELECT COUNT(id) FROM media_library) AS files,
  (SELECT COUNT(id) FROM media_library WHERE id_account IS NULL) AS files_without_account,
  (SELECT COUNT(media_id) FROM fsm_states) AS published_blocks_with_a_file,
  IF((SELECT COUNT(*) FROM scenarios WHERE json_scenario IS NOT NULL) > 0, 'OK', 'STOP') AS result;

-- This must return nothing: the table does not exist yet
SHOW TABLES LIKE 'media_accounts';

SELECT f.media_id, m.original_filename, GROUP_CONCAT(DISTINCT s.id_user ORDER BY s.id_user) AS accounts
FROM fsm_states f
JOIN scenarios s ON s.id_scenario = f.id_scenario
JOIN media_library m ON m.id = f.media_id
GROUP BY f.media_id, m.original_filename
HAVING COUNT(DISTINCT s.id_user) > 1;
