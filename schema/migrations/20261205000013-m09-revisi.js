'use strict';

// ERD Modul 2 v2.0 · M09 Revisions (Kelompok 5):
// revisions, revision_submissions, revision_approvals, revision_notifications, revision_extensions.
// Status revisi: in_progress → returned → in_progress (versi baru) … → completed.

const { runAll, dropAll, ID, inList } = require('../lib/helpers');

const TS = 'created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()';

const TABLES = ['revisions', 'revision_submissions', 'revision_approvals', 'revision_notifications', 'revision_extensions'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE revisions (
        ${ID},
        assessment_result_id bigint NOT NULL CONSTRAINT revisions_assessment_result_unique UNIQUE REFERENCES assessment_results (id),
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        due_date date NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'in_progress' CONSTRAINT revisions_status_check ${inList('status', ['in_progress', 'returned', 'completed'])},
        completed_at timestamptz NULL,
        decision_history jsonb NOT NULL DEFAULT '[]',
        ${TS},
        CONSTRAINT revisions_completed_at_check CHECK (status <> 'completed' OR completed_at IS NOT NULL)
      )`,
      `CREATE INDEX revisions_status_due_date_index ON revisions (status, due_date)`,
      `CREATE INDEX revisions_ta_group_id_index ON revisions (ta_group_id)`,

      `CREATE TABLE revision_submissions (
        ${ID},
        revision_id bigint NOT NULL REFERENCES revisions (id) ON DELETE CASCADE,
        version smallint NOT NULL CONSTRAINT revision_submissions_version_check CHECK (version >= 1),
        file_id bigint NOT NULL REFERENCES files (id),
        "note" text NOT NULL,
        response text NOT NULL,
        submitted_by bigint NOT NULL REFERENCES users (id),
        submitted_at timestamptz NOT NULL,
        ${TS},
        CONSTRAINT revision_submissions_revision_version_unique UNIQUE (revision_id, version),
        CONSTRAINT revision_submissions_note_response_check CHECK (length(btrim("note")) > 0 AND length(btrim(response)) > 0)
      )`,
      `CREATE INDEX revision_submissions_file_id_index ON revision_submissions (file_id)`,
      `CREATE INDEX revision_submissions_submitted_by_index ON revision_submissions (submitted_by)`,

      `CREATE TABLE revision_approvals (
        ${ID},
        revision_submission_id bigint NOT NULL REFERENCES revision_submissions (id) ON DELETE CASCADE,
        lecturer_id bigint NOT NULL REFERENCES users (id),
        lecturer_role varchar(30) NOT NULL CONSTRAINT revision_approvals_lecturer_role_check ${inList('lecturer_role', ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'])},
        decision varchar(20) NOT NULL CONSTRAINT revision_approvals_decision_check ${inList('decision', ['approved', 'returned'])},
        "note" text NULL,
        decided_at timestamptz NOT NULL,
        ${TS},
        CONSTRAINT revision_approvals_submission_lecturer_unique UNIQUE (revision_submission_id, lecturer_id),
        CONSTRAINT revision_approvals_note_required_check CHECK (decision = 'approved' OR length(btrim(coalesce("note", ''))) > 0)
      )`,
      `CREATE INDEX revision_approvals_lecturer_id_index ON revision_approvals (lecturer_id)`,

      `CREATE TABLE revision_notifications (
        ${ID},
        revision_id bigint NOT NULL REFERENCES revisions (id) ON DELETE CASCADE,
        type varchar(20) NOT NULL CONSTRAINT revision_notifications_type_check ${inList('type', ['reminder', 'escalation'])},
        recipient_id bigint NOT NULL REFERENCES users (id),
        status varchar(20) NOT NULL CONSTRAINT revision_notifications_status_check ${inList('status', ['sent', 'failed'])},
        sent_at timestamptz NOT NULL,
        ${TS}
      )`,
      // Tidak mengirim pengingat/eskalasi ganda; yang gagal dicoba lagi pada pemeriksaan berikutnya.
      `CREATE UNIQUE INDEX revision_notifications_sent_unique ON revision_notifications (revision_id, type, recipient_id) WHERE status = 'sent'`,
      `CREATE INDEX revision_notifications_status_index ON revision_notifications (status)`,
      `CREATE INDEX revision_notifications_recipient_id_index ON revision_notifications (recipient_id)`,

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
      // Satu pengajuan perpanjangan yang menunggu per revisi.
      `CREATE UNIQUE INDEX revision_extensions_pending_unique ON revision_extensions (revision_id) WHERE status = 'pending'`,
      `CREATE INDEX revision_extensions_requested_by_index ON revision_extensions (requested_by)`,
      `CREATE INDEX revision_extensions_decided_by_index ON revision_extensions (decided_by)`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
