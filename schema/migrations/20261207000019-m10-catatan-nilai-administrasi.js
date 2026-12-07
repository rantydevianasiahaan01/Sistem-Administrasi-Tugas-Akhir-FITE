'use strict';

// F10.1 (desain Figma M10 › 143:76): kolom "Catatan alasan" (opsional) pada setiap nilai administrasi,
// mis. "Satu berkas terlambat satu hari." Diisi Koordinator TA bersama skor.

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE administration_scores ADD COLUMN note varchar(500) NULL`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE administration_scores DROP COLUMN note`,
    ]);
  },
};
