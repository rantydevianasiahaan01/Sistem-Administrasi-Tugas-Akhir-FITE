'use strict';

// Syarat dimulai sub-tahap (12 Des 2026), mengikuti tabel alur TA: mis. "Konfirmasi topik akhir" dimulai setelah
// "Pembimbing ditetapkan".

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [`ALTER TABLE stages ADD COLUMN prerequisite varchar(200) NULL`]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [`ALTER TABLE stages DROP COLUMN prerequisite`]);
  },
};
