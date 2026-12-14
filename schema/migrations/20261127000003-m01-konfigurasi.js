'use strict';

// ERD v1.8.1 · M01 Configuration (tanpa form_templates, yang butuh files → migrasi 05).
// 10 tabel: program_configurations, stages, stage_approval_steps, required_documents,
// timeline_activities, eligibility_requirements, assessment_components,
// component_assessor_shares, grade_scales, result_classifications.
// FK komposit (academic_period_id, study_program_id) → academic_periods (id, study_program_id) [C1].

const { runAll, dropAll, ID, TS, inList } = require('../lib/helpers');

const TABLES = [
  'program_configurations', 'stages', 'stage_approval_steps', 'required_documents',
  'timeline_activities', 'eligibility_requirements', 'assessment_components',
  'component_assessor_shares', 'grade_scales', 'result_classifications',
];

// Kolom prodi + periode + FK komposit, dipakai banyak tabel konfigurasi.
const scoped = (table) => `
        study_program_id bigint NOT NULL REFERENCES study_programs (id),
        academic_period_id bigint NOT NULL,
        CONSTRAINT ${table}_period_program_fk FOREIGN KEY (academic_period_id, study_program_id)
          REFERENCES academic_periods (id, study_program_id)`;
const periodIndex = (table) =>
  `CREATE INDEX ${table}_period_program_fk_index ON ${table} (academic_period_id, study_program_id)`;

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE program_configurations (
        ${ID},
        ${scoped('program_configurations')},
        parameters jsonb NOT NULL,
        version int NOT NULL DEFAULT 1 CONSTRAINT program_configurations_version_check CHECK (version >= 1),
        ${TS},
        CONSTRAINT program_configurations_program_period_unique UNIQUE (study_program_id, academic_period_id)
      )`,
      periodIndex('program_configurations'),

      `CREATE TABLE stages (
        ${ID},
        ${scoped('stages')},
        name varchar(100) NOT NULL,
        "order" int NOT NULL CONSTRAINT stages_order_check CHECK ("order" >= 1),
        phase varchar(30) NOT NULL CONSTRAINT stages_phase_check ${inList('phase', ['ta_1', 'ta_2'])},
        mode varchar(30) NOT NULL CONSTRAINT stages_mode_check ${inList('mode', ['approval_chain', 'timeline_only'])},
        is_active boolean NOT NULL DEFAULT true,
        ${TS},
        CONSTRAINT stages_program_period_name_unique UNIQUE (study_program_id, academic_period_id, name),
        CONSTRAINT stages_program_period_order_unique UNIQUE (study_program_id, academic_period_id, "order") DEFERRABLE INITIALLY IMMEDIATE
      )`,
      periodIndex('stages'),

      `CREATE TABLE stage_approval_steps (
        ${ID},
        stage_id bigint NOT NULL REFERENCES stages (id) ON DELETE CASCADE,
        step_order int NOT NULL CONSTRAINT stage_approval_steps_step_order_check CHECK (step_order >= 1),
        approver_role varchar(30) NOT NULL CONSTRAINT stage_approval_steps_approver_role_check ${inList('approver_role', ['supervisor', 'coordinator'])},
        ${TS},
        CONSTRAINT stage_approval_steps_stage_order_unique UNIQUE (stage_id, step_order)
      )`,

      `CREATE TABLE required_documents (
        ${ID},
        stage_id bigint NOT NULL REFERENCES stages (id) ON DELETE RESTRICT,
        name varchar(150) NOT NULL,
        allowed_formats varchar(100) NOT NULL,
        max_size_mb int NOT NULL DEFAULT 10 CONSTRAINT required_documents_max_size_mb_check CHECK (max_size_mb > 0),
        scope varchar(30) NOT NULL CONSTRAINT required_documents_scope_check ${inList('scope', ['per_group', 'per_student'])},
        is_required boolean NOT NULL DEFAULT true,
        turnitin_limit decimal(5,2) NULL CONSTRAINT required_documents_turnitin_limit_check CHECK (turnitin_limit BETWEEN 0 AND 100),
        genai_limit decimal(5,2) NULL CONSTRAINT required_documents_genai_limit_check CHECK (genai_limit BETWEEN 0 AND 100),
        is_active boolean NOT NULL DEFAULT true,
        ${TS},
        CONSTRAINT required_documents_stage_name_unique UNIQUE (stage_id, name)
      )`,

      `CREATE TABLE timeline_activities (
        ${ID},
        academic_period_id bigint NOT NULL REFERENCES academic_periods (id) ON DELETE CASCADE,
        stage_id bigint NULL REFERENCES stages (id),
        activity_type varchar(30) NOT NULL DEFAULT 'ta_activity' CONSTRAINT timeline_activities_activity_type_check ${inList('activity_type', ['ta_activity', 'info'])},
        name varchar(150) NOT NULL,
        week_number int NOT NULL CONSTRAINT timeline_activities_week_number_check CHECK (week_number >= 0),
        normal_open_at timestamptz NULL,
        normal_close_at timestamptz NULL,
        extra_open_at timestamptz NULL,
        extra_close_at timestamptz NULL,
        ${TS},
        CONSTRAINT timeline_activities_normal_window_check CHECK (normal_close_at IS NULL OR normal_close_at >= normal_open_at),
        CONSTRAINT timeline_activities_extra_window_check CHECK (extra_close_at IS NULL OR extra_close_at >= extra_open_at)
      )`,
      `CREATE INDEX timeline_activities_period_week_index ON timeline_activities (academic_period_id, week_number)`,
      `CREATE INDEX timeline_activities_stage_id_index ON timeline_activities (stage_id)`,

      `CREATE TABLE eligibility_requirements (
        ${ID},
        ${scoped('eligibility_requirements')},
        name varchar(150) NOT NULL,
        value_type varchar(30) NOT NULL CONSTRAINT eligibility_requirements_value_type_check ${inList('value_type', ['number', 'letter', 'file_only'])},
        min_value varchar(50) NULL,
        alternatives jsonb NULL,
        requires_proof boolean NOT NULL DEFAULT true,
        is_active boolean NOT NULL DEFAULT true,
        ${TS},
        CONSTRAINT eligibility_requirements_program_period_name_unique UNIQUE (study_program_id, academic_period_id, name)
      )`,
      periodIndex('eligibility_requirements'),

      `CREATE TABLE assessment_components (
        ${ID},
        ${scoped('assessment_components')},
        phase varchar(30) NOT NULL CONSTRAINT assessment_components_phase_check ${inList('phase', ['ta_1', 'ta_2'])},
        parent_id bigint NULL REFERENCES assessment_components (id) ON DELETE CASCADE,
        name varchar(150) NOT NULL,
        weight decimal(5,2) NOT NULL CONSTRAINT assessment_components_weight_check CHECK (weight BETWEEN 0 AND 100),
        responsible_role varchar(30) NOT NULL CONSTRAINT assessment_components_responsible_role_check ${inList('responsible_role', ['supervisor', 'examiner_1', 'examiner_2', 'coordinator'])},
        rubric jsonb NULL,
        ${TS}
      )`,
      `CREATE INDEX assessment_components_parent_id_index ON assessment_components (parent_id)`,
      `CREATE INDEX assessment_components_study_program_id_index ON assessment_components (study_program_id)`,
      periodIndex('assessment_components'),

      `CREATE TABLE component_assessor_shares (
        ${ID},
        assessment_component_id bigint NOT NULL REFERENCES assessment_components (id) ON DELETE CASCADE,
        assessor_role varchar(30) NOT NULL CONSTRAINT component_assessor_shares_assessor_role_check ${inList('assessor_role', ['supervisor', 'examiner_1', 'examiner_2', 'coordinator'])},
        share decimal(5,2) NOT NULL CONSTRAINT component_assessor_shares_share_check CHECK (share BETWEEN 0 AND 100),
        CONSTRAINT component_assessor_shares_component_role_unique UNIQUE (assessment_component_id, assessor_role)
      )`,

      `CREATE TABLE grade_scales (
        ${ID},
        ${scoped('grade_scales')},
        letter varchar(2) NOT NULL,
        grade_point decimal(3,2) NOT NULL,
        min_score decimal(5,2) NOT NULL,
        max_score decimal(5,2) NOT NULL,
        is_min_pass boolean NOT NULL DEFAULT false,
        is_max_extra_window boolean NOT NULL DEFAULT false,
        ${TS},
        CONSTRAINT grade_scales_scores_check CHECK (min_score BETWEEN 0 AND 100 AND max_score BETWEEN 0 AND 100 AND min_score <= max_score),
        CONSTRAINT grade_scales_program_period_letter_unique UNIQUE (study_program_id, academic_period_id, letter)
      )`,
      periodIndex('grade_scales'),

      `CREATE TABLE result_classifications (
        ${ID},
        ${scoped('result_classifications')},
        name varchar(100) NOT NULL,
        description text NULL,
        "order" int NOT NULL,
        ${TS},
        CONSTRAINT result_classifications_program_period_name_unique UNIQUE (study_program_id, academic_period_id, name)
      )`,
      periodIndex('result_classifications'),
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
