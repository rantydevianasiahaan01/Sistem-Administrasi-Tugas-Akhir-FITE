'use strict';

// ERD Modul 2 v2.0 · M11 Graduation (Kelompok 5): final_artifacts, graduation_letters, repository_entries.
// Artefak disetujui pembimbing tanpa verifikasi BAAF; STMS/SKL berupa PDF bernomor (F00.8 Modul 1).

const { runAll, dropAll, ID, inList } = require('../lib/helpers');

const TS = 'created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()';

const TABLES = ['final_artifacts', 'graduation_letters', 'repository_entries'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE final_artifacts (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        student_id bigint NOT NULL REFERENCES users (id),
        required_document_id bigint NOT NULL REFERENCES required_documents (id),
        file_id bigint NULL REFERENCES files (id),
        link_url varchar(500) NULL,
        round smallint NOT NULL DEFAULT 1 CONSTRAINT final_artifacts_round_check CHECK (round >= 1),
        status varchar(20) NOT NULL DEFAULT 'uploaded' CONSTRAINT final_artifacts_status_check ${inList('status', ['uploaded', 'approved', 'returned'])},
        "note" text NULL,
        reviewed_by bigint NULL REFERENCES users (id),
        reviewed_at timestamptz NULL,
        uploaded_at timestamptz NOT NULL,
        decision_history jsonb NOT NULL DEFAULT '[]',
        ${TS},
        CONSTRAINT final_artifacts_student_document_unique UNIQUE (student_id, required_document_id),
        CONSTRAINT final_artifacts_content_check CHECK (file_id IS NOT NULL OR link_url IS NOT NULL),
        CONSTRAINT final_artifacts_note_required_check CHECK (status <> 'returned' OR length(btrim(coalesce("note", ''))) > 0),
        CONSTRAINT final_artifacts_reviewer_check CHECK (status = 'uploaded' OR reviewed_by IS NOT NULL)
      )`,
      `CREATE INDEX final_artifacts_status_index ON final_artifacts (status)`,
      `CREATE INDEX final_artifacts_ta_group_id_index ON final_artifacts (ta_group_id)`,
      `CREATE INDEX final_artifacts_required_document_id_index ON final_artifacts (required_document_id)`,
      `CREATE INDEX final_artifacts_file_id_index ON final_artifacts (file_id)`,
      `CREATE INDEX final_artifacts_reviewed_by_index ON final_artifacts (reviewed_by)`,

      `CREATE TABLE graduation_letters (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        student_id bigint NOT NULL REFERENCES users (id),
        type varchar(10) NOT NULL CONSTRAINT graduation_letters_type_check ${inList('type', ['stms', 'skl'])},
        letter_number varchar(80) NOT NULL CONSTRAINT graduation_letters_letter_number_unique UNIQUE,
        file_id bigint NOT NULL REFERENCES files (id),
        assessment_result_id bigint NULL REFERENCES assessment_results (id),
        final_grade_id bigint NULL REFERENCES final_grades (id),
        is_yudisium_ready boolean NOT NULL DEFAULT false,
        issued_by bigint NOT NULL REFERENCES users (id),
        issued_on date NOT NULL,
        ${TS},
        CONSTRAINT graduation_letters_student_type_unique UNIQUE (student_id, type),
        CONSTRAINT graduation_letters_stms_check CHECK (type <> 'stms' OR assessment_result_id IS NOT NULL),
        CONSTRAINT graduation_letters_skl_check CHECK (type <> 'skl' OR final_grade_id IS NOT NULL),
        CONSTRAINT graduation_letters_yudisium_check CHECK (NOT is_yudisium_ready OR type = 'skl')
      )`,
      `CREATE INDEX graduation_letters_ta_group_id_index ON graduation_letters (ta_group_id)`,
      `CREATE INDEX graduation_letters_file_id_index ON graduation_letters (file_id)`,
      `CREATE INDEX graduation_letters_assessment_result_id_index ON graduation_letters (assessment_result_id)`,
      `CREATE INDEX graduation_letters_final_grade_id_index ON graduation_letters (final_grade_id)`,
      `CREATE INDEX graduation_letters_issued_by_index ON graduation_letters (issued_by)`,

      `CREATE TABLE repository_entries (
        ${ID},
        ta_group_id bigint NOT NULL CONSTRAINT repository_entries_ta_group_unique UNIQUE REFERENCES ta_groups (id),
        title varchar(300) NOT NULL,
        abstract text NOT NULL,
        year smallint NOT NULL,
        is_published boolean NOT NULL DEFAULT false,
        ${TS}
      )`,
      // Pencarian judul dan abstrak (F11.5).
      `CREATE INDEX repository_entries_search_index ON repository_entries USING GIN (to_tsvector('simple', title || ' ' || abstract))`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
