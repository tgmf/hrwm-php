-- 001: accounts and members. Only adds tables, columns and rows: the code that is live now keeps working after it.
-- Run 001_accounts_check.sql first and take a backup. Order, rollback and new clients: migrations/README.md

SET NAMES utf8mb4;

-- Guard: in a wrong database these fail with "unknown table/column" before anything is changed. Stop if they do.
SELECT id_user, login, password FROM users LIMIT 0;
SELECT id_user, company_name_user, company_field_of_activity, email, phone FROM users_profiles LIMIT 0;

-- 1. New tables
CREATE TABLE accounts (
  id_account INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  field_of_activity VARCHAR(255) NULL,
  email VARCHAR(255) NULL,
  phone VARCHAR(255) NULL,
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE account_members (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_account INT NOT NULL,
  id_user INT NOT NULL,
  role ENUM('owner','manager') NOT NULL,
  scope ENUM('all','limited') NOT NULL DEFAULT 'limited',
  can_scenarios TINYINT(1) NOT NULL DEFAULT 0,
  can_schedules TINYINT(1) NOT NULL DEFAULT 0,
  can_reports TINYINT(1) NOT NULL DEFAULT 0,
  can_candidates TINYINT(1) NOT NULL DEFAULT 0,
  can_bulk TINYINT(1) NOT NULL DEFAULT 0,
  can_export TINYINT(1) NOT NULL DEFAULT 0,
  can_bots TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_account_user (id_account, id_user),
  KEY idx_user (id_user),
  CONSTRAINT fk_member_account FOREIGN KEY (id_account) REFERENCES accounts (id_account)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE member_scenarios (
  id_member INT NOT NULL,
  id_scenario INT NOT NULL,
  PRIMARY KEY (id_member, id_scenario),
  KEY idx_scenario (id_scenario),
  CONSTRAINT fk_grant_member FOREIGN KEY (id_member) REFERENCES account_members (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE account_invites (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_account INT NOT NULL,
  email VARCHAR(255) NULL,
  access_json LONGTEXT NOT NULL,        -- role, scope, switches, scenario ids
  token_hash CHAR(64) NOT NULL,         -- SHA-256 of the link token
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_by INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_token (token_hash),
  CONSTRAINT fk_invite_account FOREIGN KEY (id_account) REFERENCES accounts (id_account)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE access_log (
  id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  id_account INT NULL,
  action VARCHAR(50) NOT NULL,
  target VARCHAR(100) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_account_time (id_account, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. New columns
ALTER TABLE users
  ADD COLUMN is_platform_admin TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN status ENUM('active','disabled') NOT NULL DEFAULT 'active';

-- 3. Every current user becomes an account with the same number, and its owner
INSERT INTO accounts (id_account, name, field_of_activity, email, phone)
SELECT u.id_user,
       COALESCE(NULLIF(MAX(p.company_name_user), ''), MAX(u.login)),
       MAX(p.company_field_of_activity), MAX(p.email), MAX(p.phone)
FROM users u
LEFT JOIN users_profiles p ON p.id_user = u.id_user
GROUP BY u.id_user;

INSERT INTO account_members (id_account, id_user, role, scope)
SELECT id_user, id_user, 'owner', 'all' FROM users;

-- 4. New numbers start apart, so a new account never picks up rows left by a deleted user,
--    and a new login never has the number of somebody else's account
ALTER TABLE accounts AUTO_INCREMENT = 10000;
ALTER TABLE users AUTO_INCREMENT = 100000;
