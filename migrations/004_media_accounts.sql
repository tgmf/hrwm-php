-- 004: which accounts may use a media file. Only adds a table and fills it: the code that is live now keeps working after it.
-- Run 004_media_accounts_check.sql first and take a backup. Order and rollback: migrations/README.md
-- If it stopped halfway, run 004_media_accounts_rollback.sql and then this file again.

-- Guard: in a wrong database this fails with "unknown table/column" before anything is changed. Stop if it does.
SELECT id, id_account FROM media_library LIMIT 0;

-- One file can belong to several accounts: the same file uploaded twice is stored once.
CREATE TABLE media_accounts (
  id_media INT NOT NULL,                -- media_library.id
  id_account INT NOT NULL,
  PRIMARY KEY (id_media, id_account)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Whoever uploaded the file
INSERT IGNORE INTO media_accounts (id_media, id_account)
SELECT id, id_account FROM media_library WHERE id_account IS NOT NULL;

-- Whoever uses it in a published scenario
INSERT IGNORE INTO media_accounts (id_media, id_account)
SELECT m.id, s.id_user
FROM media_library m
JOIN fsm_states f ON f.media_id = m.id
JOIN scenarios s ON s.id_scenario = f.id_scenario
WHERE s.id_user IS NOT NULL;

-- Whoever uses it in a scenario that is saved but not published
INSERT IGNORE INTO media_accounts (id_media, id_account)
SELECT m.id, s.id_user
FROM media_library m
JOIN scenarios s ON s.json_scenario REGEXP CONCAT('"media_id": *"?', m.id, '[^0-9]')
WHERE s.id_user IS NOT NULL;

-- Must return nothing: files of published scenarios that their account could not publish again
SELECT DISTINCT s.id_user, s.id_scenario, f.media_id
FROM fsm_states f
JOIN scenarios s ON s.id_scenario = f.id_scenario
JOIN media_library m ON m.id = f.media_id
LEFT JOIN media_accounts a ON a.id_media = f.media_id AND a.id_account = s.id_user
WHERE a.id_media IS NULL;
