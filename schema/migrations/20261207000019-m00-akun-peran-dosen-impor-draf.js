'use strict';

// Akun Pengguna (masukan 7 Des 2026):
// - users.can_supervise / can_examine: BAAF menandai dosen sebagai Dosen Pembimbing, Dosen Penguji, atau keduanya.
//   Akun dosen lama tetap boleh keduanya (DEFAULT true). Penugasan nyata per kelompok tetap di group_lecturers.
// - user_imports: impor dua langkah (draf pratinjau → konfirmasi) dan riwayat akun yang dibuat per impor.

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE users ADD COLUMN can_supervise boolean NOT NULL DEFAULT true`,
      `ALTER TABLE users ADD COLUMN can_examine boolean NOT NULL DEFAULT true`,
      `ALTER TABLE user_imports ADD COLUMN preview_rows jsonb NULL`,
      `ALTER TABLE user_imports ADD COLUMN created_accounts jsonb NULL`,
      `ALTER TABLE user_imports DROP CONSTRAINT user_imports_status_check`,
      `ALTER TABLE user_imports ADD CONSTRAINT user_imports_status_check
         CHECK (status IN ('draft', 'queued', 'done', 'failed', 'cancelled'))`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `DELETE FROM user_imports WHERE status IN ('draft', 'cancelled')`,
      `ALTER TABLE user_imports DROP CONSTRAINT user_imports_status_check`,
      `ALTER TABLE user_imports ADD CONSTRAINT user_imports_status_check CHECK (status IN ('queued', 'done', 'failed'))`,
      `ALTER TABLE user_imports DROP COLUMN created_accounts`,
      `ALTER TABLE user_imports DROP COLUMN preview_rows`,
      `ALTER TABLE users DROP COLUMN can_examine`,
      `ALTER TABLE users DROP COLUMN can_supervise`,
    ]);
  },
};
