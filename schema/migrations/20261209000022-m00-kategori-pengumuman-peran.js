'use strict';

// Pengumuman (revisi 9 Des 2026): kategori "Mahasiswa" dan "Dosen". Pengumuman berkategori Mahasiswa hanya tampil
// bagi akun mahasiswa (prodi target: S1IF/S1SI/S1TE), kategori Dosen hanya bagi dosen dan Koordinator TA.

const { runAll, inList } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE announcements DROP CONSTRAINT announcements_category_check`,
      `ALTER TABLE announcements ADD CONSTRAINT announcements_category_check ${inList('category', ['fite', 'baaf', 'coordinator', 'info', 'mahasiswa', 'dosen'])}`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `UPDATE announcements SET category = 'info' WHERE category IN ('mahasiswa', 'dosen')`,
      `ALTER TABLE announcements DROP CONSTRAINT announcements_category_check`,
      `ALTER TABLE announcements ADD CONSTRAINT announcements_category_check ${inList('category', ['fite', 'baaf', 'coordinator', 'info'])}`,
    ]);
  },
};
