'use strict';

// ERD Modul 2 v2.0 · M06 Submissions (Kelompok 5):
// assessment_submissions, submission_files, submission_gate_checks, submission_approvals.
// Alur approval hanya Pembimbing → Koordinator TA (tanpa langkah BAAF).
// Timestamp mengikuti ERD Modul 2: NOT NULL DEFAULT now().

const { runAll, dropAll, ID, inList } = require('../lib/helpers');

const TS = 'created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()';

const TABLES = ['assessment_submissions', 'submission_files', 'submission_gate_checks', 'submission_approvals'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE assessment_submissions (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        stage_id bigint NOT NULL REFERENCES stages (id),
        attempt_no smallint NOT NULL DEFAULT 1,
        cycle smallint NOT NULL DEFAULT 1,
        status varchar(30) NOT NULL DEFAULT 'submitted' CONSTRAINT assessment_submissions_status_check ${inList('status', [
          'submitted', 'gate_failed', 'gate_passed', 'supervisor_approved', 'ready_to_schedule',
          'rejected', 'scheduled', 'completed', 'retake_required',
        ])},
        submitted_by bigint NOT NULL REFERENCES users (id),
        submitted_at timestamptz NOT NULL,
        completed_at timestamptz NULL,
        decision_history jsonb NOT NULL DEFAULT '[]',
        ${TS},
        CONSTRAINT assessment_submissions_group_stage_attempt_unique UNIQUE (ta_group_id, stage_id, attempt_no),
        CONSTRAINT assessment_submissions_attempt_cycle_check CHECK (attempt_no >= 1 AND cycle >= 1),
        CONSTRAINT assessment_submissions_completed_at_check CHECK (status <> 'completed' OR completed_at IS NOT NULL)
      )`,
      // BR-02: satu pengajuan hidup per kelompok per kegiatan.
      `CREATE UNIQUE INDEX assessment_submissions_live_unique ON assessment_submissions (ta_group_id, stage_id) WHERE status <> 'retake_required'`,
      `CREATE INDEX assessment_submissions_status_index ON assessment_submissions (status)`,
      `CREATE INDEX assessment_submissions_stage_id_index ON assessment_submissions (stage_id)`,
      `CREATE INDEX assessment_submissions_submitted_by_index ON assessment_submissions (submitted_by)`,

      `CREATE TABLE submission_files (
        ${ID},
        assessment_submission_id bigint NOT NULL REFERENCES assessment_submissions (id) ON DELETE CASCADE,
        cycle smallint NOT NULL CONSTRAINT submission_files_cycle_check CHECK (cycle >= 1),
        file_id bigint NOT NULL REFERENCES files (id),
        label varchar(150) NOT NULL,
        uploaded_by bigint NOT NULL REFERENCES users (id),
        uploaded_at timestamptz NOT NULL,
        ${TS},
        CONSTRAINT submission_files_submission_cycle_file_unique UNIQUE (assessment_submission_id, cycle, file_id)
      )`,
      `CREATE INDEX submission_files_file_id_index ON submission_files (file_id)`,
      `CREATE INDEX submission_files_uploaded_by_index ON submission_files (uploaded_by)`,

      `CREATE TABLE submission_gate_checks (
        ${ID},
        assessment_submission_id bigint NOT NULL REFERENCES assessment_submissions (id) ON DELETE CASCADE,
        cycle smallint NOT NULL CONSTRAINT submission_gate_checks_cycle_check CHECK (cycle >= 1),
        documents_complete boolean NOT NULL,
        similarity_passed boolean NOT NULL,
        guidance_sufficient boolean NOT NULL,
        passed boolean NOT NULL,
        source varchar(10) NOT NULL CONSTRAINT submission_gate_checks_source_check ${inList('source', ['api', 'mock'])},
        missing_requirements jsonb NOT NULL DEFAULT '[]',
        checked_at timestamptz NOT NULL,
        ${TS},
        CONSTRAINT submission_gate_checks_passed_check CHECK (passed = (documents_complete AND similarity_passed AND guidance_sufficient)),
        CONSTRAINT submission_gate_checks_submission_cycle_unique UNIQUE (assessment_submission_id, cycle)
      )`,

      `CREATE TABLE submission_approvals (
        ${ID},
        assessment_submission_id bigint NOT NULL REFERENCES assessment_submissions (id) ON DELETE CASCADE,
        cycle smallint NOT NULL CONSTRAINT submission_approvals_cycle_check CHECK (cycle >= 1),
        step varchar(20) NOT NULL CONSTRAINT submission_approvals_step_check ${inList('step', ['supervisor', 'coordinator'])},
        step_order smallint NOT NULL,
        decision varchar(20) NOT NULL CONSTRAINT submission_approvals_decision_check ${inList('decision', ['approved', 'rejected'])},
        "note" text NULL,
        decided_by bigint NOT NULL REFERENCES users (id),
        decided_at timestamptz NOT NULL,
        ${TS},
        CONSTRAINT submission_approvals_submission_cycle_step_unique UNIQUE (assessment_submission_id, cycle, step),
        CONSTRAINT submission_approvals_step_order_check CHECK ((step = 'supervisor' AND step_order = 1) OR (step = 'coordinator' AND step_order = 2)),
        -- BR-05: catatan wajib bila ditolak.
        CONSTRAINT submission_approvals_note_required_check CHECK (decision = 'approved' OR length(btrim(coalesce("note", ''))) > 0)
      )`,
      `CREATE INDEX submission_approvals_decided_by_index ON submission_approvals (decided_by)`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
