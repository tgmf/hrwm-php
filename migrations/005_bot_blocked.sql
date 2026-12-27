-- 005: when a subscriber blocked the bot or deleted their Telegram account. Only adds a column: the code that is live
-- now keeps working after it.
-- Run 005_bot_blocked_check.sql first and take a backup. Order and rollback: migrations/README.md

-- Guard: in a wrong database this fails with "unknown table/column" before anything is changed. Stop if it does.
SELECT chat_id, id_bot, is_banned FROM subscribers LIMIT 0;

-- NULL = not known to be blocked. Not the same as is_banned, which is our side blocking the subscriber.
ALTER TABLE subscribers ADD COLUMN bot_blocked_at DATETIME NULL DEFAULT NULL;
