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

## Adding a client after 001

A login alone is no longer enough, it also needs an account:

```sql
INSERT INTO accounts (name) VALUES ('Client name');
SET @account = LAST_INSERT_ID();
INSERT INTO account_members (id_account, id_user, role, scope)
SELECT @account, id_user, 'owner', 'all' FROM users WHERE login = 'their_login';
```

Do the same for a login that was created between steps 3 and 4.
