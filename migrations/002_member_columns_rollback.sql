-- Undo 002_member_columns.sql. Put the previous code back FIRST: the new code writes these columns.
-- If 002 stopped halfway, run only the lines whose column exists.

-- Guard: in a wrong database this fails before anything is changed. Stop if it does.
SELECT id_user, created_by FROM schedules LIMIT 0;

ALTER TABLE media_library DROP COLUMN id_account;
ALTER TABLE subscriber_groups DROP COLUMN created_by;
ALTER TABLE bulk_messages DROP COLUMN created_by;
ALTER TABLE gamification_configs DROP COLUMN created_by;
ALTER TABLE analytics_templates DROP COLUMN created_by;
ALTER TABLE schedules DROP COLUMN created_by;
