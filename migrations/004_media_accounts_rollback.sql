-- Undo 004_media_accounts.sql. Put the previous code back FIRST: the new code reads this table.
-- Files and scenarios are not touched. Only the list of who may use which file is lost; 004 builds it again.

-- Guard: in a wrong database this fails before anything is changed. Stop if it does.
SELECT id, id_account FROM media_library LIMIT 0;

DROP TABLE IF EXISTS media_accounts;
