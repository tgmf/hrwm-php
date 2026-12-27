# Database migrations

Run by hand, in number order. Each one has a check, the migration itself and a rollback. The files assume the default
table names from `config.example.php`. Select the site's database first. If a statement fails, stop: don't run the rest.

## 001: accounts and members

1. Back up the database.
2. Run `001_accounts_check.sql`. It changes nothing. The first result must say `OK` next to your site's database name, and the other four must be empty. Otherwise don't continue.
3. Run `001_accounts.sql`. The code that is already live keeps working.
4. Deploy the new code. It needs these tables: without them every page answers 503.
5. Log in, open the bots and scenarios pages, and publish a scenario. Reload any editor tab that was open before.

People who are signed in stay signed in.

**Rolling back:** put the previous code back first, then run `001_accounts_rollback.sql`.

**If the migration stops halfway:** MySQL does not undo table changes, so run the rollback before trying again.

## 002: who created what (members and invites)

1. Back up the database.
2. Run `002_member_columns_check.sql`. It changes nothing. The first result must say `OK` next to your site's database name, and the other seven must be empty. Otherwise don't continue.
3. Run `002_member_columns.sql`. The code that is already live keeps working.
4. Make yourself the platform admin, with your own login:

   ```sql
   UPDATE users SET is_platform_admin = 1 WHERE login = 'your_login';
   ```

   It must report 1 changed row. From now on this flag, and not `rights = 'Admin'`, opens the site and blog editors, the cron scripts in a browser and every client account. Give it only to people who run the platform.
5. Deploy the new code. It writes the new columns: without them schedules, templates, campaigns, groups and uploads can't be created.
6. Open the "Участники" and "Аккаунты" pages.

**Rolling back:** put the previous code back first, then run `002_member_columns_rollback.sql`. Managers can't log in with the previous code; their logins stay.

## 003: who is editing a scenario

1. Back up the database.
2. Run `003_scenario_editors_check.sql`. It changes nothing. The first result must say `OK` next to your site's database name, and the other one must be empty. Otherwise don't continue.
3. Run `003_scenario_editors.sql`. The code that is already live keeps working.
4. Deploy the new code. It needs this table: without it the scenario editor doesn't open.
5. Reload any editor tab that was open before: it can't save any more.

**Rolling back:** put the previous code back first, then run `003_scenario_editors_rollback.sql`.

## 004: media files by account

1. Back up the database.
2. Run `004_media_accounts_check.sql`. It changes nothing. The first result must say `OK` next to your site's database name, and the second must be empty. Otherwise don't continue. The third lists files that several accounts already use; they all keep them.
3. Run `004_media_accounts.sql`. The code that is already live keeps working. The last result must be empty.
4. Deploy the new code right after it. It needs this table: without it scenarios with files can't be published.

Each file goes to the account that uploaded it and to every account whose scenarios use it, published or not. A file that nobody uses and whose uploader isn't known goes to nobody: upload it again to use it. The same applies if somebody picks a file between steps 3 and 4 and publishing then says that it belongs to another account.

**Rolling back:** put the previous code back first, then run `004_media_accounts_rollback.sql`.

## 005: who blocked the bot

1. Back up the database.
2. Run `005_bot_blocked_check.sql`. It changes nothing. The first result must say `OK` next to your site's database name, and the second must be empty. Otherwise don't continue.
3. Run `005_bot_blocked.sql`. The code that is already live keeps working.
4. Deploy the new code. Without the column nobody is marked as unsubscribed and the filter doesn't work.
5. Run `tmp/mark_bot_blocked.php` once: it marks those who left before. From then on the webhook does it.

**Rolling back:** put the previous code back first, then run `005_bot_blocked_rollback.sql`.

## Adding a client

Open "Аккаунты", enter the company name and send the link that appears to the client. They choose their own login and password.
