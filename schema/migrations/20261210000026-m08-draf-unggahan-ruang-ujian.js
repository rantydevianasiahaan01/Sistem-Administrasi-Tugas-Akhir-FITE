'use strict';

// Temuan demo M08 (14, 16, 21): unggahan Ruang Ujian yang belum dikirim tersimpan sebagai draf,
// sehingga tidak hilang saat dosen membatalkan konfirmasi, berpindah tab, atau meninggalkan halaman.
// Satu draf per jadwal, dosen, dan jenis (daftar hadir, lembar feedback, berita acara).
// Draf berita acara juga menyimpan hasil yang dipilih Ketua Sidang.

const { runAll, ID, inList } = require('../lib/helpers');

const TS = 'created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()';
const KINDS = ['attendance', 'feedback', 'minutes'];
const OUTCOMES = ['passed_without_revision', 'passed_with_revision', 'failed_retake'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE assessment_upload_drafts (
        ${ID},
        assessment_schedule_id bigint NOT NULL REFERENCES assessment_schedules (id) ON DELETE CASCADE,
        lecturer_id bigint NOT NULL REFERENCES users (id),
        kind varchar(20) NOT NULL CONSTRAINT assessment_upload_drafts_kind_check ${inList('kind', KINDS)},
        file_id bigint NOT NULL REFERENCES files (id),
        outcome varchar(30) NULL CONSTRAINT assessment_upload_drafts_outcome_check ${inList('outcome', OUTCOMES)},
        ${TS},
        CONSTRAINT assessment_upload_drafts_unique UNIQUE (assessment_schedule_id, lecturer_id, kind)
      )`,
      `CREATE INDEX assessment_upload_drafts_file_id_index ON assessment_upload_drafts (file_id)`,
      `CREATE INDEX assessment_upload_drafts_lecturer_id_index ON assessment_upload_drafts (lecturer_id)`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `DROP TABLE assessment_upload_drafts`,
    ]);
  },
};
