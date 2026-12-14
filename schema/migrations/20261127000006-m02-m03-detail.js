'use strict';

// ERD v1.8.1 · M02/M03 detail: registration_requirement_items, group_members, title_proposals,
// group_lecturers, topics, title_change_requests, group_change_requests.

const { runAll, dropAll, ID, TS, inList } = require('../lib/helpers');

const TABLES = [
  'registration_requirement_items', 'group_members', 'title_proposals', 'group_lecturers',
  'topics', 'title_change_requests', 'group_change_requests',
];

const REQUEST_STATUS = ['pending', 'approved', 'rejected'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE registration_requirement_items (
        ${ID},
        ta_registration_id bigint NOT NULL REFERENCES ta_registrations (id) ON DELETE CASCADE,
        eligibility_requirement_id bigint NOT NULL REFERENCES eligibility_requirements (id),
        selected_alternative varchar(50) NULL,
        value varchar(50) NULL,
        proof_file_id bigint NULL REFERENCES files (id),
        check_result varchar(30) NULL CONSTRAINT registration_requirement_items_check_result_check ${inList('check_result', ['met', 'not_met'])},
        needs_fix boolean NOT NULL DEFAULT false,
        ${TS},
        CONSTRAINT registration_requirement_items_registration_requirement_unique UNIQUE (ta_registration_id, eligibility_requirement_id)
      )`,
      `CREATE INDEX registration_requirement_items_proof_file_id_index ON registration_requirement_items (proof_file_id)`,
      `CREATE INDEX registration_requirement_items_eligibility_requirement_id_index ON registration_requirement_items (eligibility_requirement_id)`,

      `CREATE TABLE group_members (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id) ON DELETE CASCADE,
        student_id bigint NOT NULL REFERENCES users (id),
        ta_registration_id bigint NOT NULL REFERENCES ta_registrations (id),
        is_active boolean NOT NULL DEFAULT true,
        joined_at timestamptz NOT NULL,
        left_at timestamptz NULL,
        CONSTRAINT group_members_group_student_unique UNIQUE (ta_group_id, student_id)
      )`,
      `CREATE UNIQUE INDEX group_members_one_active_group_per_student ON group_members (student_id) WHERE is_active`,
      `CREATE INDEX group_members_ta_registration_id_index ON group_members (ta_registration_id)`,
      `CREATE INDEX group_members_student_id_index ON group_members (student_id)`,

      `CREATE TABLE title_proposals (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id) ON DELETE CASCADE,
        title varchar(255) NOT NULL,
        description text NOT NULL,
        field varchar(150) NOT NULL,
        short_proposal_file_id bigint NULL REFERENCES files (id),
        status varchar(30) NOT NULL DEFAULT 'pending_lecturer' CONSTRAINT title_proposals_status_check ${inList('status', ['pending_lecturer', 'selected', 'rejected', 'approved'])},
        submitted_by bigint NOT NULL REFERENCES users (id),
        submitted_at timestamptz NOT NULL,
        selected_by bigint NULL REFERENCES users (id),
        selected_at timestamptz NULL,
        rejection_reason text NULL,
        validated_by bigint NULL REFERENCES users (id),
        validated_at timestamptz NULL,
        validation_note text NULL,
        ${TS}
      )`,
      `CREATE UNIQUE INDEX title_proposals_one_active_per_group ON title_proposals (ta_group_id) WHERE status IN ('pending_lecturer', 'selected', 'approved')`,
      `CREATE INDEX title_proposals_validated_by_index ON title_proposals (validated_by)`,
      `CREATE INDEX title_proposals_submitted_by_index ON title_proposals (submitted_by)`,
      `CREATE INDEX title_proposals_selected_by_index ON title_proposals (selected_by)`,
      `CREATE INDEX title_proposals_short_proposal_file_id_index ON title_proposals (short_proposal_file_id)`,
      `CREATE INDEX title_proposals_ta_group_id_status_index ON title_proposals (ta_group_id, status)`,

      `CREATE TABLE group_lecturers (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id) ON DELETE CASCADE,
        lecturer_id bigint NOT NULL REFERENCES users (id),
        role varchar(30) NOT NULL CONSTRAINT group_lecturers_role_check ${inList('role', ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'])},
        source_proposal_id bigint NULL REFERENCES title_proposals (id),
        assigned_by bigint NOT NULL REFERENCES users (id),
        assigned_at timestamptz NOT NULL,
        is_active boolean NOT NULL DEFAULT true,
        revoked_at timestamptz NULL,
        quota_override_reason text NULL,
        ${TS}
      )`,
      `CREATE UNIQUE INDEX group_lecturers_one_role_per_lecturer ON group_lecturers (ta_group_id, lecturer_id) WHERE is_active`,
      `CREATE UNIQUE INDEX group_lecturers_one_holder_per_role ON group_lecturers (ta_group_id, role) WHERE is_active`,
      `CREATE INDEX group_lecturers_assigned_by_index ON group_lecturers (assigned_by)`,
      `CREATE INDEX group_lecturers_source_proposal_id_index ON group_lecturers (source_proposal_id)`,
      `CREATE INDEX group_lecturers_ta_group_id_index ON group_lecturers (ta_group_id)`,
      `CREATE INDEX group_lecturers_lecturer_id_is_active_index ON group_lecturers (lecturer_id, is_active)`,

      `CREATE TABLE topics (
        ${ID},
        lecturer_id bigint NOT NULL REFERENCES users (id),
        study_program_id bigint NOT NULL REFERENCES study_programs (id),
        title varchar(255) NOT NULL,
        description text NOT NULL,
        field varchar(150) NOT NULL,
        status varchar(30) NOT NULL DEFAULT 'pending' CONSTRAINT topics_status_check ${inList('status', ['pending', 'verified', 'rejected', 'closed'])},
        verified_by bigint NULL REFERENCES users (id),
        verified_at timestamptz NULL,
        "note" text NULL,
        ${TS}
      )`,
      `CREATE INDEX topics_verified_by_index ON topics (verified_by)`,
      `CREATE INDEX topics_study_program_id_index ON topics (study_program_id)`,
      `CREATE INDEX topics_lecturer_id_index ON topics (lecturer_id)`,

      `CREATE TABLE title_change_requests (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        requested_by bigint NOT NULL REFERENCES users (id),
        old_title varchar(255) NOT NULL,
        new_title varchar(255) NOT NULL,
        new_scope text NULL,
        reason text NOT NULL,
        status varchar(30) NOT NULL DEFAULT 'pending' CONSTRAINT title_change_requests_status_check ${inList('status', REQUEST_STATUS)},
        decided_by bigint NULL REFERENCES users (id),
        decided_at timestamptz NULL,
        "note" text NULL,
        ${TS}
      )`,
      `CREATE INDEX title_change_requests_decided_by_index ON title_change_requests (decided_by)`,
      `CREATE INDEX title_change_requests_requested_by_index ON title_change_requests (requested_by)`,
      `CREATE INDEX title_change_requests_ta_group_id_index ON title_change_requests (ta_group_id)`,

      `CREATE TABLE group_change_requests (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        requester_id bigint NOT NULL REFERENCES users (id),
        type varchar(30) NOT NULL CONSTRAINT group_change_requests_type_check ${inList('type', ['supervisor_change', 'member_change'])},
        proposal jsonb NOT NULL,
        reason text NOT NULL,
        status varchar(30) NOT NULL DEFAULT 'pending' CONSTRAINT group_change_requests_status_check ${inList('status', REQUEST_STATUS)},
        decided_by bigint NULL REFERENCES users (id),
        decided_at timestamptz NULL,
        "note" text NULL,
        ${TS}
      )`,
      `CREATE INDEX group_change_requests_decided_by_index ON group_change_requests (decided_by)`,
      `CREATE INDEX group_change_requests_requester_id_index ON group_change_requests (requester_id)`,
      `CREATE INDEX group_change_requests_ta_group_id_index ON group_change_requests (ta_group_id)`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
