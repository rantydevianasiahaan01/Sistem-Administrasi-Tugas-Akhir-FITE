'use strict';

// Template dokumen wajib (13 Des 2026): Koordinator TA dapat mengunggah template untuk setiap dokumen wajib; mahasiswa
// mengunduhnya di tab Dokumen kelompok.

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE required_documents ADD COLUMN template_file_id bigint NULL REFERENCES files (id)`,
      `CREATE INDEX required_documents_template_file_id_index ON required_documents (template_file_id)`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [`ALTER TABLE required_documents DROP COLUMN template_file_id`]);
  },
};
