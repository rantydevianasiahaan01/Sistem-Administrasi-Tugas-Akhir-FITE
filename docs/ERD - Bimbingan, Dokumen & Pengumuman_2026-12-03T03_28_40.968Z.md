# ERD - Bimbingan, Dokumen & Pengumuman documentation
## Summary

- [Introduction](#introduction)
- [Database Type](#database-type)
- [Table Structure](#table-structure)
	- [users](#users)
	- [ta_groups](#ta_groups)
	- [guidance_schedules](#guidance_schedules)
	- [stages](#stages)
	- [files](#files)
	- [minutes_of_meetings](#minutes_of_meetings)
	- [mom_attendances](#mom_attendances)
	- [action_items](#action_items)
	- [weekly_activity_reports](#weekly_activity_reports)
	- [la_feedbacks](#la_feedbacks)
	- [guidance_forms](#guidance_forms)
	- [google_calendar_tokens](#google_calendar_tokens)
	- [required_documents](#required_documents)
	- [document_submissions](#document_submissions)
	- [document_reviews](#document_reviews)
	- [similarity_checks](#similarity_checks)
	- [announcements](#announcements)
	- [announcement_attachments](#announcement_attachments)
	- [study_programs](#study_programs)
	- [announcement_study_program](#announcement_study_program)
	- [notifications](#notifications)
	- [user_imports](#user_imports)
- [Relationships](#relationships)
- [Database Diagram](#database-diagram)

## Introduction

## Database type

- **Database system:** PostgreSQL
## Table structure

### users

| Name                 | Type        | Settings    | References | Note |
| -------------------- | ----------- | ----------- | ---------- | ---- |
| **id**               | BIGINT      | 🔑 PK, null |            |      |
| **account_type**     | VARCHAR(30) | null        |            |      |
| **study_program_id** | BIGINT      | null        |            |      | 


#### Unique constraints
| Name           | Columns                            |
| -------------- | ---------------------------------- |
| users_unique_0 | id, account_type, study_program_id |
### ta_groups

| Name                 | Type   | Settings    | References | Note |
| -------------------- | ------ | ----------- | ---------- | ---- |
| **id**               | BIGINT | 🔑 PK, null |            |      |
| **study_program_id** | BIGINT | null        |            |      | 


#### Unique constraints
| Name               | Columns              |
| ------------------ | -------------------- |
| ta_groups_unique_0 | id, study_program_id |
### guidance_schedules

| Name                 | Type         | Settings    | References                                  | Note |
| -------------------- | ------------ | ----------- | ------------------------------------------- | ---- |
| **id**               | BIGSERIAL    | 🔑 PK, null |                                             |      |
| **ta_group_id**      | BIGINT       | not null    | fk_guidance_schedules_ta_group_id_ta_groups |      |
| **requested_by**     | BIGINT       | not null    | fk_guidance_schedules_requested_by_users    |      |
| **lecturer_id**      | BIGINT       | not null    | fk_guidance_schedules_lecturer_id_users     |      |
| **scheduled_at**     | TIMESTAMPTZ  | not null    |                                             |      |
| **mode**             | VARCHAR(30)  | not null    |                                             |      |
| **location_or_link** | VARCHAR(255) | not null    |                                             |      |
| **agenda**           | TEXT         | not null    |                                             |      |
| **status**           | VARCHAR(30)  | not null    |                                             |      |
| **proposed_at**      | TIMESTAMPTZ  | null        |                                             |      |
| **reject_reason**    | TEXT         | null        |                                             |      |
| **confirmed_at**     | TIMESTAMPTZ  | null        |                                             |      |
| **google_event_id**  | VARCHAR(255) | null        |                                             |      |
| **created_at**       | TIMESTAMPTZ  | null        |                                             |      |
| **updated_at**       | TIMESTAMPTZ  | null        |                                             |      | 


### stages

| Name   | Type   | Settings    | References | Note |
| ------ | ------ | ----------- | ---------- | ---- |
| **id** | BIGINT | 🔑 PK, null |            |      | 


### files

| Name                | Type         | Settings    | References                     | Note |
| ------------------- | ------------ | ----------- | ------------------------------ | ---- |
| **id**              | BIGSERIAL    | 🔑 PK, null |                                |      |
| **original_name**   | VARCHAR(255) | not null    |                                |      |
| **stored_name**     | VARCHAR(255) | not null    |                                |      |
| **path**            | VARCHAR(500) | not null    |                                |      |
| **mime_type**       | VARCHAR(100) | not null    |                                |      |
| **size**            | BIGINT       | not null    |                                |      |
| **checksum_sha256** | CHAR(64)     | not null    |                                |      |
| **version**         | INTEGER      | not null    |                                |      |
| **is_active**       | BOOLEAN      | not null    |                                |      |
| **uploaded_by**     | BIGINT       | not null    | fk_files_uploaded_by_users     |      |
| **ta_group_id**     | BIGINT       | null        | fk_files_ta_group_id_ta_groups |      |
| **stage_id**        | BIGINT       | null        | fk_files_stage_id_stages       |      |
| **uploaded_at**     | TIMESTAMPTZ  | not null    |                                |      |
| **created_at**      | TIMESTAMPTZ  | null        |                                |      |
| **updated_at**      | TIMESTAMPTZ  | null        |                                |      | 


### minutes_of_meetings

| Name                     | Type         | Settings         | References                                                     | Note |
| ------------------------ | ------------ | ---------------- | -------------------------------------------------------------- | ---- |
| **id**                   | BIGSERIAL    | 🔑 PK, null      |                                                                |      |
| **ta_group_id**          | BIGINT       | not null         | fk_minutes_of_meetings_ta_group_id_ta_groups                   |      |
| **guidance_schedule_id** | BIGINT       | not null, unique | fk_minutes_of_meetings_guidance_schedule_id_guidance_schedules |      |
| **week_number**          | INTEGER      | not null         |                                                                |      |
| **sequence_number**      | INTEGER      | not null         |                                                                |      |
| **meeting_date**         | DATE         | not null         |                                                                |      |
| **start_time**           | TIME         | not null         |                                                                |      |
| **end_time**             | TIME         | not null         |                                                                |      |
| **place_mode**           | VARCHAR(150) | not null         |                                                                |      |
| **file_id**              | BIGINT       | not null         | fk_minutes_of_meetings_file_id_files                           |      |
| **status**               | VARCHAR(30)  | not null         |                                                                |      |
| **submitted_by**         | BIGINT       | not null         | fk_minutes_of_meetings_submitted_by_users                      |      |
| **approved_by**          | BIGINT       | null             | fk_minutes_of_meetings_approved_by_users                       |      |
| **approved_at**          | TIMESTAMPTZ  | null             |                                                                |      |
| **return_note**          | TEXT         | null             |                                                                |      |
| **cancelled_by**         | BIGINT       | null             | fk_minutes_of_meetings_cancelled_by_users                      |      |
| **cancel_reason**        | TEXT         | null             |                                                                |      |
| **created_at**           | TIMESTAMPTZ  | null             |                                                                |      |
| **updated_at**           | TIMESTAMPTZ  | null             |                                                                |      | 


#### Unique constraints
| Name                         | Columns                                   |
| ---------------------------- | ----------------------------------------- |
| minutes_of_meetings_unique_0 | ta_group_id, week_number, sequence_number |
### mom_attendances

| Name                  | Type        | Settings    | References                                    | Note |
| --------------------- | ----------- | ----------- | --------------------------------------------- | ---- |
| **id**                | BIGSERIAL   | 🔑 PK, null |                                               |      |
| **mom_id**            | BIGINT      | not null    | fk_mom_attendances_mom_id_minutes_of_meetings |      |
| **user_id**           | BIGINT      | not null    | fk_mom_attendances_user_id_users              |      |
| **participant_type**  | VARCHAR(30) | not null    |                                               |      |
| **attendance_status** | VARCHAR(30) | not null    |                                               |      | 


#### Unique constraints
| Name                     | Columns         |
| ------------------------ | --------------- |
| mom_attendances_unique_0 | mom_id, user_id |
### action_items

| Name                    | Type         | Settings    | References                                              | Note |
| ----------------------- | ------------ | ----------- | ------------------------------------------------------- | ---- |
| **id**                  | BIGSERIAL    | 🔑 PK, null |                                                         |      |
| **mom_id**              | BIGINT       | not null    | fk_action_items_mom_id_minutes_of_meetings              |      |
| **description**         | VARCHAR(255) | not null    |                                                         |      |
| **status**              | VARCHAR(30)  | not null    |                                                         |      |
| **completed_at**        | TIMESTAMPTZ  | null        |                                                         |      |
| **completed_in_mom_id** | BIGINT       | null        | fk_action_items_completed_in_mom_id_minutes_of_meetings |      |
| **created_at**          | TIMESTAMPTZ  | null        |                                                         |      |
| **updated_at**          | TIMESTAMPTZ  | null        |                                                         |      | 


### weekly_activity_reports

| Name              | Type        | Settings    | References                                       | Note |
| ----------------- | ----------- | ----------- | ------------------------------------------------ | ---- |
| **id**            | BIGSERIAL   | 🔑 PK, null |                                                  |      |
| **ta_group_id**   | BIGINT      | not null    | fk_weekly_activity_reports_ta_group_id_ta_groups |      |
| **week_number**   | INTEGER     | not null    |                                                  |      |
| **period_start**  | DATE        | not null    |                                                  |      |
| **period_end**    | DATE        | not null    |                                                  |      |
| **file_id**       | BIGINT      | not null    | fk_weekly_activity_reports_file_id_files         |      |
| **status**        | VARCHAR(30) | not null    |                                                  |      |
| **is_late**       | BOOLEAN     | not null    |                                                  |      |
| **submitted_by**  | BIGINT      | not null    | fk_weekly_activity_reports_submitted_by_users    |      |
| **submitted_at**  | TIMESTAMPTZ | not null    |                                                  |      |
| **approved_by**   | BIGINT      | null        | fk_weekly_activity_reports_approved_by_users     |      |
| **approved_at**   | TIMESTAMPTZ | null        |                                                  |      |
| **return_note**   | TEXT        | null        |                                                  |      |
| **cancelled_by**  | BIGINT      | null        | fk_weekly_activity_reports_cancelled_by_users    |      |
| **cancel_reason** | TEXT        | null        |                                                  |      |
| **created_at**    | TIMESTAMPTZ | null        |                                                  |      |
| **updated_at**    | TIMESTAMPTZ | null        |                                                  |      | 


#### Unique constraints
| Name                             | Columns                  |
| -------------------------------- | ------------------------ |
| weekly_activity_reports_unique_0 | ta_group_id, week_number |
### la_feedbacks

| Name                          | Type        | Settings    | References                                                        | Note |
| ----------------------------- | ----------- | ----------- | ----------------------------------------------------------------- | ---- |
| **id**                        | BIGSERIAL   | 🔑 PK, null |                                                                   |      |
| **weekly_activity_report_id** | BIGINT      | not null    | fk_la_feedbacks_weekly_activity_report_id_weekly_activity_reports |      |
| **coordinator_id**            | BIGINT      | not null    | fk_la_feedbacks_coordinator_id_users                              |      |
| **type**                      | VARCHAR(30) | not null    |                                                                   |      |
| **content**                   | TEXT        | not null    |                                                                   |      |
| **created_at**                | TIMESTAMPTZ | null        |                                                                   |      |
| **updated_at**                | TIMESTAMPTZ | null        |                                                                   |      | 


### guidance_forms

| Name              | Type        | Settings    | References                              | Note |
| ----------------- | ----------- | ----------- | --------------------------------------- | ---- |
| **id**            | BIGSERIAL   | 🔑 PK, null |                                         |      |
| **ta_group_id**   | BIGINT      | not null    | fk_guidance_forms_ta_group_id_ta_groups |      |
| **student_id**    | BIGINT      | null        | fk_guidance_forms_student_id_users      |      |
| **phase**         | VARCHAR(30) | not null    |                                         |      |
| **file_id**       | BIGINT      | not null    | fk_guidance_forms_file_id_files         |      |
| **status**        | VARCHAR(30) | not null    |                                         |      |
| **validated_by**  | BIGINT      | null        | fk_guidance_forms_validated_by_users    |      |
| **validated_at**  | TIMESTAMPTZ | null        |                                         |      |
| **revision_note** | TEXT        | null        |                                         |      |
| **created_at**    | TIMESTAMPTZ | null        |                                         |      |
| **updated_at**    | TIMESTAMPTZ | null        |                                         |      | 


### google_calendar_tokens

| Name              | Type        | Settings         | References                              | Note |
| ----------------- | ----------- | ---------------- | --------------------------------------- | ---- |
| **id**            | BIGSERIAL   | 🔑 PK, null      |                                         |      |
| **user_id**       | BIGINT      | not null, unique | fk_google_calendar_tokens_user_id_users |      |
| **access_token**  | TEXT        | not null         |                                         |      |
| **refresh_token** | TEXT        | not null         |                                         |      |
| **expires_at**    | TIMESTAMPTZ | not null         |                                         |      |
| **created_at**    | TIMESTAMPTZ | null             |                                         |      |
| **updated_at**    | TIMESTAMPTZ | null             |                                         |      | 


### required_documents

| Name   | Type   | Settings    | References | Note |
| ------ | ------ | ----------- | ---------- | ---- |
| **id** | BIGINT | 🔑 PK, null |            |      | 


### document_submissions

| Name                     | Type        | Settings    | References                                                      | Note |
| ------------------------ | ----------- | ----------- | --------------------------------------------------------------- | ---- |
| **id**                   | BIGSERIAL   | 🔑 PK, null |                                                                 |      |
| **ta_group_id**          | BIGINT      | not null    | fk_document_submissions_ta_group_id_ta_groups                   |      |
| **required_document_id** | BIGINT      | not null    | fk_document_submissions_required_document_id_required_documents |      |
| **student_id**           | BIGINT      | null        | fk_document_submissions_student_id_users                        |      |
| **file_id**              | BIGINT      | null        | fk_document_submissions_file_id_files                           |      |
| **status**               | VARCHAR(30) | not null    |                                                                 |      |
| **created_at**           | TIMESTAMPTZ | null        |                                                                 |      |
| **updated_at**           | TIMESTAMPTZ | null        |                                                                 |      | 


### document_reviews

| Name                       | Type        | Settings    | References                                                      | Note |
| -------------------------- | ----------- | ----------- | --------------------------------------------------------------- | ---- |
| **id**                     | BIGSERIAL   | 🔑 PK, null |                                                                 |      |
| **document_submission_id** | BIGINT      | not null    | fk_document_reviews_document_submission_id_document_submissions |      |
| **reviewer_id**            | BIGINT      | not null    | fk_document_reviews_reviewer_id_users                           |      |
| **decision**               | VARCHAR(30) | not null    |                                                                 |      |
| **comment**                | TEXT        | null        |                                                                 |      |
| **reviewed_at**            | TIMESTAMPTZ | not null    |                                                                 |      | 


### similarity_checks

| Name                       | Type         | Settings         | References                                                                                   | Note |
| -------------------------- | ------------ | ---------------- | -------------------------------------------------------------------------------------------- | ---- |
| **id**                     | BIGSERIAL    | 🔑 PK, null      |                                                                                              |      |
| **ta_group_id**            | BIGINT       | not null         | fk_similarity_checks_ta_group_id_ta_groups                                                   |      |
| **study_program_id**       | BIGINT       | not null         | fk_similarity_checks_study_program_id_ta_groups, fk_similarity_checks_study_program_id_users |      |
| **stage_id**               | BIGINT       | not null         | fk_similarity_checks_stage_id_stages                                                         |      |
| **document_submission_id** | BIGINT       | not null, unique | fk_similarity_checks_document_submission_id_document_submissions                             |      |
| **turnitin_percent**       | DECIMAL(5,2) | not null         |                                                                                              |      |
| **turnitin_proof_file_id** | BIGINT       | not null         | fk_similarity_checks_turnitin_proof_file_id_files                                            |      |
| **genai_percent**          | DECIMAL(5,2) | not null         |                                                                                              |      |
| **genai_proof_file_id**    | BIGINT       | not null         | fk_similarity_checks_genai_proof_file_id_files                                               |      |
| **status**                 | VARCHAR(30)  | not null         |                                                                                              |      |
| **turnitin_passed**        | BOOLEAN      | null             |                                                                                              |      |
| **genai_passed**           | BOOLEAN      | null             |                                                                                              |      |
| **validated_by**           | BIGINT       | null             | fk_similarity_checks_validated_by_users                                                      |      |
| **validator_account_type** | VARCHAR(30)  | not null         | fk_similarity_checks_validator_account_type_users                                            |      |
| **validated_at**           | TIMESTAMPTZ  | null             |                                                                                              |      |
| **note**                   | TEXT         | null             |                                                                                              |      |
| **validation_history**     | JSONB        | null             |                                                                                              |      |
| **supervisor_notified_at** | TIMESTAMPTZ  | null             |                                                                                              |      |
| **created_at**             | TIMESTAMPTZ  | null             |                                                                                              |      |
| **updated_at**             | TIMESTAMPTZ  | null             |                                                                                              |      | 


### announcements

| Name                | Type         | Settings    | References                        | Note |
| ------------------- | ------------ | ----------- | --------------------------------- | ---- |
| **id**              | BIGSERIAL    | 🔑 PK, null |                                   |      |
| **category**        | VARCHAR(30)  | not null    |                                   |      |
| **title**           | VARCHAR(255) | not null    |                                   |      |
| **content**         | TEXT         | not null    |                                   |      |
| **target_type**     | VARCHAR(30)  | not null    |                                   |      |
| **is_pinned**       | BOOLEAN      | not null    |                                   |      |
| **expires_at**      | DATE         | not null    |                                   |      |
| **published_place** | VARCHAR(100) | not null    |                                   |      |
| **published_at**    | TIMESTAMPTZ  | not null    |                                   |      |
| **created_by**      | BIGINT       | not null    | fk_announcements_created_by_users |      |
| **created_at**      | TIMESTAMPTZ  | null        |                                   |      |
| **updated_at**      | TIMESTAMPTZ  | null        |                                   |      | 


### announcement_attachments

| Name                | Type        | Settings    | References                                                | Note |
| ------------------- | ----------- | ----------- | --------------------------------------------------------- | ---- |
| **id**              | BIGSERIAL   | 🔑 PK, null |                                                           |      |
| **announcement_id** | BIGINT      | not null    | fk_announcement_attachments_announcement_id_announcements |      |
| **file_id**         | BIGINT      | not null    | fk_announcement_attachments_file_id_files                 |      |
| **is_active**       | BOOLEAN     | not null    |                                                           |      |
| **uploaded_at**     | TIMESTAMPTZ | not null    |                                                           |      |
| **replaced_at**     | TIMESTAMPTZ | null        |                                                           |      | 


### study_programs

| Name   | Type   | Settings    | References | Note |
| ------ | ------ | ----------- | ---------- | ---- |
| **id** | BIGINT | 🔑 PK, null |            |      | 


### announcement_study_program

| Name                 | Type   | Settings    | References                                                    | Note |
| -------------------- | ------ | ----------- | ------------------------------------------------------------- | ---- |
| **announcement_id**  | BIGINT | 🔑 PK, null | fk_announcement_study_program_announcement_id_announcements   |      |
| **study_program_id** | BIGINT | 🔑 PK, null | fk_announcement_study_program_study_program_id_study_programs |      | 


### notifications

| Name                | Type         | Settings    | References                           | Note |
| ------------------- | ------------ | ----------- | ------------------------------------ | ---- |
| **id**              | UUID         | 🔑 PK, null |                                      |      |
| **type**            | VARCHAR(255) | not null    |                                      |      |
| **notifiable_type** | VARCHAR(255) | not null    |                                      |      |
| **notifiable_id**   | BIGINT       | not null    | fk_notifications_notifiable_id_users |      |
| **data**            | JSONB        | not null    |                                      |      |
| **read_at**         | TIMESTAMPTZ  | null        |                                      |      |
| **created_at**      | TIMESTAMPTZ  | null        |                                      |      |
| **updated_at**      | TIMESTAMPTZ  | null        |                                      |      | 


### user_imports

| Name                          | Type         | Settings    | References                                | Note |
| ----------------------------- | ------------ | ----------- | ----------------------------------------- | ---- |
| **id**                        | BIGSERIAL    | 🔑 PK, null |                                           |      |
| **imported_by**               | BIGINT       | not null    | fk_user_imports_imported_by_users         |      |
| **file_name**                 | VARCHAR(255) | not null    |                                           |      |
| **total_rows**                | INTEGER      | not null    |                                           |      |
| **success_count**             | INTEGER      | not null    |                                           |      |
| **failed_count**              | INTEGER      | not null    |                                           |      |
| **failed_rows**               | JSONB        | null        |                                           |      |
| **status**                    | VARCHAR(30)  | not null    |                                           |      |
| **credentials_file_id**       | BIGINT       | null        | fk_user_imports_credentials_file_id_files |      |
| **credentials_downloaded_at** | TIMESTAMPTZ  | null        |                                           |      |
| **credentials_purged_at**     | TIMESTAMPTZ  | null        |                                           |      |
| **created_at**                | TIMESTAMPTZ  | null        |                                           |      |
| **updated_at**                | TIMESTAMPTZ  | null        |                                           |      | 


## Relationships

- **guidance_schedules to ta_groups**: many_to_one
- **guidance_schedules to users**: many_to_one
- **guidance_schedules to users**: many_to_one
- **files to ta_groups**: many_to_one
- **files to stages**: many_to_one
- **files to users**: many_to_one
- **minutes_of_meetings to ta_groups**: many_to_one
- **minutes_of_meetings to guidance_schedules**: one_to_one
- **minutes_of_meetings to files**: many_to_one
- **minutes_of_meetings to users**: many_to_one
- **minutes_of_meetings to users**: many_to_one
- **minutes_of_meetings to users**: many_to_one
- **mom_attendances to minutes_of_meetings**: many_to_one
- **mom_attendances to users**: many_to_one
- **action_items to minutes_of_meetings**: many_to_one
- **action_items to minutes_of_meetings**: many_to_one
- **weekly_activity_reports to ta_groups**: many_to_one
- **weekly_activity_reports to files**: many_to_one
- **weekly_activity_reports to users**: many_to_one
- **weekly_activity_reports to users**: many_to_one
- **weekly_activity_reports to users**: many_to_one
- **la_feedbacks to weekly_activity_reports**: many_to_one
- **la_feedbacks to users**: many_to_one
- **guidance_forms to ta_groups**: many_to_one
- **guidance_forms to users**: many_to_one
- **guidance_forms to files**: many_to_one
- **guidance_forms to users**: many_to_one
- **google_calendar_tokens to users**: one_to_one
- **document_submissions to ta_groups**: many_to_one
- **document_submissions to required_documents**: many_to_one
- **document_submissions to users**: many_to_one
- **document_submissions to files**: many_to_one
- **document_reviews to document_submissions**: many_to_one
- **document_reviews to users**: many_to_one
- **similarity_checks to ta_groups**: many_to_one
- **similarity_checks to ta_groups**: many_to_one
- **similarity_checks to stages**: many_to_one
- **similarity_checks to document_submissions**: one_to_one
- **similarity_checks to files**: many_to_one
- **similarity_checks to files**: many_to_one
- **similarity_checks to users**: many_to_one
- **similarity_checks to users**: many_to_one
- **similarity_checks to users**: many_to_one
- **announcements to users**: many_to_one
- **announcement_attachments to announcements**: many_to_one
- **announcement_attachments to files**: many_to_one
- **announcement_study_program to announcements**: many_to_one
- **announcement_study_program to study_programs**: many_to_one
- **notifications to users**: many_to_one
- **user_imports to files**: many_to_one
- **user_imports to users**: many_to_one

## Database Diagram

```mermaid
erDiagram
	guidance_schedules }o--|| ta_groups : references
	guidance_schedules }o--|| users : references
	guidance_schedules }o--|| users : references
	files }o--|| ta_groups : references
	files }o--|| stages : references
	files }o--|| users : references
	minutes_of_meetings }o--|| ta_groups : references
	minutes_of_meetings ||--|| guidance_schedules : references
	minutes_of_meetings }o--|| files : references
	minutes_of_meetings }o--|| users : references
	minutes_of_meetings }o--|| users : references
	minutes_of_meetings }o--|| users : references
	mom_attendances }o--|| minutes_of_meetings : references
	mom_attendances }o--|| users : references
	action_items }o--|| minutes_of_meetings : references
	action_items }o--|| minutes_of_meetings : references
	weekly_activity_reports }o--|| ta_groups : references
	weekly_activity_reports }o--|| files : references
	weekly_activity_reports }o--|| users : references
	weekly_activity_reports }o--|| users : references
	weekly_activity_reports }o--|| users : references
	la_feedbacks }o--|| weekly_activity_reports : references
	la_feedbacks }o--|| users : references
	guidance_forms }o--|| ta_groups : references
	guidance_forms }o--|| users : references
	guidance_forms }o--|| files : references
	guidance_forms }o--|| users : references
	google_calendar_tokens ||--|| users : references
	document_submissions }o--|| ta_groups : references
	document_submissions }o--|| required_documents : references
	document_submissions }o--|| users : references
	document_submissions }o--|| files : references
	document_reviews }o--|| document_submissions : references
	document_reviews }o--|| users : references
	similarity_checks }o--|| ta_groups : references
	similarity_checks }o--|| ta_groups : references
	similarity_checks }o--|| stages : references
	similarity_checks ||--|| document_submissions : references
	similarity_checks }o--|| files : references
	similarity_checks }o--|| files : references
	similarity_checks }o--|| users : references
	similarity_checks }o--|| users : references
	similarity_checks }o--|| users : references
	announcements }o--|| users : references
	announcement_attachments }o--|| announcements : references
	announcement_attachments }o--|| files : references
	announcement_study_program }o--|| announcements : references
	announcement_study_program }o--|| study_programs : references
	notifications }o--|| users : references
	user_imports }o--|| files : references
	user_imports }o--|| users : references

	users {
		BIGINT id
		VARCHAR(30) account_type
		BIGINT study_program_id
	}

	ta_groups {
		BIGINT id
		BIGINT study_program_id
	}

	guidance_schedules {
		BIGSERIAL id
		BIGINT ta_group_id
		BIGINT requested_by
		BIGINT lecturer_id
		TIMESTAMPTZ scheduled_at
		VARCHAR(30) mode
		VARCHAR(255) location_or_link
		TEXT agenda
		VARCHAR(30) status
		TIMESTAMPTZ proposed_at
		TEXT reject_reason
		TIMESTAMPTZ confirmed_at
		VARCHAR(255) google_event_id
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	stages {
		BIGINT id
	}

	files {
		BIGSERIAL id
		VARCHAR(255) original_name
		VARCHAR(255) stored_name
		VARCHAR(500) path
		VARCHAR(100) mime_type
		BIGINT size
		CHAR(64) checksum_sha256
		INTEGER version
		BOOLEAN is_active
		BIGINT uploaded_by
		BIGINT ta_group_id
		BIGINT stage_id
		TIMESTAMPTZ uploaded_at
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	minutes_of_meetings {
		BIGSERIAL id
		BIGINT ta_group_id
		BIGINT guidance_schedule_id
		INTEGER week_number
		INTEGER sequence_number
		DATE meeting_date
		TIME start_time
		TIME end_time
		VARCHAR(150) place_mode
		BIGINT file_id
		VARCHAR(30) status
		BIGINT submitted_by
		BIGINT approved_by
		TIMESTAMPTZ approved_at
		TEXT return_note
		BIGINT cancelled_by
		TEXT cancel_reason
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	mom_attendances {
		BIGSERIAL id
		BIGINT mom_id
		BIGINT user_id
		VARCHAR(30) participant_type
		VARCHAR(30) attendance_status
	}

	action_items {
		BIGSERIAL id
		BIGINT mom_id
		VARCHAR(255) description
		VARCHAR(30) status
		TIMESTAMPTZ completed_at
		BIGINT completed_in_mom_id
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	weekly_activity_reports {
		BIGSERIAL id
		BIGINT ta_group_id
		INTEGER week_number
		DATE period_start
		DATE period_end
		BIGINT file_id
		VARCHAR(30) status
		BOOLEAN is_late
		BIGINT submitted_by
		TIMESTAMPTZ submitted_at
		BIGINT approved_by
		TIMESTAMPTZ approved_at
		TEXT return_note
		BIGINT cancelled_by
		TEXT cancel_reason
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	la_feedbacks {
		BIGSERIAL id
		BIGINT weekly_activity_report_id
		BIGINT coordinator_id
		VARCHAR(30) type
		TEXT content
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	guidance_forms {
		BIGSERIAL id
		BIGINT ta_group_id
		BIGINT student_id
		VARCHAR(30) phase
		BIGINT file_id
		VARCHAR(30) status
		BIGINT validated_by
		TIMESTAMPTZ validated_at
		TEXT revision_note
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	google_calendar_tokens {
		BIGSERIAL id
		BIGINT user_id
		TEXT access_token
		TEXT refresh_token
		TIMESTAMPTZ expires_at
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	required_documents {
		BIGINT id
	}

	document_submissions {
		BIGSERIAL id
		BIGINT ta_group_id
		BIGINT required_document_id
		BIGINT student_id
		BIGINT file_id
		VARCHAR(30) status
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	document_reviews {
		BIGSERIAL id
		BIGINT document_submission_id
		BIGINT reviewer_id
		VARCHAR(30) decision
		TEXT comment
		TIMESTAMPTZ reviewed_at
	}

	similarity_checks {
		BIGSERIAL id
		BIGINT ta_group_id
		BIGINT study_program_id
		BIGINT stage_id
		BIGINT document_submission_id
		DECIMAL(5,2) turnitin_percent
		BIGINT turnitin_proof_file_id
		DECIMAL(5,2) genai_percent
		BIGINT genai_proof_file_id
		VARCHAR(30) status
		BOOLEAN turnitin_passed
		BOOLEAN genai_passed
		BIGINT validated_by
		VARCHAR(30) validator_account_type
		TIMESTAMPTZ validated_at
		TEXT note
		JSONB validation_history
		TIMESTAMPTZ supervisor_notified_at
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	announcements {
		BIGSERIAL id
		VARCHAR(30) category
		VARCHAR(255) title
		TEXT content
		VARCHAR(30) target_type
		BOOLEAN is_pinned
		DATE expires_at
		VARCHAR(100) published_place
		TIMESTAMPTZ published_at
		BIGINT created_by
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	announcement_attachments {
		BIGSERIAL id
		BIGINT announcement_id
		BIGINT file_id
		BOOLEAN is_active
		TIMESTAMPTZ uploaded_at
		TIMESTAMPTZ replaced_at
	}

	study_programs {
		BIGINT id
	}

	announcement_study_program {
		BIGINT announcement_id
		BIGINT study_program_id
	}

	notifications {
		UUID id
		VARCHAR(255) type
		VARCHAR(255) notifiable_type
		BIGINT notifiable_id
		JSONB data
		TIMESTAMPTZ read_at
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	user_imports {
		BIGSERIAL id
		BIGINT imported_by
		VARCHAR(255) file_name
		INTEGER total_rows
		INTEGER success_count
		INTEGER failed_count
		JSONB failed_rows
		VARCHAR(30) status
		BIGINT credentials_file_id
		TIMESTAMPTZ credentials_downloaded_at
		TIMESTAMPTZ credentials_purged_at
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}
```