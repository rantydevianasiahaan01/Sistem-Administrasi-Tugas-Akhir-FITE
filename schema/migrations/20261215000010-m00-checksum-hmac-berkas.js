'use strict';

// K-02 (docs/ANALISIS-KRIPTOGRAFI.md, 15 Des 2026): HMAC-SHA256 isi berkas dengan kunci terpisah dari APP_KEY
// (MODUL1_FILE_HMAC_KEY). checksum_sha256 hanya mendeteksi kerusakan; checksum_hmac mendeteksi pemalsuan oleh pihak
// yang dapat menulis ke disk dan basis data tetapi tidak memegang kunci. NULL = berkas lama / kunci belum diatur.

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE files ADD COLUMN checksum_hmac char(64) NULL
         CONSTRAINT files_checksum_hmac_check CHECK (checksum_hmac ~ '^[0-9a-f]{64}$')`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [`ALTER TABLE files DROP COLUMN checksum_hmac`]);
  },
};
