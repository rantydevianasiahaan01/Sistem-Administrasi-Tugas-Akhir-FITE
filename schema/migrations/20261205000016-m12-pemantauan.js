'use strict';

// ERD Modul 2 v2.0 · M12 Progress (Kelompok 5): report_exports, early_warnings.
// report_exports mencatat ekspor rekap TA/SK oleh BAAF (F12.4) dan ekspor nilai oleh Koordinator (F10.5).
// Empat view dashboard dan statistik dibuat di migrasi terpisah.

const { runAll, dropAll, ID, inList } = require('../lib/helpers');

const TS = 'created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()';

const TABLES = ['report_exports', 'early_warnings'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE report_exports (
        ${ID},
        requested_by bigint NOT NULL REFERENCES users (id),
        type varchar(20) NOT NULL CONSTRAINT report_exports_type_check ${inList('type', ['ta_recap_sk', 'final_grades'])},
        academic_period_id bigint NULL REFERENCES academic_periods (id),
        study_program_id bigint NULL REFERENCES study_programs (id),
        file_id bigint NULL REFERENCES files (id),
        status varchar(20) NOT NULL DEFAULT 'queued' CONSTRAINT report_exports_status_check ${inList('status', ['queued', 'done', 'failed'])},
        finished_at timestamptz NULL,
        ${TS}
      )`,
      `CREATE INDEX report_exports_requested_by_created_at_index ON report_exports (requested_by, created_at)`,
      `CREATE INDEX report_exports_academic_period_id_index ON report_exports (academic_period_id)`,
      `CREATE INDEX report_exports_study_program_id_index ON report_exports (study_program_id)`,
      `CREATE INDEX report_exports_file_id_index ON report_exports (file_id)`,

      `CREATE TABLE early_warnings (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        type varchar(30) NOT NULL CONSTRAINT early_warnings_type_check ${inList('type', ['behind_timeline', 'low_guidance'])},
        message text NOT NULL,
        detected_at timestamptz NOT NULL,
        resolved_at timestamptz NULL,
        ${TS}
      )`,
      // Satu peringatan aktif per jenis per kelompok.
      `CREATE UNIQUE INDEX early_warnings_active_unique ON early_warnings (ta_group_id, type) WHERE resolved_at IS NULL`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
