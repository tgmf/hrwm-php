-- 003: who is editing a scenario now. Only adds an empty table: the code that is live now keeps working after it.
-- Run 003_scenario_editors_check.sql first and take a backup. Order and rollback: migrations/README.md

-- Guard: in a wrong database this fails with "unknown table/column" before anything is changed. Stop if it does.
SELECT id_scenario, json_scenario FROM scenarios LIMIT 0;

CREATE TABLE scenario_editors (
  id_scenario INT NOT NULL PRIMARY KEY,
  id_user INT NOT NULL,                 -- the person (users.id_user), not the account
  token CHAR(32) NOT NULL,              -- the browser tab that has control
  seen_at DATETIME NOT NULL             -- the tab renews it while it is open
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
