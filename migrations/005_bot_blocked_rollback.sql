-- Undo 005_bot_blocked.sql. Put the previous code back FIRST: the new code reads this column.
-- Subscribers are not touched. Only the dates when they blocked the bot are lost.

-- Guard: in a wrong database this fails before anything is changed. Stop if it does.
SELECT bot_blocked_at FROM subscribers LIMIT 0;

ALTER TABLE subscribers DROP COLUMN bot_blocked_at;
