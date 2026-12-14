'use strict';

// ERD Modul 2 v2.0 · M10 FinalGrades (Kelompok 5): administration_scores, final_grades, grade_appeals.
// Nilai akhir tanpa hash; status draft → finalized → published oleh Koordinator TA.
// report_exports (ekspor nilai F10.5) milik M12 Progress dan dibuat di migrasi M12.

const { runAll, dropAll, ID, inList } = require('../lib/helpers');

const TS = 'created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()';

const TABLES = ['administration_scores', 'final_grades', 'grade_appeals'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE administration_scores (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        student_id bigint NOT NULL REFERENCES users (id),
        phase varchar(10) NOT NULL CONSTRAINT administration_scores_phase_check ${inList('phase', ['ta_1', 'ta_2'])},
        assessment_component_id bigint NOT NULL REFERENCES assessment_components (id),
        score numeric(5,2) NOT NULL CONSTRAINT administration_scores_score_check CHECK (score >= 0),
        entered_by bigint NOT NULL REFERENCES users (id),
        ${TS},
        CONSTRAINT administration_scores_student_phase_component_unique UNIQUE (student_id, phase, assessment_component_id)
      )`,
      `CREATE INDEX administration_scores_ta_group_id_index ON administration_scores (ta_group_id)`,
      `CREATE INDEX administration_scores_assessment_component_id_index ON administration_scores (assessment_component_id)`,
      `CREATE INDEX administration_scores_entered_by_index ON administration_scores (entered_by)`,

      `CREATE TABLE final_grades (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        student_id bigint NOT NULL REFERENCES users (id),
        academic_period_id bigint NOT NULL REFERENCES academic_periods (id),
        phase varchar(10) NOT NULL CONSTRAINT final_grades_phase_check ${inList('phase', ['ta_1', 'ta_2'])},
        defense_score numeric(6,3) NULL,
        supervision_score numeric(6,3) NULL,
        examination_score numeric(6,3) NULL,
        administration_score numeric(6,3) NULL,
        final_score numeric(6,3) NULL,
        letter varchar(2) NULL,
        status varchar(20) NOT NULL DEFAULT 'draft' CONSTRAINT final_grades_status_check ${inList('status', ['draft', 'finalized', 'published'])},
        finalized_by bigint NULL REFERENCES users (id),
        finalized_at timestamptz NULL,
        published_at timestamptz NULL,
        decision_history jsonb NOT NULL DEFAULT '[]',
        ${TS},
        CONSTRAINT final_grades_student_phase_unique UNIQUE (student_id, phase),
        CONSTRAINT final_grades_finalized_check CHECK (status = 'draft' OR (final_score IS NOT NULL AND letter IS NOT NULL AND finalized_at IS NOT NULL)),
        CONSTRAINT final_grades_published_check CHECK (status <> 'published' OR published_at IS NOT NULL)
      )`,
      `CREATE INDEX final_grades_academic_period_id_status_index ON final_grades (academic_period_id, status)`,
      `CREATE INDEX final_grades_ta_group_id_index ON final_grades (ta_group_id)`,
      `CREATE INDEX final_grades_finalized_by_index ON final_grades (finalized_by)`,

      `CREATE TABLE grade_appeals (
        ${ID},
        final_grade_id bigint NOT NULL REFERENCES final_grades (id),
        submitted_by bigint NOT NULL REFERENCES users (id),
        reason text NOT NULL CONSTRAINT grade_appeals_reason_check CHECK (length(btrim(reason)) > 0),
        status varchar(20) NOT NULL DEFAULT 'pending' CONSTRAINT grade_appeals_status_check ${inList('status', ['pending', 'accepted', 'rejected'])},
        decision_note text NULL,
        decided_by bigint NULL REFERENCES users (id),
        decided_at timestamptz NULL,
        ${TS},
        CONSTRAINT grade_appeals_decision_check CHECK (status = 'pending' OR (decided_by IS NOT NULL AND length(btrim(coalesce(decision_note, ''))) > 0))
      )`,
      `CREATE INDEX grade_appeals_final_grade_id_index ON grade_appeals (final_grade_id)`,
      `CREATE INDEX grade_appeals_submitted_by_index ON grade_appeals (submitted_by)`,
      `CREATE INDEX grade_appeals_decided_by_index ON grade_appeals (decided_by)`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
