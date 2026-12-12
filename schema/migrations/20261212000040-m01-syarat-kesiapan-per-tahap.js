'use strict';

// Syarat kesiapan maju per tahap utama (12 Des 2026): Koordinator TA menentukan minimum MoM disetujui dan minimum
// LA mingguan tervalidasi untuk Seminar Proposal, Sidang TA-I, Seminar Hasil, dan Sidang TA-II masing-masing.
//  · min_mom NULL = memakai parameter profil min_guidance.count; min_la NULL = tidak disyaratkan.
//  · Dihitung sejak tahap utama sebelumnya dilaksanakan (lihat DatabaseReadinessService).

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE stages ADD COLUMN min_mom smallint NULL CONSTRAINT stages_min_mom_check CHECK (min_mom BETWEEN 0 AND 50)`,
      `ALTER TABLE stages ADD COLUMN min_la smallint NULL CONSTRAINT stages_min_la_check CHECK (min_la BETWEEN 0 AND 30)`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [`ALTER TABLE stages DROP COLUMN min_la`, `ALTER TABLE stages DROP COLUMN min_mom`]);
  },
};
