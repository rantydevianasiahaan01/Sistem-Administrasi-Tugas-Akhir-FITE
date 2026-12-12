'use strict';

// Validasi bimbingan berjenjang (review klien 2 Des 2026, prototipe HTML v6 langkah 9):
//  · MoM mingguan : mahasiswa unggah → Pembimbing 1 menyetujui → Koordinator TA memvalidasi (+ feedback opsional)
//  · LA mingguan  : mahasiswa unggah → Pembimbing 1 menyetujui → Koordinator TA memvalidasi
// Status baru `pending_coordinator` = sudah disetujui Pembimbing 1, menunggu Koordinator. `approved` tetap berarti
// final (tervalidasi), sehingga pembaca lain (mis. Modul 2) yang menghitung `approved` tidak berubah.
// Baris `approved` lama dianggap sudah tervalidasi.

const { runAll, ID, TS, inList } = require('../lib/helpers');

const OLD = ['pending', 'approved', 'returned', 'cancelled'];
const NEW = ['pending', 'pending_coordinator', 'approved', 'returned', 'cancelled'];
const TABLES = ['minutes_of_meetings', 'weekly_activity_reports'];

const statusCheck = (table, values) => [
  `ALTER TABLE ${table} DROP CONSTRAINT ${table}_status_check`,
  `ALTER TABLE ${table} ADD CONSTRAINT ${table}_status_check ${inList('status', values)}`,
];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      ...TABLES.flatMap((t) => [
        ...statusCheck(t, NEW),
        `ALTER TABLE ${t} ADD COLUMN validated_by bigint NULL REFERENCES users (id)`,
        `ALTER TABLE ${t} ADD COLUMN validated_at timestamptz NULL`,
        `ALTER TABLE ${t} ADD COLUMN returned_by_coordinator boolean NOT NULL DEFAULT false`,
        `CREATE INDEX ${t}_validated_by_index ON ${t} (validated_by)`,
      ]),

      `CREATE TABLE mom_feedbacks (
        ${ID},
        mom_id bigint NOT NULL REFERENCES minutes_of_meetings (id) ON DELETE CASCADE,
        coordinator_id bigint NOT NULL REFERENCES users (id),
        type varchar(30) NOT NULL CONSTRAINT mom_feedbacks_type_check ${inList('type', ['evaluation', 'direction', 'progress_note'])},
        content text NOT NULL,
        ${TS}
      )`,
      `CREATE INDEX mom_feedbacks_mom_id_index ON mom_feedbacks (mom_id)`,
      `CREATE INDEX mom_feedbacks_coordinator_id_index ON mom_feedbacks (coordinator_id)`,
    ]);
  },

  async down(queryInterface) {
    await runAll(queryInterface, [
      `DROP TABLE mom_feedbacks`,
      // Yang menunggu Koordinator dikembalikan ke status final lama (sudah disetujui pembimbing).
      ...TABLES.flatMap((t) => [
        `UPDATE ${t} SET status = 'approved' WHERE status = 'pending_coordinator'`,
        `DROP INDEX ${t}_validated_by_index`,
        `ALTER TABLE ${t} DROP COLUMN returned_by_coordinator`,
        `ALTER TABLE ${t} DROP COLUMN validated_at`,
        `ALTER TABLE ${t} DROP COLUMN validated_by`,
        ...statusCheck(t, OLD),
      ]),
    ]);
  },
};
