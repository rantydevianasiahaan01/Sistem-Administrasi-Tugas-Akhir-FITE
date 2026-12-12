'use strict';

// LA mingguan (12 Des 2026, bagan alur MoM/LA): Pembimbing 1 mengunduh LA mahasiswa, menandatanganinya, lalu
// mengunggah berkas bertanda tangan saat menyetujui. Berkas asli mahasiswa tetap di file_id.
//  · signed_file_id NULL selama LA belum disetujui Pembimbing 1 (dikosongkan lagi saat kelompok mengunggah ulang).

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE weekly_activity_reports ADD COLUMN signed_file_id bigint NULL REFERENCES files (id)`,
      `CREATE INDEX weekly_activity_reports_signed_file_id_index ON weekly_activity_reports (signed_file_id)`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [`ALTER TABLE weekly_activity_reports DROP COLUMN signed_file_id`]);
  },
};
