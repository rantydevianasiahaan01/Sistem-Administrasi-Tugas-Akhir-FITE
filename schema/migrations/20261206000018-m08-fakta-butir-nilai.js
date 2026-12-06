'use strict';

// F08.4/F08.8 (desain Figma M08 › 119:1331): kolom "Fakta" (bukti pengamatan) pada setiap butir rubrik.
// Nilai dan fakta dikirim bersamaan, lalu terkunci bersama lembar nilai (score_sheets.status = locked).

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE score_items ADD COLUMN evidence text NULL`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE score_items DROP COLUMN evidence`,
    ]);
  },
};
