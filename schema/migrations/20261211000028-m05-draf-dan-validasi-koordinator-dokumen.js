'use strict';

// Prototipe HTML v6 langkah 9–11 (review klien 2 Des 2026):
//  · Mahasiswa mengunggah dokumen sebagai DRAF, memeriksanya, lalu MENGIRIM ke pembimbing (status `draft`).
//  · Dokumen tertentu (mis. LA MoM per kegiatan) setelah disetujui pembimbing masih divalidasi Koordinator TA
//    (status `pending_coordinator`). Ditandai per dokumen wajib lewat `requires_coordinator_validation`.
//  · document_reviews mencatat tingkat keputusan: pembimbing atau Koordinator.
// Kontrak publik SubmissionStatus tidak berubah: `draft` dibaca sebagai not_uploaded, `pending_coordinator`
// sebagai pending_review (lihat DatabaseDocumentReader).

const { runAll, inList } = require('../lib/helpers');

const OLD = ['not_uploaded', 'pending_review', 'approved', 'revision_needed'];
const NEW = ['not_uploaded', 'draft', 'pending_review', 'pending_coordinator', 'approved', 'revision_needed'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `ALTER TABLE document_submissions DROP CONSTRAINT document_submissions_status_check`,
      `ALTER TABLE document_submissions ADD CONSTRAINT document_submissions_status_check ${inList('status', NEW)}`,
      `ALTER TABLE document_submissions ADD COLUMN submitted_at timestamptz NULL`,
      `UPDATE document_submissions SET submitted_at = updated_at WHERE status <> 'not_uploaded'`,

      `ALTER TABLE document_reviews ADD COLUMN level varchar(20) NOT NULL DEFAULT 'supervisor'
        CONSTRAINT document_reviews_level_check ${inList('level', ['supervisor', 'coordinator'])}`,

      `ALTER TABLE required_documents ADD COLUMN requires_coordinator_validation boolean NOT NULL DEFAULT false`,
      // Konfigurasi yang sudah ada: LA MoM per kegiatan divalidasi Koordinator (sesuai prototipe v6).
      `UPDATE required_documents SET requires_coordinator_validation = true WHERE name ILIKE 'LA MoM%'`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `UPDATE document_submissions SET status = 'not_uploaded', file_id = NULL WHERE status = 'draft'`,
      `UPDATE document_submissions SET status = 'approved' WHERE status = 'pending_coordinator'`,
      `ALTER TABLE document_submissions DROP CONSTRAINT document_submissions_status_check`,
      `ALTER TABLE document_submissions ADD CONSTRAINT document_submissions_status_check ${inList('status', OLD)}`,
      `ALTER TABLE document_submissions DROP COLUMN submitted_at`,
      `ALTER TABLE document_reviews DROP COLUMN level`,
      `ALTER TABLE required_documents DROP COLUMN requires_coordinator_validation`,
    ]);
  },
};
