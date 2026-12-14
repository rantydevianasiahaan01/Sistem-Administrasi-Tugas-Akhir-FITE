'use strict';

// FR-M00-13 (Route API v3 §4.4): pengumuman dibuat sebagai draf lalu diterbitkan lewat
// POST /announcements/{announcement}/publish. Skema awal (migrasi 05) mewajibkan published_at,
// sehingga draf tidak bisa disimpan. Migrasi ini membuat published_at boleh NULL:
//   published_at IS NULL     = draf (hanya pembuat yang melihat)
//   published_at IS NOT NULL = terbit
// Indeks parsial membantu daftar pengumuman terbit (Beranda, GET /announcements).

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE announcements ALTER COLUMN published_at DROP NOT NULL`,
      `CREATE INDEX announcements_published_listing_index ON announcements (is_pinned DESC, published_at DESC) WHERE published_at IS NOT NULL`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `DROP INDEX IF EXISTS announcements_published_listing_index`,
      // Draf tidak punya padanan di skema lama; hapus sebelum mengembalikan NOT NULL.
      `DELETE FROM announcements WHERE published_at IS NULL`,
      `ALTER TABLE announcements ALTER COLUMN published_at SET NOT NULL`,
    ]);
  },
};
