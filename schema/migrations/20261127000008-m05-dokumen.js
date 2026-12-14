'use strict';

// ERD v1.8.1 · M05 Documents: document_submissions, document_reviews, similarity_checks.
// similarity_checks memakai dua FK komposit [D2]/[S2]:
//   (ta_group_id, study_program_id)                       → ta_groups (id, study_program_id)
//   (validated_by, validator_account_type, study_program_id) → users (id, account_type, study_program_id)
// sehingga validated_by hanya bisa diisi akun Koordinator prodi kelompok itu.

const { runAll, dropAll, ID, TS, inList } = require('../lib/helpers');

const TABLES = ['document_submissions', 'document_reviews', 'similarity_checks'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE document_submissions (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        required_document_id bigint NOT NULL REFERENCES required_documents (id),
        student_id bigint NULL REFERENCES users (id),
        file_id bigint NULL REFERENCES files (id),
        status varchar(30) NOT NULL DEFAULT 'not_uploaded' CONSTRAINT document_submissions_status_check ${inList('status', ['not_uploaded', 'pending_review', 'approved', 'revision_needed'])},
        ${TS},
        CONSTRAINT document_submissions_unique UNIQUE NULLS NOT DISTINCT (ta_group_id, required_document_id, student_id)
      )`,
      `CREATE INDEX document_submissions_file_id_index ON document_submissions (file_id)`,
      `CREATE INDEX document_submissions_student_id_index ON document_submissions (student_id)`,
      `CREATE INDEX document_submissions_required_document_id_index ON document_submissions (required_document_id)`,

      `CREATE TABLE document_reviews (
        ${ID},
        document_submission_id bigint NOT NULL REFERENCES document_submissions (id) ON DELETE CASCADE,
        reviewer_id bigint NOT NULL REFERENCES users (id),
        decision varchar(30) NOT NULL CONSTRAINT document_reviews_decision_check ${inList('decision', ['approved', 'revision_needed'])},
        comment text NULL,
        reviewed_at timestamptz NOT NULL,
        CONSTRAINT document_reviews_comment_required_check CHECK (decision <> 'revision_needed' OR comment IS NOT NULL)
      )`,
      `CREATE INDEX document_reviews_reviewer_id_index ON document_reviews (reviewer_id)`,
      `CREATE INDEX document_reviews_document_submission_id_index ON document_reviews (document_submission_id)`,

      `CREATE TABLE similarity_checks (
        ${ID},
        ta_group_id bigint NOT NULL,
        study_program_id bigint NOT NULL,
        stage_id bigint NOT NULL REFERENCES stages (id),
        document_submission_id bigint NOT NULL CONSTRAINT similarity_checks_document_submission_id_unique UNIQUE REFERENCES document_submissions (id),
        turnitin_percent decimal(5,2) NOT NULL CONSTRAINT similarity_checks_turnitin_percent_check CHECK (turnitin_percent BETWEEN 0 AND 100),
        turnitin_proof_file_id bigint NOT NULL REFERENCES files (id),
        genai_percent decimal(5,2) NOT NULL CONSTRAINT similarity_checks_genai_percent_check CHECK (genai_percent BETWEEN 0 AND 100),
        genai_proof_file_id bigint NOT NULL REFERENCES files (id),
        status varchar(30) NOT NULL DEFAULT 'pending' CONSTRAINT similarity_checks_status_check ${inList('status', ['pending', 'passed', 'failed'])},
        turnitin_passed boolean NULL,
        genai_passed boolean NULL,
        validated_by bigint NULL,
        validator_account_type varchar(30) NOT NULL DEFAULT 'coordinator'
          CONSTRAINT similarity_checks_validator_coordinator_check CHECK (validator_account_type = 'coordinator'),
        validated_at timestamptz NULL,
        "note" text NULL,
        validation_history jsonb NULL,
        supervisor_notified_at timestamptz NULL,
        ${TS},
        CONSTRAINT similarity_checks_note_required_check CHECK (status <> 'failed' OR "note" IS NOT NULL),
        CONSTRAINT similarity_checks_group_program_fk FOREIGN KEY (ta_group_id, study_program_id)
          REFERENCES ta_groups (id, study_program_id),
        CONSTRAINT similarity_checks_validator_fk FOREIGN KEY (validated_by, validator_account_type, study_program_id)
          REFERENCES users (id, account_type, study_program_id)
      )`,
      `CREATE INDEX similarity_checks_validator_fk_index ON similarity_checks (validated_by, validator_account_type, study_program_id)`,
      `CREATE INDEX similarity_checks_genai_proof_file_id_index ON similarity_checks (genai_proof_file_id)`,
      `CREATE INDEX similarity_checks_turnitin_proof_file_id_index ON similarity_checks (turnitin_proof_file_id)`,
      `CREATE INDEX similarity_checks_stage_id_index ON similarity_checks (stage_id)`,
      `CREATE INDEX similarity_checks_group_program_fk_index ON similarity_checks (ta_group_id, study_program_id)`,
      `CREATE INDEX similarity_checks_study_program_id_status_index ON similarity_checks (study_program_id, status)`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
