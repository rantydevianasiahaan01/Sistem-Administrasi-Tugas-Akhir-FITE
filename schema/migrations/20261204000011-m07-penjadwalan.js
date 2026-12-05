'use strict';

// ERD Modul 2 v2.0 · M07 Scheduling (Kelompok 5): assessment_schedules, schedule_changes.
// Koordinator TA menyusun tanggal dan jam; BAAF menetapkan ruangan atau tautan lalu mempublikasikan.
// Dewan penguji dibaca dari group_lecturers (Modul 1). Tidak ada constraint bentrok ruangan.

const { runAll, dropAll, ID, inList } = require('../lib/helpers');

const TS = 'created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()';

const TABLES = ['assessment_schedules', 'schedule_changes'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE assessment_schedules (
        ${ID},
        assessment_submission_id bigint NOT NULL CONSTRAINT assessment_schedules_submission_unique UNIQUE REFERENCES assessment_submissions (id),
        exam_date date NOT NULL,
        start_time time NOT NULL,
        end_time time NULL,
        time_set_by bigint NOT NULL REFERENCES users (id),
        time_set_at timestamptz NOT NULL,
        room_id bigint NULL REFERENCES rooms (id),
        meeting_url varchar(500) NULL,
        venue_set_by bigint NULL REFERENCES users (id),
        venue_set_at timestamptz NULL,
        status varchar(30) NOT NULL DEFAULT 'drafted' CONSTRAINT assessment_schedules_status_check ${inList('status', ['drafted', 'venue_set', 'published'])},
        published_by bigint NULL REFERENCES users (id),
        published_at timestamptz NULL,
        decision_history jsonb NOT NULL DEFAULT '[]',
        ${TS},
        CONSTRAINT assessment_schedules_time_check CHECK (end_time IS NULL OR end_time > start_time),
        -- BR-07: setelah tahap draf, ruangan atau tautan daring wajib ada.
        CONSTRAINT assessment_schedules_venue_check CHECK (status = 'drafted' OR (room_id IS NOT NULL OR meeting_url IS NOT NULL)),
        CONSTRAINT assessment_schedules_venue_setter_check CHECK (status = 'drafted' OR venue_set_by IS NOT NULL),
        CONSTRAINT assessment_schedules_published_check CHECK (status <> 'published' OR (published_by IS NOT NULL AND published_at IS NOT NULL))
      )`,
      `CREATE INDEX assessment_schedules_exam_date_index ON assessment_schedules (exam_date)`,
      `CREATE INDEX assessment_schedules_status_index ON assessment_schedules (status)`,
      `CREATE INDEX assessment_schedules_room_id_index ON assessment_schedules (room_id)`,
      `CREATE INDEX assessment_schedules_time_set_by_index ON assessment_schedules (time_set_by)`,
      `CREATE INDEX assessment_schedules_venue_set_by_index ON assessment_schedules (venue_set_by)`,
      `CREATE INDEX assessment_schedules_published_by_index ON assessment_schedules (published_by)`,

      `CREATE TABLE schedule_changes (
        ${ID},
        assessment_schedule_id bigint NOT NULL REFERENCES assessment_schedules (id) ON DELETE CASCADE,
        previous_value jsonb NOT NULL,
        new_value jsonb NOT NULL,
        reason text NOT NULL CONSTRAINT schedule_changes_reason_check CHECK (length(btrim(reason)) > 0),
        changed_by bigint NOT NULL REFERENCES users (id),
        changed_at timestamptz NOT NULL,
        ${TS}
      )`,
      `CREATE INDEX schedule_changes_assessment_schedule_id_index ON schedule_changes (assessment_schedule_id)`,
      `CREATE INDEX schedule_changes_changed_by_index ON schedule_changes (changed_by)`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
