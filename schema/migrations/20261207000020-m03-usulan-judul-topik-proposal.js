'use strict';

// Usulan judul (masukan 7 Des 2026 malam):
// - title_proposals.topic_id: usulan yang mengambil topik dosen. Usulan bertopik hanya tampil ke dosen pemilik topik;
//   usulan judul sendiri tampil ke semua dosen prodi. Berkas proposal (PDF) wajib = short_proposal_file_id (sudah ada).
// - Peran akun disederhanakan menjadi Mahasiswa / Dosen / Koordinator TA, sehingga penanda kemampuan dosen
//   (users.can_supervise / can_examine dari migrasi 019) tidak dipakai lagi.

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE title_proposals ADD COLUMN topic_id bigint NULL REFERENCES topics(id) ON DELETE SET NULL`,
      `CREATE INDEX title_proposals_topic_id_index ON title_proposals (topic_id)`,
      `ALTER TABLE users DROP COLUMN IF EXISTS can_supervise`,
      `ALTER TABLE users DROP COLUMN IF EXISTS can_examine`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE users ADD COLUMN can_supervise boolean NOT NULL DEFAULT true`,
      `ALTER TABLE users ADD COLUMN can_examine boolean NOT NULL DEFAULT true`,
      `DROP INDEX IF EXISTS title_proposals_topic_id_index`,
      `ALTER TABLE title_proposals DROP COLUMN topic_id`,
    ]);
  },
};
