'use strict';

// ERD v1.8.1 · M02 Registration (ta_registrations) dan M03 inti (ta_groups).
// Tabel yang butuh files dibuat di migrasi 06.

const { runAll, dropAll, ID, TS, inList } = require('../lib/helpers');

const TABLES = ['ta_registrations', 'ta_groups'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE ta_registrations (
        ${ID},
        student_id bigint NOT NULL REFERENCES users (id),
        academic_period_id bigint NOT NULL REFERENCES academic_periods (id),
        status varchar(30) NOT NULL DEFAULT 'draft' CONSTRAINT ta_registrations_status_check ${inList('status', ['draft', 'pending', 'eligible', 'needs_fix', 'ineligible'])},
        submitted_at timestamptz NULL,
        decided_by bigint NULL REFERENCES users (id),
        decided_at timestamptz NULL,
        decision_reason text NULL,
        decision_history jsonb NULL,
        ${TS},
        CONSTRAINT ta_registrations_reason_required_check CHECK (status NOT IN ('needs_fix', 'ineligible') OR decision_reason IS NOT NULL),
        CONSTRAINT ta_registrations_student_period_unique UNIQUE (student_id, academic_period_id)
      )`,
      `CREATE INDEX ta_registrations_decided_by_index ON ta_registrations (decided_by)`,
      `CREATE INDEX ta_registrations_academic_period_id_index ON ta_registrations (academic_period_id)`,
      `CREATE INDEX ta_registrations_period_status_index ON ta_registrations (academic_period_id, status)`,

      `CREATE TABLE ta_groups (
        ${ID},
        study_program_id bigint NOT NULL REFERENCES study_programs (id),
        academic_period_id bigint NOT NULL,
        name varchar(20) NOT NULL,
        sequence_number int NOT NULL CONSTRAINT ta_groups_sequence_number_check CHECK (sequence_number >= 1),
        official_code varchar(40) NOT NULL,
        current_title varchar(255) NULL,
        room_stage varchar(30) NOT NULL DEFAULT 'a' CONSTRAINT ta_groups_room_stage_check ${inList('room_stage', ['a', 'b', 'c'])},
        config_version int NOT NULL,
        config_snapshot jsonb NOT NULL,
        is_published boolean NOT NULL DEFAULT false,
        published_at timestamptz NULL,
        created_by bigint NOT NULL REFERENCES users (id),
        ${TS},
        CONSTRAINT ta_groups_period_program_fk FOREIGN KEY (academic_period_id, study_program_id)
          REFERENCES academic_periods (id, study_program_id),
        CONSTRAINT ta_groups_program_period_name_unique UNIQUE (study_program_id, academic_period_id, name),
        CONSTRAINT ta_groups_program_period_sequence_unique UNIQUE (study_program_id, academic_period_id, sequence_number),
        CONSTRAINT ta_groups_id_program_unique UNIQUE (id, study_program_id)
      )`,
      `CREATE INDEX ta_groups_created_by_index ON ta_groups (created_by)`,
      `CREATE INDEX ta_groups_period_program_fk_index ON ta_groups (academic_period_id, study_program_id)`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
