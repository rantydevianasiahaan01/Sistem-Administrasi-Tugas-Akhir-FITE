'use strict';

// Akun (revisi 9 Des 2026): seluruh NIM mahasiswa memakai huruf kapital, mis. "11s24028" → "11S24028", agar sama di
// semua tempat (login, daftar akun, header, impor). Hanya akun mahasiswa yang usernamenya berupa huruf+angka.
// Login peka huruf besar/kecil, jadi setelah migrasi ini mahasiswa masuk dengan NIM berhuruf kapital.

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `UPDATE users SET username = upper(username), updated_at = now()
        WHERE account_type = 'student' AND username ~ '^[A-Za-z0-9]+$' AND username <> upper(username)`,
    ]);
  },

  async down() {
    // Tidak dikembalikan: bentuk huruf kecil lama tidak tercatat dan login tetap tanpa beda keunikan.
  },
};
