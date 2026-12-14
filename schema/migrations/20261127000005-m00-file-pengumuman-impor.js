'use strict';

// ERD v1.8.1 · files dan tabel yang merujuk files lebih dulu:
// files, form_templates (M01), user_imports (M00), announcements, announcement_attachments,
// announcement_study_program.

const { runAll, dropAll, ID, TS, inList } = require('../lib/helpers');

const TABLES = [
  'files', 'form_templates', 'user_imports', 'announcements',
  'announcement_attachments', 'announcement_study_program',
];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE files (
        ${ID},
        original_name varchar(255) NOT NULL,
        stored_name varchar(255) NOT NULL,
        path varchar(500) NOT NULL,
        mime_type varchar(100) NOT NULL,
        size bigint NOT NULL CONSTRAINT files_size_check CHECK (size >= 0),
        checksum_sha256 char(64) NOT NULL CONSTRAINT files_checksum_sha256_check CHECK (checksum_sha256 ~ '^[0-9a-f]{64}$'),
        version int NOT NULL DEFAULT 1,
        is_active boolean NOT NULL DEFAULT true,
        uploaded_by bigint NOT NULL REFERENCES users (id),
        ta_group_id bigint NULL REFERENCES ta_groups (id),
        stage_id bigint NULL REFERENCES stages (id),
        uploaded_at timestamptz NOT NULL,
        ${TS}
      )`,
      `CREATE INDEX files_stage_id_index ON files (stage_id)`,
      `CREATE INDEX files_ta_group_id_stage_id_index ON files (ta_group_id, stage_id)`,
      `CREATE INDEX files_uploaded_by_index ON files (uploaded_by)`,

      `CREATE TABLE form_templates (
        ${ID},
        study_program_id bigint NOT NULL REFERENCES study_programs (id),
        academic_period_id bigint NOT NULL,
        type varchar(30) NOT NULL CONSTRAINT form_templates_type_check ${inList('type', ['mom', 'la', 'spm_sempro'])},
        file_id bigint NOT NULL REFERENCES files (id),
        is_active boolean NOT NULL DEFAULT true,
        uploaded_by bigint NOT NULL REFERENCES users (id),
        uploaded_at timestamptz NOT NULL,
        ${TS},
        CONSTRAINT form_templates_period_program_fk FOREIGN KEY (academic_period_id, study_program_id)
          REFERENCES academic_periods (id, study_program_id)
      )`,
      `CREATE UNIQUE INDEX form_templates_one_active_per_type ON form_templates (study_program_id, academic_period_id, type) WHERE is_active`,
      `CREATE INDEX form_templates_uploaded_by_index ON form_templates (uploaded_by)`,
      `CREATE INDEX form_templates_file_id_index ON form_templates (file_id)`,
      `CREATE INDEX form_templates_study_program_id_index ON form_templates (study_program_id)`,
      `CREATE INDEX form_templates_period_program_fk_index ON form_templates (academic_period_id, study_program_id)`,

      `CREATE TABLE user_imports (
        ${ID},
        imported_by bigint NOT NULL REFERENCES users (id),
        file_name varchar(255) NOT NULL,
        total_rows int NOT NULL DEFAULT 0,
        success_count int NOT NULL DEFAULT 0,
        failed_count int NOT NULL DEFAULT 0,
        failed_rows jsonb NULL,
        status varchar(30) NOT NULL DEFAULT 'queued' CONSTRAINT user_imports_status_check ${inList('status', ['queued', 'done', 'failed'])},
        credentials_file_id bigint NULL REFERENCES files (id) ON DELETE SET NULL,
        credentials_downloaded_at timestamptz NULL,
        credentials_purged_at timestamptz NULL,
        ${TS}
      )`,
      `CREATE INDEX user_imports_imported_by_index ON user_imports (imported_by)`,
      `CREATE INDEX user_imports_credentials_file_id_index ON user_imports (credentials_file_id)`,

      `CREATE TABLE announcements (
        ${ID},
        category varchar(30) NOT NULL CONSTRAINT announcements_category_check ${inList('category', ['fite', 'baaf', 'coordinator', 'info'])},
        title varchar(255) NOT NULL,
        content text NOT NULL,
        target_type varchar(30) NOT NULL DEFAULT 'all' CONSTRAINT announcements_target_type_check ${inList('target_type', ['all', 'program'])},
        is_pinned boolean NOT NULL DEFAULT false,
        expires_at date NOT NULL,
        published_place varchar(100) NOT NULL,
        published_at timestamptz NOT NULL,
        created_by bigint NOT NULL REFERENCES users (id),
        ${TS}
      )`,
      `CREATE INDEX announcements_created_by_index ON announcements (created_by)`,
      `CREATE INDEX announcements_expires_at_is_pinned_index ON announcements (expires_at, is_pinned)`,

      `CREATE TABLE announcement_attachments (
        ${ID},
        announcement_id bigint NOT NULL REFERENCES announcements (id) ON DELETE CASCADE,
        file_id bigint NOT NULL REFERENCES files (id),
        is_active boolean NOT NULL DEFAULT true,
        uploaded_at timestamptz NOT NULL,
        replaced_at timestamptz NULL
      )`,
      `CREATE INDEX announcement_attachments_file_id_index ON announcement_attachments (file_id)`,
      `CREATE INDEX announcement_attachments_announcement_active_index ON announcement_attachments (announcement_id, is_active)`,

      `CREATE TABLE announcement_study_program (
        announcement_id bigint NOT NULL REFERENCES announcements (id) ON DELETE CASCADE,
        study_program_id bigint NOT NULL REFERENCES study_programs (id),
        PRIMARY KEY (announcement_id, study_program_id)
      )`,
      `CREATE INDEX announcement_study_program_study_program_id_index ON announcement_study_program (study_program_id)`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
