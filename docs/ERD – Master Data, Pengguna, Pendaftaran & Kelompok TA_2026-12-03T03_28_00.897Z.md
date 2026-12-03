# ERD – Master Data, Pengguna, Pendaftaran & Kelompok TA documentation
## Summary

- [Introduction](#introduction)
- [Database Type](#database-type)
- [Table Structure](#table-structure)
	- [study_programs](#study_programs)
	- [academic_periods](#academic_periods)
	- [rooms](#rooms)
	- [roles](#roles)
	- [users](#users)
	- [model_has_roles](#model_has_roles)
	- [coordinator_account_holders](#coordinator_account_holders)
	- [ta_registrations](#ta_registrations)
	- [files](#files)
	- [eligibility_requirements](#eligibility_requirements)
	- [registration_requirement_items](#registration_requirement_items)
	- [ta_groups](#ta_groups)
	- [group_members](#group_members)
	- [title_proposals](#title_proposals)
	- [group_lecturers](#group_lecturers)
	- [topics](#topics)
	- [title_change_requests](#title_change_requests)
	- [group_change_requests](#group_change_requests)
- [Relationships](#relationships)
- [Database Diagram](#database-diagram)

## Introduction

## Database type

- **Database system:** PostgreSQL
## Table structure

### study_programs

| Name           | Type         | Settings         | References | Note |
| -------------- | ------------ | ---------------- | ---------- | ---- |
| **id**         | BIGSERIAL    | 🔑 PK, null      |            |      |
| **code**       | VARCHAR(10)  | not null, unique |            |      |
| **name**       | VARCHAR(100) | not null         |            |      |
| **is_active**  | BOOLEAN      | not null         |            |      |
| **created_at** | TIMESTAMPTZ  | null             |            |      |
| **updated_at** | TIMESTAMPTZ  | null             |            |      | 


### academic_periods

| Name                 | Type        | Settings    | References                                          | Note |
| -------------------- | ----------- | ----------- | --------------------------------------------------- | ---- |
| **id**               | BIGSERIAL   | 🔑 PK, null |                                                     |      |
| **study_program_id** | BIGINT      | not null    | fk_academic_periods_study_program_id_study_programs |      |
| **name**             | VARCHAR(20) | not null    |                                                     |      |
| **semester**         | VARCHAR(30) | not null    |                                                     |      |
| **start_date**       | DATE        | not null    |                                                     |      |
| **end_date**         | DATE        | not null    |                                                     |      |
| **status**           | VARCHAR(30) | not null    |                                                     |      |
| **created_at**       | TIMESTAMPTZ | null        |                                                     |      |
| **updated_at**       | TIMESTAMPTZ | null        |                                                     |      | 


#### Unique constraints
| Name                               | Columns                          |
| ---------------------------------- | -------------------------------- |
| academic_periods_unique_0          | study_program_id, name, semester |
| academic_periods_id_program_unique | id, study_program_id             |
### rooms

| Name           | Type         | Settings         | References | Note |
| -------------- | ------------ | ---------------- | ---------- | ---- |
| **id**         | BIGSERIAL    | 🔑 PK, null      |            |      |
| **name**       | VARCHAR(100) | not null, unique |            |      |
| **location**   | VARCHAR(150) | not null         |            |      |
| **capacity**   | INTEGER      | not null         |            |      |
| **is_active**  | BOOLEAN      | not null         |            |      |
| **created_at** | TIMESTAMPTZ  | null             |            |      |
| **updated_at** | TIMESTAMPTZ  | null             |            |      | 


### roles

| Name           | Type         | Settings    | References | Note |
| -------------- | ------------ | ----------- | ---------- | ---- |
| **id**         | BIGSERIAL    | 🔑 PK, null |            |      |
| **name**       | VARCHAR(125) | not null    |            |      |
| **guard_name** | VARCHAR(125) | not null    |            |      |
| **created_at** | TIMESTAMPTZ  | null        |            |      |
| **updated_at** | TIMESTAMPTZ  | null        |            |      | 


#### Unique constraints
| Name                         | Columns          |
| ---------------------------- | ---------------- |
| roles_name_guard_name_unique | name, guard_name |
### users

| Name                        | Type         | Settings    | References                               | Note |
| --------------------------- | ------------ | ----------- | ---------------------------------------- | ---- |
| **id**                      | BIGSERIAL    | 🔑 PK, null |                                          |      |
| **username**                | VARCHAR(30)  | not null    |                                          |      |
| **name**                    | VARCHAR(150) | not null    |                                          |      |
| **account_type**            | VARCHAR(30)  | not null    |                                          |      |
| **password**                | VARCHAR(255) | not null    |                                          |      |
| **study_program_id**        | BIGINT       | null        | fk_users_study_program_id_study_programs |      |
| **class**                   | VARCHAR(20)  | null        |                                          |      |
| **is_active**               | BOOLEAN      | not null    |                                          |      |
| **must_change_password**    | BOOLEAN      | not null    |                                          |      |
| **password_reset_by**       | BIGINT       | null        | fk_users_password_reset_by_users         |      |
| **password_reset_at**       | TIMESTAMPTZ  | null        |                                          |      |
| **password_reset_identity** | VARCHAR(30)  | null        |                                          |      |
| **remember_token**          | VARCHAR(100) | null        |                                          |      |
| **created_at**              | TIMESTAMPTZ  | null        |                                          |      |
| **updated_at**              | TIMESTAMPTZ  | null        |                                          |      | 


#### Unique constraints
| Name                                       | Columns                            |
| ------------------------------------------ | ---------------------------------- |
| users_id_account_type_study_program_unique | id, account_type, study_program_id |
### model_has_roles

| Name           | Type         | Settings    | References                        | Note |
| -------------- | ------------ | ----------- | --------------------------------- | ---- |
| **role_id**    | BIGINT       | 🔑 PK, null | fk_model_has_roles_role_id_roles  |      |
| **model_type** | VARCHAR(255) | 🔑 PK, null |                                   |      |
| **model_id**   | BIGINT       | 🔑 PK, null | fk_model_has_roles_model_id_users |      | 


### coordinator_account_holders

| Name                    | Type        | Settings    | References                                               | Note |
| ----------------------- | ----------- | ----------- | -------------------------------------------------------- | ---- |
| **id**                  | BIGSERIAL   | 🔑 PK, null |                                                          |      |
| **coordinator_user_id** | BIGINT      | not null    | fk_coordinator_account_holders_coordinator_user_id_users |      |
| **lecturer_id**         | BIGINT      | not null    | fk_coordinator_account_holders_lecturer_id_users         |      |
| **started_at**          | DATE        | not null    |                                                          |      |
| **ended_at**            | DATE        | null        |                                                          |      |
| **assigned_by**         | BIGINT      | not null    | fk_coordinator_account_holders_assigned_by_users         |      |
| **created_at**          | TIMESTAMPTZ | null        |                                                          |      |
| **updated_at**          | TIMESTAMPTZ | null        |                                                          |      | 


### ta_registrations

| Name                   | Type        | Settings    | References                                              | Note |
| ---------------------- | ----------- | ----------- | ------------------------------------------------------- | ---- |
| **id**                 | BIGSERIAL   | 🔑 PK, null |                                                         |      |
| **student_id**         | BIGINT      | not null    | fk_ta_registrations_student_id_users                    |      |
| **academic_period_id** | BIGINT      | not null    | fk_ta_registrations_academic_period_id_academic_periods |      |
| **status**             | VARCHAR(30) | not null    |                                                         |      |
| **submitted_at**       | TIMESTAMPTZ | null        |                                                         |      |
| **decided_by**         | BIGINT      | null        | fk_ta_registrations_decided_by_users                    |      |
| **decided_at**         | TIMESTAMPTZ | null        |                                                         |      |
| **decision_reason**    | TEXT        | null        |                                                         |      |
| **decision_history**   | JSONB       | null        |                                                         |      |
| **created_at**         | TIMESTAMPTZ | null        |                                                         |      |
| **updated_at**         | TIMESTAMPTZ | null        |                                                         |      | 


#### Unique constraints
| Name                      | Columns                        |
| ------------------------- | ------------------------------ |
| ta_registrations_unique_0 | student_id, academic_period_id |
### files

| Name   | Type   | Settings    | References | Note |
| ------ | ------ | ----------- | ---------- | ---- |
| **id** | BIGINT | 🔑 PK, null |            |      | 


### eligibility_requirements

| Name   | Type   | Settings    | References | Note |
| ------ | ------ | ----------- | ---------- | ---- |
| **id** | BIGINT | 🔑 PK, null |            |      | 


### registration_requirement_items

| Name                           | Type        | Settings    | References                                                                            | Note |
| ------------------------------ | ----------- | ----------- | ------------------------------------------------------------------------------------- | ---- |
| **id**                         | BIGSERIAL   | 🔑 PK, null |                                                                                       |      |
| **ta_registration_id**         | BIGINT      | not null    | fk_registration_requirement_items_ta_registration_id_ta_registrations                 |      |
| **eligibility_requirement_id** | BIGINT      | not null    | fk_registration_requirement_items_eligibility_requirement_id_eligibility_requirements |      |
| **selected_alternative**       | VARCHAR(50) | null        |                                                                                       |      |
| **value**                      | VARCHAR(50) | null        |                                                                                       |      |
| **proof_file_id**              | BIGINT      | null        | fk_registration_requirement_items_proof_file_id_files                                 |      |
| **check_result**               | VARCHAR(30) | null        |                                                                                       |      |
| **needs_fix**                  | BOOLEAN     | not null    |                                                                                       |      |
| **created_at**                 | TIMESTAMPTZ | null        |                                                                                       |      |
| **updated_at**                 | TIMESTAMPTZ | null        |                                                                                       |      | 


#### Unique constraints
| Name                                    | Columns                                        |
| --------------------------------------- | ---------------------------------------------- |
| registration_requirement_items_unique_0 | ta_registration_id, eligibility_requirement_id |
### ta_groups

| Name                   | Type         | Settings    | References                                                                                   | Note |
| ---------------------- | ------------ | ----------- | -------------------------------------------------------------------------------------------- | ---- |
| **id**                 | BIGSERIAL    | 🔑 PK, null |                                                                                              |      |
| **study_program_id**   | BIGINT       | not null    | fk_ta_groups_study_program_id_study_programs, fk_ta_groups_study_program_id_academic_periods |      |
| **academic_period_id** | BIGINT       | not null    | fk_ta_groups_academic_period_id_academic_periods                                             |      |
| **name**               | VARCHAR(20)  | not null    |                                                                                              |      |
| **sequence_number**    | INTEGER      | not null    |                                                                                              |      |
| **official_code**      | VARCHAR(40)  | not null    |                                                                                              |      |
| **current_title**      | VARCHAR(255) | null        |                                                                                              |      |
| **room_stage**         | VARCHAR(30)  | not null    |                                                                                              |      |
| **config_version**     | INTEGER      | not null    |                                                                                              |      |
| **config_snapshot**    | JSONB        | not null    |                                                                                              |      |
| **is_published**       | BOOLEAN      | not null    |                                                                                              |      |
| **published_at**       | TIMESTAMPTZ  | null        |                                                                                              |      |
| **created_by**         | BIGINT       | not null    | fk_ta_groups_created_by_users                                                                |      |
| **created_at**         | TIMESTAMPTZ  | null        |                                                                                              |      |
| **updated_at**         | TIMESTAMPTZ  | null        |                                                                                              |      | 


#### Unique constraints
| Name                        | Columns                                               |
| --------------------------- | ----------------------------------------------------- |
| ta_groups_unique_0          | study_program_id, academic_period_id, name            |
| ta_groups_unique_1          | study_program_id, academic_period_id, sequence_number |
| ta_groups_id_program_unique | id, study_program_id                                  |
### group_members

| Name                   | Type        | Settings    | References                                           | Note |
| ---------------------- | ----------- | ----------- | ---------------------------------------------------- | ---- |
| **id**                 | BIGSERIAL   | 🔑 PK, null |                                                      |      |
| **ta_group_id**        | BIGINT      | not null    | fk_group_members_ta_group_id_ta_groups               |      |
| **student_id**         | BIGINT      | not null    | fk_group_members_student_id_users                    |      |
| **ta_registration_id** | BIGINT      | not null    | fk_group_members_ta_registration_id_ta_registrations |      |
| **is_active**          | BOOLEAN     | not null    |                                                      |      |
| **joined_at**          | TIMESTAMPTZ | not null    |                                                      |      |
| **left_at**            | TIMESTAMPTZ | null        |                                                      |      | 


#### Unique constraints
| Name                   | Columns                 |
| ---------------------- | ----------------------- |
| group_members_unique_0 | ta_group_id, student_id |
### title_proposals

| Name                       | Type         | Settings    | References                                      | Note |
| -------------------------- | ------------ | ----------- | ----------------------------------------------- | ---- |
| **id**                     | BIGSERIAL    | 🔑 PK, null |                                                 |      |
| **ta_group_id**            | BIGINT       | not null    | fk_title_proposals_ta_group_id_ta_groups        |      |
| **title**                  | VARCHAR(255) | not null    |                                                 |      |
| **description**            | TEXT         | not null    |                                                 |      |
| **field**                  | VARCHAR(150) | not null    |                                                 |      |
| **short_proposal_file_id** | BIGINT       | null        | fk_title_proposals_short_proposal_file_id_files |      |
| **status**                 | VARCHAR(30)  | not null    |                                                 |      |
| **submitted_by**           | BIGINT       | not null    | fk_title_proposals_submitted_by_users           |      |
| **submitted_at**           | TIMESTAMPTZ  | not null    |                                                 |      |
| **selected_by**            | BIGINT       | null        | fk_title_proposals_selected_by_users            |      |
| **selected_at**            | TIMESTAMPTZ  | null        |                                                 |      |
| **rejection_reason**       | TEXT         | null        |                                                 |      |
| **validated_by**           | BIGINT       | null        | fk_title_proposals_validated_by_users           |      |
| **validated_at**           | TIMESTAMPTZ  | null        |                                                 |      |
| **validation_note**        | TEXT         | null        |                                                 |      |
| **created_at**             | TIMESTAMPTZ  | null        |                                                 |      |
| **updated_at**             | TIMESTAMPTZ  | null        |                                                 |      | 


### group_lecturers

| Name                      | Type        | Settings    | References                                            | Note |
| ------------------------- | ----------- | ----------- | ----------------------------------------------------- | ---- |
| **id**                    | BIGSERIAL   | 🔑 PK, null |                                                       |      |
| **ta_group_id**           | BIGINT      | not null    | fk_group_lecturers_ta_group_id_ta_groups              |      |
| **lecturer_id**           | BIGINT      | not null    | fk_group_lecturers_lecturer_id_users                  |      |
| **role**                  | VARCHAR(30) | not null    |                                                       |      |
| **source_proposal_id**    | BIGINT      | null        | fk_group_lecturers_source_proposal_id_title_proposals |      |
| **assigned_by**           | BIGINT      | not null    | fk_group_lecturers_assigned_by_users                  |      |
| **assigned_at**           | TIMESTAMPTZ | not null    |                                                       |      |
| **is_active**             | BOOLEAN     | not null    |                                                       |      |
| **revoked_at**            | TIMESTAMPTZ | null        |                                                       |      |
| **quota_override_reason** | TEXT        | null        |                                                       |      |
| **created_at**            | TIMESTAMPTZ | null        |                                                       |      |
| **updated_at**            | TIMESTAMPTZ | null        |                                                       |      | 


### topics

| Name                 | Type         | Settings    | References                                | Note |
| -------------------- | ------------ | ----------- | ----------------------------------------- | ---- |
| **id**               | BIGSERIAL    | 🔑 PK, null |                                           |      |
| **lecturer_id**      | BIGINT       | not null    | fk_topics_lecturer_id_users               |      |
| **study_program_id** | BIGINT       | not null    | fk_topics_study_program_id_study_programs |      |
| **title**            | VARCHAR(255) | not null    |                                           |      |
| **description**      | TEXT         | not null    |                                           |      |
| **field**            | VARCHAR(150) | not null    |                                           |      |
| **status**           | VARCHAR(30)  | not null    |                                           |      |
| **verified_by**      | BIGINT       | null        | fk_topics_verified_by_users               |      |
| **verified_at**      | TIMESTAMPTZ  | null        |                                           |      |
| **note**             | TEXT         | null        |                                           |      |
| **created_at**       | TIMESTAMPTZ  | null        |                                           |      |
| **updated_at**       | TIMESTAMPTZ  | null        |                                           |      | 


### title_change_requests

| Name             | Type         | Settings    | References                                     | Note |
| ---------------- | ------------ | ----------- | ---------------------------------------------- | ---- |
| **id**           | BIGSERIAL    | 🔑 PK, null |                                                |      |
| **ta_group_id**  | BIGINT       | not null    | fk_title_change_requests_ta_group_id_ta_groups |      |
| **requested_by** | BIGINT       | not null    | fk_title_change_requests_requested_by_users    |      |
| **old_title**    | VARCHAR(255) | not null    |                                                |      |
| **new_title**    | VARCHAR(255) | not null    |                                                |      |
| **new_scope**    | TEXT         | null        |                                                |      |
| **reason**       | TEXT         | not null    |                                                |      |
| **status**       | VARCHAR(30)  | not null    |                                                |      |
| **decided_by**   | BIGINT       | null        | fk_title_change_requests_decided_by_users      |      |
| **decided_at**   | TIMESTAMPTZ  | null        |                                                |      |
| **note**         | TEXT         | null        |                                                |      |
| **created_at**   | TIMESTAMPTZ  | null        |                                                |      |
| **updated_at**   | TIMESTAMPTZ  | null        |                                                |      | 


### group_change_requests

| Name             | Type        | Settings    | References                                     | Note |
| ---------------- | ----------- | ----------- | ---------------------------------------------- | ---- |
| **id**           | BIGSERIAL   | 🔑 PK, null |                                                |      |
| **ta_group_id**  | BIGINT      | not null    | fk_group_change_requests_ta_group_id_ta_groups |      |
| **requester_id** | BIGINT      | not null    | fk_group_change_requests_requester_id_users    |      |
| **type**         | VARCHAR(30) | not null    |                                                |      |
| **proposal**     | JSONB       | not null    |                                                |      |
| **reason**       | TEXT        | not null    |                                                |      |
| **status**       | VARCHAR(30) | not null    |                                                |      |
| **decided_by**   | BIGINT      | null        | fk_group_change_requests_decided_by_users      |      |
| **decided_at**   | TIMESTAMPTZ | null        |                                                |      |
| **note**         | TEXT        | null        |                                                |      |
| **created_at**   | TIMESTAMPTZ | null        |                                                |      |
| **updated_at**   | TIMESTAMPTZ | null        |                                                |      | 


## Relationships

- **academic_periods to study_programs**: many_to_one
- **users to study_programs**: many_to_one
- **model_has_roles to roles**: many_to_one
- **model_has_roles to users**: many_to_one
- **coordinator_account_holders to users**: many_to_one
- **coordinator_account_holders to users**: many_to_one
- **coordinator_account_holders to users**: many_to_one
- **ta_registrations to users**: many_to_one
- **ta_registrations to academic_periods**: many_to_one
- **ta_registrations to users**: many_to_one
- **registration_requirement_items to ta_registrations**: many_to_one
- **registration_requirement_items to eligibility_requirements**: many_to_one
- **registration_requirement_items to files**: many_to_one
- **ta_groups to study_programs**: many_to_one
- **ta_groups to academic_periods**: many_to_one
- **ta_groups to academic_periods**: many_to_one
- **ta_groups to users**: many_to_one
- **group_members to ta_groups**: many_to_one
- **group_members to users**: many_to_one
- **group_members to ta_registrations**: many_to_one
- **title_proposals to ta_groups**: many_to_one
- **title_proposals to files**: many_to_one
- **title_proposals to users**: many_to_one
- **title_proposals to users**: many_to_one
- **title_proposals to users**: many_to_one
- **group_lecturers to ta_groups**: many_to_one
- **group_lecturers to users**: many_to_one
- **group_lecturers to title_proposals**: many_to_one
- **group_lecturers to users**: many_to_one
- **topics to users**: many_to_one
- **topics to study_programs**: many_to_one
- **topics to users**: many_to_one
- **title_change_requests to ta_groups**: many_to_one
- **title_change_requests to users**: many_to_one
- **title_change_requests to users**: many_to_one
- **group_change_requests to ta_groups**: many_to_one
- **group_change_requests to users**: many_to_one
- **group_change_requests to users**: many_to_one
- **users to users**: many_to_one

## Database Diagram

```mermaid
erDiagram
	academic_periods }o--|| study_programs : references
	users }o--|| study_programs : references
	model_has_roles }o--|| roles : references
	model_has_roles }o--|| users : references
	coordinator_account_holders }o--|| users : references
	coordinator_account_holders }o--|| users : references
	coordinator_account_holders }o--|| users : references
	ta_registrations }o--|| users : references
	ta_registrations }o--|| academic_periods : references
	ta_registrations }o--|| users : references
	registration_requirement_items }o--|| ta_registrations : references
	registration_requirement_items }o--|| eligibility_requirements : references
	registration_requirement_items }o--|| files : references
	ta_groups }o--|| study_programs : references
	ta_groups }o--|| academic_periods : references
	ta_groups }o--|| academic_periods : references
	ta_groups }o--|| users : references
	group_members }o--|| ta_groups : references
	group_members }o--|| users : references
	group_members }o--|| ta_registrations : references
	title_proposals }o--|| ta_groups : references
	title_proposals }o--|| files : references
	title_proposals }o--|| users : references
	title_proposals }o--|| users : references
	title_proposals }o--|| users : references
	group_lecturers }o--|| ta_groups : references
	group_lecturers }o--|| users : references
	group_lecturers }o--|| title_proposals : references
	group_lecturers }o--|| users : references
	topics }o--|| users : references
	topics }o--|| study_programs : references
	topics }o--|| users : references
	title_change_requests }o--|| ta_groups : references
	title_change_requests }o--|| users : references
	title_change_requests }o--|| users : references
	group_change_requests }o--|| ta_groups : references
	group_change_requests }o--|| users : references
	group_change_requests }o--|| users : references
	users }o--|| users : references

	study_programs {
		BIGSERIAL id
		VARCHAR(10) code
		VARCHAR(100) name
		BOOLEAN is_active
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	academic_periods {
		BIGSERIAL id
		BIGINT study_program_id
		VARCHAR(20) name
		VARCHAR(30) semester
		DATE start_date
		DATE end_date
		VARCHAR(30) status
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	rooms {
		BIGSERIAL id
		VARCHAR(100) name
		VARCHAR(150) location
		INTEGER capacity
		BOOLEAN is_active
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	roles {
		BIGSERIAL id
		VARCHAR(125) name
		VARCHAR(125) guard_name
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	users {
		BIGSERIAL id
		VARCHAR(30) username
		VARCHAR(150) name
		VARCHAR(30) account_type
		VARCHAR(255) password
		BIGINT study_program_id
		VARCHAR(20) class
		BOOLEAN is_active
		BOOLEAN must_change_password
		BIGINT password_reset_by
		TIMESTAMPTZ password_reset_at
		VARCHAR(30) password_reset_identity
		VARCHAR(100) remember_token
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	model_has_roles {
		BIGINT role_id
		VARCHAR(255) model_type
		BIGINT model_id
	}

	coordinator_account_holders {
		BIGSERIAL id
		BIGINT coordinator_user_id
		BIGINT lecturer_id
		DATE started_at
		DATE ended_at
		BIGINT assigned_by
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	ta_registrations {
		BIGSERIAL id
		BIGINT student_id
		BIGINT academic_period_id
		VARCHAR(30) status
		TIMESTAMPTZ submitted_at
		BIGINT decided_by
		TIMESTAMPTZ decided_at
		TEXT decision_reason
		JSONB decision_history
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	files {
		BIGINT id
	}

	eligibility_requirements {
		BIGINT id
	}

	registration_requirement_items {
		BIGSERIAL id
		BIGINT ta_registration_id
		BIGINT eligibility_requirement_id
		VARCHAR(50) selected_alternative
		VARCHAR(50) value
		BIGINT proof_file_id
		VARCHAR(30) check_result
		BOOLEAN needs_fix
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	ta_groups {
		BIGSERIAL id
		BIGINT study_program_id
		BIGINT academic_period_id
		VARCHAR(20) name
		INTEGER sequence_number
		VARCHAR(40) official_code
		VARCHAR(255) current_title
		VARCHAR(30) room_stage
		INTEGER config_version
		JSONB config_snapshot
		BOOLEAN is_published
		TIMESTAMPTZ published_at
		BIGINT created_by
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	group_members {
		BIGSERIAL id
		BIGINT ta_group_id
		BIGINT student_id
		BIGINT ta_registration_id
		BOOLEAN is_active
		TIMESTAMPTZ joined_at
		TIMESTAMPTZ left_at
	}

	title_proposals {
		BIGSERIAL id
		BIGINT ta_group_id
		VARCHAR(255) title
		TEXT description
		VARCHAR(150) field
		BIGINT short_proposal_file_id
		VARCHAR(30) status
		BIGINT submitted_by
		TIMESTAMPTZ submitted_at
		BIGINT selected_by
		TIMESTAMPTZ selected_at
		TEXT rejection_reason
		BIGINT validated_by
		TIMESTAMPTZ validated_at
		TEXT validation_note
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	group_lecturers {
		BIGSERIAL id
		BIGINT ta_group_id
		BIGINT lecturer_id
		VARCHAR(30) role
		BIGINT source_proposal_id
		BIGINT assigned_by
		TIMESTAMPTZ assigned_at
		BOOLEAN is_active
		TIMESTAMPTZ revoked_at
		TEXT quota_override_reason
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	topics {
		BIGSERIAL id
		BIGINT lecturer_id
		BIGINT study_program_id
		VARCHAR(255) title
		TEXT description
		VARCHAR(150) field
		VARCHAR(30) status
		BIGINT verified_by
		TIMESTAMPTZ verified_at
		TEXT note
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	title_change_requests {
		BIGSERIAL id
		BIGINT ta_group_id
		BIGINT requested_by
		VARCHAR(255) old_title
		VARCHAR(255) new_title
		TEXT new_scope
		TEXT reason
		VARCHAR(30) status
		BIGINT decided_by
		TIMESTAMPTZ decided_at
		TEXT note
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	group_change_requests {
		BIGSERIAL id
		BIGINT ta_group_id
		BIGINT requester_id
		VARCHAR(30) type
		JSONB proposal
		TEXT reason
		VARCHAR(30) status
		BIGINT decided_by
		TIMESTAMPTZ decided_at
		TEXT note
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}
```