'use strict';

// Penyesuaian ERD Modul 2 v2.0 → v2.1 (penyelarasan desain Figma M08 & M09):
// - attendance_records diganti attendance_sheets (unggahan pindaian berversi)
// - baru: minutes_submissions, minutes_confirmations, revision_responses
// - ubah: assessment_results, feedback_sheets, revisions, revision_submissions
// - hapus: revision_extensions (F09.5 dihapus)

const { runAll, ID, inList } = require('../lib/helpers');

const TS = 'created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()';
const LECTURER_ROLES = ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'];
const CONFIRMER_ROLES = ['supervisor_2', 'examiner_1', 'examiner_2'];
const OUTCOMES = ['passed_without_revision', 'passed_with_revision', 'failed_retake'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      // 1. Ganti attendance_records dengan attendance_sheets (F08.2)
      `DROP TABLE attendance_records`,
      `CREATE TABLE attendance_sheets (
        ${ID},
        assessment_schedule_id bigint NOT NULL REFERENCES assessment_schedules (id) ON DELETE CASCADE,
        version smallint NOT NULL CONSTRAINT attendance_sheets_version_check CHECK (version >= 1),
        file_id bigint NOT NULL REFERENCES files (id),
        uploaded_by bigint NOT NULL REFERENCES users (id),
        uploaded_at timestamptz NOT NULL,
        ${TS},
        CONSTRAINT attendance_sheets_schedule_version_unique UNIQUE (assessment_schedule_id, version)
      )`,
      `CREATE INDEX attendance_sheets_file_id_index ON attendance_sheets (file_id)`,
      `CREATE INDEX attendance_sheets_uploaded_by_index ON attendance_sheets (uploaded_by)`,

      // 2. Baru: minutes_submissions & minutes_confirmations (F08.6)
      `CREATE TABLE minutes_submissions (
        ${ID},
        assessment_schedule_id bigint NOT NULL REFERENCES assessment_schedules (id),
        version smallint NOT NULL CONSTRAINT minutes_submissions_version_check CHECK (version >= 1),
        minutes_number varchar(80) NOT NULL CONSTRAINT minutes_submissions_number_check CHECK (length(btrim(minutes_number)) > 0),
        outcome varchar(40) NOT NULL CONSTRAINT minutes_submissions_outcome_check ${inList('outcome', OUTCOMES)},
        file_id bigint NOT NULL REFERENCES files (id),
        submitted_by bigint NOT NULL REFERENCES users (id),
        submitted_at timestamptz NOT NULL,
        ${TS},
        CONSTRAINT minutes_submissions_schedule_version_unique UNIQUE (assessment_schedule_id, version)
      )`,
      `CREATE INDEX minutes_submissions_file_id_index ON minutes_submissions (file_id)`,
      `CREATE INDEX minutes_submissions_submitted_by_index ON minutes_submissions (submitted_by)`,

      `CREATE TABLE minutes_confirmations (
        ${ID},
        minutes_submission_id bigint NOT NULL REFERENCES minutes_submissions (id) ON DELETE CASCADE,
        lecturer_id bigint NOT NULL REFERENCES users (id),
        lecturer_role varchar(30) NOT NULL CONSTRAINT minutes_confirmations_lecturer_role_check ${inList('lecturer_role', CONFIRMER_ROLES)},
        confirmed_at timestamptz NOT NULL,
        ${TS},
        CONSTRAINT minutes_confirmations_submission_lecturer_unique UNIQUE (minutes_submission_id, lecturer_id)
      )`,
      `CREATE INDEX minutes_confirmations_lecturer_id_index ON minutes_confirmations (lecturer_id)`,

      // 3. Ubah assessment_results (F08.6)
      `DROP INDEX assessment_results_minutes_file_id_index`,
      `ALTER TABLE assessment_results
        ADD COLUMN minutes_submission_id bigint NOT NULL CONSTRAINT assessment_results_minutes_submission_unique UNIQUE REFERENCES minutes_submissions (id),
        DROP COLUMN minutes_file_id,
        ALTER COLUMN minutes_number SET NOT NULL,
        ADD CONSTRAINT assessment_results_minutes_number_check CHECK (length(btrim(minutes_number)) > 0)`,

      // 4. Ubah feedback_sheets: tambah version, unik (jadwal, dosen, version) (F08.3)
      `ALTER TABLE feedback_sheets
        ADD COLUMN version smallint NOT NULL DEFAULT 1 CONSTRAINT feedback_sheets_version_check CHECK (version >= 1)`,
      `ALTER TABLE feedback_sheets ALTER COLUMN version DROP DEFAULT`,
      `ALTER TABLE feedback_sheets
        DROP CONSTRAINT feedback_sheets_schedule_lecturer_unique,
        ADD CONSTRAINT feedback_sheets_schedule_lecturer_version_unique UNIQUE (assessment_schedule_id, lecturer_id, version)`,

      // 5. Ubah revisions: due_date boleh NULL, tambah due_set_by & due_set_at (F09.4)
      `ALTER TABLE revisions
        ALTER COLUMN due_date DROP NOT NULL,
        ADD COLUMN due_set_by bigint NULL REFERENCES users (id),
        ADD COLUMN due_set_at timestamptz NULL,
        ADD CONSTRAINT revisions_due_fields_check CHECK (num_nulls(due_date, due_set_by, due_set_at) IN (0, 3))`,
      `CREATE INDEX revisions_due_set_by_index ON revisions (due_set_by)`,

      // 6. Ubah revision_submissions: note opsional, hapus response (F09.2)
      `ALTER TABLE revision_submissions
        DROP CONSTRAINT revision_submissions_note_response_check,
        ALTER COLUMN "note" DROP NOT NULL,
        DROP COLUMN response,
        ADD CONSTRAINT revision_submissions_note_check CHECK ("note" IS NULL OR length(btrim("note")) > 0)`,

      // 7. Baru: revision_responses (tanggapan per lembar masukan, F09.2)
      `CREATE TABLE revision_responses (
        ${ID},
        revision_submission_id bigint NOT NULL REFERENCES revision_submissions (id) ON DELETE CASCADE,
        feedback_sheet_id bigint NOT NULL REFERENCES feedback_sheets (id),
        response text NOT NULL CONSTRAINT revision_responses_response_check CHECK (length(btrim(response)) > 0),
        ${TS},
        CONSTRAINT revision_responses_submission_feedback_unique UNIQUE (revision_submission_id, feedback_sheet_id)
      )`,
      `CREATE INDEX revision_responses_feedback_sheet_id_index ON revision_responses (feedback_sheet_id)`,

      // 8. Hapus revision_extensions (F09.5 dihapus)
      `DROP TABLE revision_extensions`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      // 8. Pulihkan revision_extensions
      `CREATE TABLE revision_extensions (
        ${ID},
        revision_id bigint NOT NULL REFERENCES revisions (id) ON DELETE CASCADE,
        requested_by bigint NOT NULL REFERENCES users (id),
        proposed_due_date date NOT NULL,
        reason text NOT NULL CONSTRAINT revision_extensions_reason_check CHECK (length(btrim(reason)) > 0),
        status varchar(20) NOT NULL DEFAULT 'pending' CONSTRAINT revision_extensions_status_check ${inList('status', ['pending', 'approved', 'rejected'])},
        decided_by bigint NULL REFERENCES users (id),
        decided_at timestamptz NULL,
        ${TS},
        CONSTRAINT revision_extensions_decision_check CHECK (status = 'pending' OR (decided_by IS NOT NULL AND decided_at IS NOT NULL))
      )`,
      `CREATE UNIQUE INDEX revision_extensions_pending_unique ON revision_extensions (revision_id) WHERE status = 'pending'`,
      `CREATE INDEX revision_extensions_requested_by_index ON revision_extensions (requested_by)`,
      `CREATE INDEX revision_extensions_decided_by_index ON revision_extensions (decided_by)`,

      // 7. Hapus revision_responses
      `DROP TABLE revision_responses`,

      // 6. Pulihkan revision_submissions
      `ALTER TABLE revision_submissions
        DROP CONSTRAINT revision_submissions_note_check,
        ALTER COLUMN "note" SET NOT NULL,
        ADD COLUMN response text NOT NULL,
        ADD CONSTRAINT revision_submissions_note_response_check CHECK (length(btrim("note")) > 0 AND length(btrim(response)) > 0)`,

      // 5. Pulihkan revisions
      `DROP INDEX revisions_due_set_by_index`,
      `ALTER TABLE revisions
        DROP CONSTRAINT revisions_due_fields_check,
        DROP COLUMN due_set_at,
        DROP COLUMN due_set_by,
        ALTER COLUMN due_date SET NOT NULL`,

      // 4. Pulihkan feedback_sheets
      `ALTER TABLE feedback_sheets
        DROP CONSTRAINT feedback_sheets_schedule_lecturer_version_unique,
        DROP COLUMN version,
        ADD CONSTRAINT feedback_sheets_schedule_lecturer_unique UNIQUE (assessment_schedule_id, lecturer_id)`,

      // 3. Pulihkan assessment_results
      `ALTER TABLE assessment_results
        DROP CONSTRAINT assessment_results_minutes_number_check,
        ALTER COLUMN minutes_number DROP NOT NULL,
        ADD COLUMN minutes_file_id bigint NULL REFERENCES files (id),
        DROP COLUMN minutes_submission_id`,
      `CREATE INDEX assessment_results_minutes_file_id_index ON assessment_results (minutes_file_id)`,

      // 2. Hapus minutes_confirmations & minutes_submissions
      `DROP TABLE minutes_confirmations`,
      `DROP TABLE minutes_submissions`,

      // 1. Pulihkan attendance_records
      `DROP TABLE attendance_sheets`,
      `CREATE TABLE attendance_records (
        ${ID},
        assessment_schedule_id bigint NOT NULL REFERENCES assessment_schedules (id) ON DELETE CASCADE,
        participant_id bigint NOT NULL REFERENCES users (id),
        participant_role varchar(30) NOT NULL CONSTRAINT attendance_records_participant_role_check ${inList('participant_role', ['student', ...LECTURER_ROLES])},
        is_present boolean NOT NULL,
        recorded_by bigint NOT NULL REFERENCES users (id),
        recorded_at timestamptz NOT NULL,
        ${TS},
        CONSTRAINT attendance_records_schedule_participant_unique UNIQUE (assessment_schedule_id, participant_id)
      )`,
      `CREATE INDEX attendance_records_participant_id_index ON attendance_records (participant_id)`,
      `CREATE INDEX attendance_records_recorded_by_index ON attendance_records (recorded_by)`,
    ]);
  },
};
