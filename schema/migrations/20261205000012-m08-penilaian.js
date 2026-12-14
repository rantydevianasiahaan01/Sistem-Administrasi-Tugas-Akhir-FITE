'use strict';

// ERD Modul 2 v2.0 · M08 Assessment (Kelompok 5):
// attendance_records, feedback_sheets, score_sheets, score_items, score_unlocks,
// assessment_results, online_sessions.
// Nilai terkunci saat dikirim (F08.9) tanpa hash; berita acara PDF dibuat generator Modul 1 (F00.8).

const { runAll, dropAll, ID, inList } = require('../lib/helpers');

const TS = 'created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()';
const LECTURER_ROLES = ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'];

const TABLES = [
  'attendance_records', 'feedback_sheets', 'score_sheets', 'score_items',
  'score_unlocks', 'assessment_results', 'online_sessions',
];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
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

      `CREATE TABLE feedback_sheets (
        ${ID},
        assessment_schedule_id bigint NOT NULL REFERENCES assessment_schedules (id),
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        lecturer_id bigint NOT NULL REFERENCES users (id),
        lecturer_role varchar(30) NOT NULL CONSTRAINT feedback_sheets_lecturer_role_check ${inList('lecturer_role', LECTURER_ROLES)},
        content text NULL,
        feedback_file_id bigint NULL REFERENCES files (id),
        status varchar(20) NOT NULL DEFAULT 'draft' CONSTRAINT feedback_sheets_status_check ${inList('status', ['draft', 'submitted'])},
        submitted_at timestamptz NULL,
        ${TS},
        CONSTRAINT feedback_sheets_schedule_lecturer_unique UNIQUE (assessment_schedule_id, lecturer_id),
        CONSTRAINT feedback_sheets_submitted_at_check CHECK (status = 'draft' OR submitted_at IS NOT NULL),
        CONSTRAINT feedback_sheets_content_check CHECK (status = 'draft' OR content IS NOT NULL OR feedback_file_id IS NOT NULL)
      )`,
      `CREATE INDEX feedback_sheets_ta_group_id_index ON feedback_sheets (ta_group_id)`,
      `CREATE INDEX feedback_sheets_lecturer_id_index ON feedback_sheets (lecturer_id)`,
      `CREATE INDEX feedback_sheets_feedback_file_id_index ON feedback_sheets (feedback_file_id)`,

      `CREATE TABLE score_sheets (
        ${ID},
        assessment_schedule_id bigint NOT NULL REFERENCES assessment_schedules (id),
        student_id bigint NOT NULL REFERENCES users (id),
        assessor_id bigint NOT NULL REFERENCES users (id),
        assessor_role varchar(30) NOT NULL CONSTRAINT score_sheets_assessor_role_check ${inList('assessor_role', LECTURER_ROLES)},
        component varchar(20) NOT NULL CONSTRAINT score_sheets_component_check ${inList('component', ['defense', 'supervision', 'examination'])},
        total_score numeric(6,3) NULL,
        status varchar(20) NOT NULL DEFAULT 'draft' CONSTRAINT score_sheets_status_check ${inList('status', ['draft', 'locked', 'unlocked'])},
        submitted_at timestamptz NULL,
        decision_history jsonb NOT NULL DEFAULT '[]',
        ${TS},
        CONSTRAINT score_sheets_schedule_student_assessor_component_unique UNIQUE (assessment_schedule_id, student_id, assessor_id, component),
        CONSTRAINT score_sheets_submitted_at_check CHECK (status = 'draft' OR submitted_at IS NOT NULL),
        CONSTRAINT score_sheets_supervision_role_check CHECK (component <> 'supervision' OR assessor_role IN ('supervisor_1', 'supervisor_2')),
        CONSTRAINT score_sheets_examination_role_check CHECK (component <> 'examination' OR assessor_role IN ('examiner_1', 'examiner_2'))
      )`,
      `CREATE INDEX score_sheets_assessor_id_status_index ON score_sheets (assessor_id, status)`,
      `CREATE INDEX score_sheets_student_id_index ON score_sheets (student_id)`,

      `CREATE TABLE score_items (
        ${ID},
        score_sheet_id bigint NOT NULL REFERENCES score_sheets (id) ON DELETE CASCADE,
        assessment_component_id bigint NOT NULL REFERENCES assessment_components (id),
        score numeric(5,2) NULL CONSTRAINT score_items_score_check CHECK (score IS NULL OR score >= 0),
        ${TS},
        CONSTRAINT score_items_sheet_component_unique UNIQUE (score_sheet_id, assessment_component_id)
      )`,
      `CREATE INDEX score_items_assessment_component_id_index ON score_items (assessment_component_id)`,

      `CREATE TABLE score_unlocks (
        ${ID},
        score_sheet_id bigint NOT NULL REFERENCES score_sheets (id) ON DELETE CASCADE,
        unlocked_by bigint NOT NULL REFERENCES users (id),
        reason text NOT NULL CONSTRAINT score_unlocks_reason_check CHECK (length(btrim(reason)) > 0),
        unlocked_at timestamptz NOT NULL,
        ${TS}
      )`,
      `CREATE INDEX score_unlocks_score_sheet_id_index ON score_unlocks (score_sheet_id)`,
      `CREATE INDEX score_unlocks_unlocked_by_index ON score_unlocks (unlocked_by)`,

      `CREATE TABLE assessment_results (
        ${ID},
        assessment_schedule_id bigint NOT NULL CONSTRAINT assessment_results_schedule_unique UNIQUE REFERENCES assessment_schedules (id),
        outcome varchar(40) NOT NULL CONSTRAINT assessment_results_outcome_check ${inList('outcome', ['passed_without_revision', 'passed_with_revision', 'failed_retake'])},
        minutes_number varchar(80) NULL CONSTRAINT assessment_results_minutes_number_unique UNIQUE,
        minutes_file_id bigint NULL REFERENCES files (id),
        decided_by bigint NOT NULL REFERENCES users (id),
        decided_at timestamptz NOT NULL,
        status_sent_at timestamptz NULL,
        ${TS}
      )`,
      `CREATE INDEX assessment_results_outcome_index ON assessment_results (outcome)`,
      `CREATE INDEX assessment_results_minutes_file_id_index ON assessment_results (minutes_file_id)`,
      `CREATE INDEX assessment_results_decided_by_index ON assessment_results (decided_by)`,

      `CREATE TABLE online_sessions (
        ${ID},
        assessment_schedule_id bigint NOT NULL CONSTRAINT online_sessions_schedule_unique UNIQUE REFERENCES assessment_schedules (id),
        meeting_url varchar(500) NOT NULL,
        recording_url varchar(500) NULL,
        updated_by bigint NOT NULL REFERENCES users (id),
        ${TS}
      )`,
      `CREATE INDEX online_sessions_updated_by_index ON online_sessions (updated_by)`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
