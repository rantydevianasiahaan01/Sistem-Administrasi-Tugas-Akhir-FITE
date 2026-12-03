'use strict';

// ERD v1.8.1 · M04 Supervision: guidance_schedules, minutes_of_meetings, mom_attendances,
// action_items, weekly_activity_reports, la_feedbacks, guidance_forms, google_calendar_tokens.

const { runAll, dropAll, ID, TS, inList } = require('../lib/helpers');

const TABLES = [
  'guidance_schedules', 'minutes_of_meetings', 'mom_attendances', 'action_items',
  'weekly_activity_reports', 'la_feedbacks', 'guidance_forms', 'google_calendar_tokens',
];

const APPROVAL = ['pending', 'approved', 'returned', 'cancelled'];

module.exports = {
  async up(queryInterface) {
    await runAll(queryInterface, [
      `CREATE TABLE guidance_schedules (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        requested_by bigint NOT NULL REFERENCES users (id),
        lecturer_id bigint NOT NULL REFERENCES users (id),
        scheduled_at timestamptz NOT NULL,
        mode varchar(30) NOT NULL CONSTRAINT guidance_schedules_mode_check ${inList('mode', ['online', 'offline'])},
        location_or_link varchar(255) NOT NULL,
        agenda text NOT NULL,
        status varchar(30) NOT NULL DEFAULT 'pending' CONSTRAINT guidance_schedules_status_check ${inList('status', ['pending', 'confirmed', 'rejected', 'rescheduled'])},
        proposed_at timestamptz NULL,
        reject_reason text NULL,
        confirmed_at timestamptz NULL,
        google_event_id varchar(255) NULL,
        ${TS}
      )`,
      `CREATE INDEX guidance_schedules_requested_by_index ON guidance_schedules (requested_by)`,
      `CREATE INDEX guidance_schedules_ta_group_id_status_index ON guidance_schedules (ta_group_id, status)`,
      `CREATE INDEX guidance_schedules_lecturer_id_scheduled_at_index ON guidance_schedules (lecturer_id, scheduled_at)`,

      `CREATE TABLE minutes_of_meetings (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        guidance_schedule_id bigint NOT NULL CONSTRAINT minutes_of_meetings_guidance_schedule_id_unique UNIQUE REFERENCES guidance_schedules (id),
        week_number int NOT NULL,
        sequence_number int NOT NULL,
        meeting_date date NOT NULL,
        start_time time NOT NULL,
        end_time time NOT NULL,
        place_mode varchar(150) NOT NULL,
        file_id bigint NOT NULL REFERENCES files (id),
        status varchar(30) NOT NULL DEFAULT 'pending' CONSTRAINT minutes_of_meetings_status_check ${inList('status', APPROVAL)},
        submitted_by bigint NOT NULL REFERENCES users (id),
        approved_by bigint NULL REFERENCES users (id),
        approved_at timestamptz NULL,
        return_note text NULL,
        cancelled_by bigint NULL REFERENCES users (id),
        cancel_reason text NULL,
        ${TS},
        CONSTRAINT minutes_of_meetings_time_check CHECK (end_time > start_time),
        CONSTRAINT minutes_of_meetings_group_week_sequence_unique UNIQUE (ta_group_id, week_number, sequence_number)
      )`,
      `CREATE INDEX minutes_of_meetings_cancelled_by_index ON minutes_of_meetings (cancelled_by)`,
      `CREATE INDEX minutes_of_meetings_approved_by_index ON minutes_of_meetings (approved_by)`,
      `CREATE INDEX minutes_of_meetings_submitted_by_index ON minutes_of_meetings (submitted_by)`,
      `CREATE INDEX minutes_of_meetings_file_id_index ON minutes_of_meetings (file_id)`,
      `CREATE INDEX minutes_of_meetings_ta_group_id_status_index ON minutes_of_meetings (ta_group_id, status)`,

      `CREATE TABLE mom_attendances (
        ${ID},
        mom_id bigint NOT NULL REFERENCES minutes_of_meetings (id) ON DELETE CASCADE,
        user_id bigint NOT NULL REFERENCES users (id),
        participant_type varchar(30) NOT NULL CONSTRAINT mom_attendances_participant_type_check ${inList('participant_type', ['member', 'lecturer'])},
        attendance_status varchar(30) NOT NULL CONSTRAINT mom_attendances_attendance_status_check ${inList('attendance_status', ['present', 'excused', 'absent'])},
        CONSTRAINT mom_attendances_mom_user_unique UNIQUE (mom_id, user_id)
      )`,
      `CREATE INDEX mom_attendances_user_id_index ON mom_attendances (user_id)`,

      `CREATE TABLE action_items (
        ${ID},
        mom_id bigint NOT NULL REFERENCES minutes_of_meetings (id) ON DELETE CASCADE,
        description varchar(255) NOT NULL,
        status varchar(30) NOT NULL DEFAULT 'open' CONSTRAINT action_items_status_check ${inList('status', ['open', 'done'])},
        completed_at timestamptz NULL,
        completed_in_mom_id bigint NULL REFERENCES minutes_of_meetings (id),
        ${TS}
      )`,
      `CREATE INDEX action_items_completed_in_mom_id_index ON action_items (completed_in_mom_id)`,
      `CREATE INDEX action_items_mom_id_index ON action_items (mom_id)`,

      `CREATE TABLE weekly_activity_reports (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        week_number int NOT NULL,
        period_start date NOT NULL,
        period_end date NOT NULL,
        file_id bigint NOT NULL REFERENCES files (id),
        status varchar(30) NOT NULL DEFAULT 'pending' CONSTRAINT weekly_activity_reports_status_check ${inList('status', APPROVAL)},
        is_late boolean NOT NULL DEFAULT false,
        submitted_by bigint NOT NULL REFERENCES users (id),
        submitted_at timestamptz NOT NULL,
        approved_by bigint NULL REFERENCES users (id),
        approved_at timestamptz NULL,
        return_note text NULL,
        cancelled_by bigint NULL REFERENCES users (id),
        cancel_reason text NULL,
        ${TS},
        CONSTRAINT weekly_activity_reports_period_check CHECK (period_end >= period_start),
        CONSTRAINT weekly_activity_reports_group_week_unique UNIQUE (ta_group_id, week_number)
      )`,
      `CREATE INDEX weekly_activity_reports_cancelled_by_index ON weekly_activity_reports (cancelled_by)`,
      `CREATE INDEX weekly_activity_reports_approved_by_index ON weekly_activity_reports (approved_by)`,
      `CREATE INDEX weekly_activity_reports_submitted_by_index ON weekly_activity_reports (submitted_by)`,
      `CREATE INDEX weekly_activity_reports_file_id_index ON weekly_activity_reports (file_id)`,

      `CREATE TABLE la_feedbacks (
        ${ID},
        weekly_activity_report_id bigint NOT NULL REFERENCES weekly_activity_reports (id) ON DELETE CASCADE,
        coordinator_id bigint NOT NULL REFERENCES users (id),
        type varchar(30) NOT NULL CONSTRAINT la_feedbacks_type_check ${inList('type', ['evaluation', 'direction', 'progress_note'])},
        content text NOT NULL,
        ${TS}
      )`,
      `CREATE INDEX la_feedbacks_coordinator_id_index ON la_feedbacks (coordinator_id)`,
      `CREATE INDEX la_feedbacks_weekly_activity_report_id_index ON la_feedbacks (weekly_activity_report_id)`,

      `CREATE TABLE guidance_forms (
        ${ID},
        ta_group_id bigint NOT NULL REFERENCES ta_groups (id),
        student_id bigint NULL REFERENCES users (id),
        phase varchar(30) NOT NULL CONSTRAINT guidance_forms_phase_check ${inList('phase', ['ta_1', 'ta_2'])},
        file_id bigint NOT NULL REFERENCES files (id),
        status varchar(30) NOT NULL DEFAULT 'pending' CONSTRAINT guidance_forms_status_check ${inList('status', ['pending', 'approved', 'revision_requested'])},
        validated_by bigint NULL REFERENCES users (id),
        validated_at timestamptz NULL,
        revision_note text NULL,
        ${TS},
        CONSTRAINT guidance_forms_unique UNIQUE NULLS NOT DISTINCT (ta_group_id, phase, student_id)
      )`,
      `CREATE INDEX guidance_forms_validated_by_index ON guidance_forms (validated_by)`,
      `CREATE INDEX guidance_forms_file_id_index ON guidance_forms (file_id)`,
      `CREATE INDEX guidance_forms_student_id_index ON guidance_forms (student_id)`,

      `CREATE TABLE google_calendar_tokens (
        ${ID},
        user_id bigint NOT NULL CONSTRAINT google_calendar_tokens_user_id_unique UNIQUE REFERENCES users (id) ON DELETE CASCADE,
        access_token text NOT NULL,
        refresh_token text NOT NULL,
        expires_at timestamptz NOT NULL,
        ${TS}
      )`,
    ]);
  },

  async down(queryInterface) {
    await dropAll(queryInterface, [...TABLES].reverse());
  },
};
