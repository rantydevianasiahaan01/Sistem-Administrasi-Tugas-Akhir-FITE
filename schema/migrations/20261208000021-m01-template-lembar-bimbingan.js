'use strict';

// Template form (masukan 8 Des 2026): mahasiswa mengunduh template, mengisinya di komputer masing-masing, lalu
// mengunggahnya kembali. Ditambah jenis "lembar_bimbingan" (formulir/rekap bimbingan TA-I & TA-II dan dokumen
// "Lembar Bimbingan" tahap Seminar Proposal).

const { runAll, inList } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE form_templates DROP CONSTRAINT form_templates_type_check`,
      `ALTER TABLE form_templates ADD CONSTRAINT form_templates_type_check ${inList('type', ['mom', 'la', 'spm_sempro', 'lembar_bimbingan'])}`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `DELETE FROM form_templates WHERE type = 'lembar_bimbingan'`,
      `ALTER TABLE form_templates DROP CONSTRAINT form_templates_type_check`,
      `ALTER TABLE form_templates ADD CONSTRAINT form_templates_type_check ${inList('type', ['mom', 'la', 'spm_sempro'])}`,
    ]);
  },
};
