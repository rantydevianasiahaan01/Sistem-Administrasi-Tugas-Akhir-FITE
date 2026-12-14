'use strict';

// Kelompok berstatus Draf sebelum dipublikasikan Koordinator TA (prototipe HTML v6 langkah 4:
// "Koordinator membentuk kelompok TAIF-1 dan mempublikasikannya").
//  · ta_groups.group_published_at NULL = draf: kelompok belum terlihat oleh anggotanya.
//  · Kelompok yang sudah ada dianggap sudah dipublikasikan (diisi created_at).
//  · DEFAULT now(): baris yang disisipkan langsung (seeder/data contoh) langsung terpublikasi;
//    GroupService::create mengisi NULL untuk kelompok baru buatan Koordinator TA.
// Berbeda dengan ta_groups.is_published / published_at yang menandai publikasi PEMBIMBING (langkah 7).

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE ta_groups ADD COLUMN group_published_at timestamptz NULL`,
      `UPDATE ta_groups SET group_published_at = COALESCE(created_at, now())`,
      `ALTER TABLE ta_groups ALTER COLUMN group_published_at SET DEFAULT now()`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [`ALTER TABLE ta_groups DROP COLUMN group_published_at`]);
  },
};
