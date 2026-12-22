-- Undo 003_scenario_editors.sql. Put the previous code back FIRST: the editor of the new code needs this table.
-- Scenarios are not touched.

-- Guard: in a wrong database this fails before anything is deleted. Stop if it does.
SELECT id_scenario, seen_at FROM scenario_editors LIMIT 0;

DROP TABLE scenario_editors;
