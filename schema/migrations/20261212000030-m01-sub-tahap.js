'use strict';

// Sub-tahap (12 Des 2026): tahap boleh punya induk. Empat tahap utama (Seminar Proposal, Sidang TA-I, Seminar Hasil,
// Sidang TA-II) menjadi tab di Konfigurasi Prodi › Tahapan TA; sub-tahap (mis. Pengajuan Judul, Bimbingan Proposal)
// masuk ke tab tahap utamanya. Bagi fitur lain sub-tahap tetap tahap biasa (urutan, rantai approval, dokumen).
//  · parent_stage_id NULL = tahap utama.
//  · ON DELETE RESTRICT: tahap utama yang masih punya sub-tahap tidak dapat dihapus.

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE stages ADD COLUMN parent_stage_id bigint NULL
        CONSTRAINT stages_parent_stage_fk REFERENCES stages (id) ON DELETE RESTRICT`,
      `CREATE INDEX stages_parent_stage_id_index ON stages (parent_stage_id)`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [`ALTER TABLE stages DROP COLUMN parent_stage_id`]);
  },
};
