'use strict';

// Akun (revisi 9 Des 2026): NIM/NIP disimpan persis seperti didaftarkan BAAF, mis. "11S24028" (huruf S kapital),
// dan login harus sama persis. Batasan "username harus huruf kecil" dihapus; keunikan tanpa membedakan huruf
// besar/kecil tetap dijaga oleh indeks users_username_lower_unique.

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE users DROP CONSTRAINT IF EXISTS users_username_lowercase_check`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `UPDATE users SET username = lower(username) WHERE username <> lower(username)`,
      `ALTER TABLE users ADD CONSTRAINT users_username_lowercase_check CHECK (username = lower(username))`,
    ]);
  },
};
