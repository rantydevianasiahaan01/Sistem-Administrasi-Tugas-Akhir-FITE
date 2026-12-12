'use strict';

// ERD v1.8.1 · M00 Platform: master data, akun, peran (spatie teams = false), token, notifikasi.
// 13 tabel: study_programs, rooms, academic_periods, users, coordinator_account_holders,
// roles, permissions, model_has_roles, model_has_permissions, role_has_permissions,
// personal_access_tokens, notifications.  (12 tabel; user_imports ada di migrasi 05 karena butuh files)

const { runAll, dropAll, ID, TS, inList } = require('../lib/helpers');

const TABLES = [
  'study_programs', 'rooms', 'academic_periods', 'users', 'coordinator_account_holders',
  'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
  'personal_access_tokens', 'notifications',
];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      // ---------- Master data ----------
      `CREATE TABLE study_programs (
        ${ID},
        code varchar(10) NOT NULL CONSTRAINT study_programs_code_unique UNIQUE,
        name varchar(100) NOT NULL,
        is_active boolean NOT NULL DEFAULT true,
        ${TS}
      )`,
      `CREATE TABLE rooms (
        ${ID},
        name varchar(100) NOT NULL CONSTRAINT rooms_name_unique UNIQUE,
        location varchar(150) NOT NULL,
        capacity int NOT NULL CONSTRAINT rooms_capacity_check CHECK (capacity > 0),
        is_active boolean NOT NULL DEFAULT true,
        ${TS}
      )`,
      `CREATE TABLE academic_periods (
        ${ID},
        study_program_id bigint NOT NULL REFERENCES study_programs (id),
        name varchar(20) NOT NULL,
        semester varchar(30) NOT NULL CONSTRAINT academic_periods_semester_check ${inList('semester', ['odd', 'even'])},
        start_date date NOT NULL,
        end_date date NOT NULL,
        status varchar(30) NOT NULL DEFAULT 'draft' CONSTRAINT academic_periods_status_check ${inList('status', ['draft', 'active', 'inactive'])},
        ${TS},
        CONSTRAINT academic_periods_dates_check CHECK (end_date > start_date),
        CONSTRAINT academic_periods_program_name_semester_unique UNIQUE (study_program_id, name, semester),
        CONSTRAINT academic_periods_id_program_unique UNIQUE (id, study_program_id)
      )`,
      `CREATE UNIQUE INDEX academic_periods_one_active_per_program ON academic_periods (study_program_id) WHERE status = 'active'`,

      // ---------- Akun ----------
      `CREATE TABLE users (
        ${ID},
        username varchar(30) NOT NULL,
        name varchar(150) NOT NULL,
        account_type varchar(30) NOT NULL CONSTRAINT users_account_type_check ${inList('account_type', ['student', 'lecturer', 'coordinator', 'baaf', 'service'])},
        password varchar(255) NOT NULL,
        study_program_id bigint NULL REFERENCES study_programs (id),
        class varchar(20) NULL,
        is_active boolean NOT NULL DEFAULT true,
        must_change_password boolean NOT NULL DEFAULT true,
        password_reset_by bigint NULL REFERENCES users (id),
        password_reset_at timestamptz NULL,
        password_reset_identity varchar(30) NULL,
        remember_token varchar(100) NULL,
        ${TS},
        CONSTRAINT users_coordinator_program_check CHECK (account_type <> 'coordinator' OR study_program_id IS NOT NULL),
        CONSTRAINT users_username_lowercase_check CHECK (username = lower(username)),
        CONSTRAINT users_id_account_type_study_program_unique UNIQUE (id, account_type, study_program_id)
      )`,
      `CREATE UNIQUE INDEX users_username_lower_unique ON users (lower(username))`,
      `CREATE UNIQUE INDEX users_one_active_coordinator_per_program ON users (study_program_id) WHERE account_type = 'coordinator' AND is_active`,
      `CREATE INDEX users_password_reset_by_index ON users (password_reset_by)`,
      `CREATE INDEX users_study_program_id_index ON users (study_program_id)`,
      `CREATE INDEX users_account_type_study_program_id_index ON users (account_type, study_program_id)`,

      `CREATE TABLE coordinator_account_holders (
        ${ID},
        coordinator_user_id bigint NOT NULL REFERENCES users (id),
        lecturer_id bigint NOT NULL REFERENCES users (id),
        started_at date NOT NULL,
        ended_at date NULL,
        assigned_by bigint NOT NULL REFERENCES users (id),
        ${TS},
        CONSTRAINT coordinator_account_holders_dates_check CHECK (ended_at IS NULL OR ended_at >= started_at)
      )`,
      `CREATE UNIQUE INDEX coordinator_holders_one_active_per_account ON coordinator_account_holders (coordinator_user_id) WHERE ended_at IS NULL`,
      `CREATE INDEX coordinator_account_holders_assigned_by_index ON coordinator_account_holders (assigned_by)`,
      `CREATE INDEX coordinator_account_holders_coordinator_started_index ON coordinator_account_holders (coordinator_user_id, started_at)`,
      `CREATE INDEX coordinator_account_holders_lecturer_id_index ON coordinator_account_holders (lecturer_id)`,

      // ---------- spatie/laravel-permission (teams = false) ----------
      `CREATE TABLE roles (
        ${ID},
        name varchar(125) NOT NULL,
        guard_name varchar(125) NOT NULL DEFAULT 'web',
        ${TS},
        CONSTRAINT roles_name_guard_name_unique UNIQUE (name, guard_name)
      )`,
      `CREATE TABLE permissions (
        ${ID},
        name varchar(125) NOT NULL,
        guard_name varchar(125) NOT NULL,
        ${TS},
        CONSTRAINT permissions_name_guard_name_unique UNIQUE (name, guard_name)
      )`,
      `CREATE TABLE model_has_roles (
        role_id bigint NOT NULL REFERENCES roles (id) ON DELETE CASCADE,
        model_type varchar(255) NOT NULL,
        model_id bigint NOT NULL REFERENCES users (id) ON DELETE CASCADE,
        CONSTRAINT model_has_roles_role_model_type_primary PRIMARY KEY (role_id, model_id, model_type)
      )`,
      `CREATE INDEX model_has_roles_model_id_model_type_index ON model_has_roles (model_id, model_type)`,
      `CREATE TABLE model_has_permissions (
        permission_id bigint NOT NULL REFERENCES permissions (id) ON DELETE CASCADE,
        model_type varchar(255) NOT NULL,
        model_id bigint NOT NULL,
        CONSTRAINT model_has_permissions_permission_model_type_primary PRIMARY KEY (permission_id, model_id, model_type)
      )`,
      `CREATE INDEX model_has_permissions_model_id_model_type_index ON model_has_permissions (model_id, model_type)`,
      `CREATE TABLE role_has_permissions (
        permission_id bigint NOT NULL REFERENCES permissions (id) ON DELETE CASCADE,
        role_id bigint NOT NULL REFERENCES roles (id) ON DELETE CASCADE,
        CONSTRAINT role_has_permissions_permission_id_role_id_primary PRIMARY KEY (permission_id, role_id)
      )`,
      `CREATE INDEX role_has_permissions_role_id_index ON role_has_permissions (role_id)`,

      // ---------- Sanctum ----------
      `CREATE TABLE personal_access_tokens (
        ${ID},
        tokenable_type varchar(255) NOT NULL,
        tokenable_id bigint NOT NULL REFERENCES users (id),
        name text NOT NULL,
        token varchar(64) NOT NULL CONSTRAINT personal_access_tokens_token_unique UNIQUE,
        abilities text NULL,
        last_used_at timestamptz NULL,
        expires_at timestamptz NULL,
        ${TS}
      )`,
      `CREATE INDEX personal_access_tokens_tokenable_type_tokenable_id_index ON personal_access_tokens (tokenable_type, tokenable_id)`,
      `CREATE INDEX personal_access_tokens_expires_at_index ON personal_access_tokens (expires_at)`,

      // ---------- Notifikasi Laravel ----------
      `CREATE TABLE notifications (
        id uuid PRIMARY KEY,
        type varchar(255) NOT NULL,
        notifiable_type varchar(255) NOT NULL,
        notifiable_id bigint NOT NULL REFERENCES users (id) ON DELETE CASCADE,
        data jsonb NOT NULL,
        read_at timestamptz NULL,
        ${TS}
      )`,
      `CREATE INDEX notifications_notifiable_type_notifiable_id_index ON notifications (notifiable_type, notifiable_id)`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
