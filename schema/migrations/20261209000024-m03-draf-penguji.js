'use strict';

// Penetapan Penguji (revisi 9 Des 2026, prototipe HTML v6 #/koor/penguji): Koordinator dapat menyimpan pilihan
// Penguji 1 & 2 sebagai DRAF sebelum dipublikasikan. Draf tidak memberi peran apa pun kepada dosen (belum ada baris
// group_lecturers) dan tidak dikirim notifikasi; saat dipublikasikan draf diterapkan lewat ExaminerAssignmentService
// lalu dihapus. Status halaman: Belum ditetapkan · Draf · Dipublikasikan.

const { runAll } = require('../lib/helpers');

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE examiner_drafts (
        id bigserial PRIMARY KEY,
        ta_group_id bigint NOT NULL REFERENCES ta_groups(id) ON DELETE CASCADE,
        examiner_1_id bigint NOT NULL REFERENCES users(id),
        examiner_2_id bigint NOT NULL REFERENCES users(id),
        saved_by bigint NOT NULL REFERENCES users(id),
        created_at timestamptz NOT NULL DEFAULT now(),
        updated_at timestamptz NOT NULL DEFAULT now(),
        CONSTRAINT examiner_drafts_group_unique UNIQUE (ta_group_id),
        CONSTRAINT examiner_drafts_distinct_check CHECK (examiner_1_id <> examiner_2_id)
      )`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [`DROP TABLE IF EXISTS examiner_drafts`]);
  },
};
