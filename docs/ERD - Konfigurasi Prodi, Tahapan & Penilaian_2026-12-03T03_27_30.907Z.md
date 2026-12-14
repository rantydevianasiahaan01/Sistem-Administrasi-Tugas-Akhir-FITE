# ERD - Konfigurasi Prodi, Tahapan & Penilaian documentation
## Summary

- [Introduction](#introduction)
- [Database Type](#database-type)
- [Table Structure](#table-structure)
	- [study_programs](#study_programs)
	- [academic_periods](#academic_periods)
	- [program_configurations](#program_configurations)
	- [stages](#stages)
	- [stage_approval_steps](#stage_approval_steps)
	- [required_documents](#required_documents)
	- [timeline_activities](#timeline_activities)
	- [eligibility_requirements](#eligibility_requirements)
	- [assessment_components](#assessment_components)
	- [component_assessor_shares](#component_assessor_shares)
	- [grade_scales](#grade_scales)
	- [result_classifications](#result_classifications)
	- [users](#users)
	- [files](#files)
	- [form_templates](#form_templates)
- [Relationships](#relationships)
- [Database Diagram](#database-diagram)

## Introduction

## Database type

- **Database system:** PostgreSQL
## Table structure

### study_programs

| Name   | Type   | Settings    | References | Note |
| ------ | ------ | ----------- | ---------- | ---- |
| **id** | BIGINT | 🔑 PK, null |            |      | 


### academic_periods

| Name                 | Type   | Settings    | References | Note |
| -------------------- | ------ | ----------- | ---------- | ---- |
| **id**               | BIGINT | 🔑 PK, null |            |      |
| **study_program_id** | BIGINT | null        |            |      | 


#### Unique constraints
| Name                      | Columns              |
| ------------------------- | -------------------- |
| academic_periods_unique_0 | id, study_program_id |
### program_configurations

| Name                   | Type        | Settings    | References                                                                                                             | Note |
| ---------------------- | ----------- | ----------- | ---------------------------------------------------------------------------------------------------------------------- | ---- |
| **id**                 | BIGSERIAL   | 🔑 PK, null |                                                                                                                        |      |
| **study_program_id**   | BIGINT      | not null    | fk_program_configurations_study_program_id_study_programs, fk_program_configurations_study_program_id_academic_periods |      |
| **academic_period_id** | BIGINT      | not null    | fk_program_configurations_academic_period_id_academic_periods                                                          |      |
| **parameters**         | JSONB       | not null    |                                                                                                                        |      |
| **version**            | INTEGER     | not null    |                                                                                                                        |      |
| **created_at**         | TIMESTAMPTZ | null        |                                                                                                                        |      |
| **updated_at**         | TIMESTAMPTZ | null        |                                                                                                                        |      | 


#### Unique constraints
| Name                            | Columns                              |
| ------------------------------- | ------------------------------------ |
| program_configurations_unique_0 | study_program_id, academic_period_id |
### stages

| Name                   | Type         | Settings    | References                                                                             | Note |
| ---------------------- | ------------ | ----------- | -------------------------------------------------------------------------------------- | ---- |
| **id**                 | BIGSERIAL    | 🔑 PK, null |                                                                                        |      |
| **study_program_id**   | BIGINT       | not null    | fk_stages_study_program_id_study_programs, fk_stages_study_program_id_academic_periods |      |
| **academic_period_id** | BIGINT       | not null    | fk_stages_academic_period_id_academic_periods                                          |      |
| **name**               | VARCHAR(100) | not null    |                                                                                        |      |
| **order**              | INTEGER      | not null    |                                                                                        |      |
| **phase**              | VARCHAR(30)  | not null    |                                                                                        |      |
| **mode**               | VARCHAR(30)  | not null    |                                                                                        |      |
| **is_active**          | BOOLEAN      | not null    |                                                                                        |      |
| **created_at**         | TIMESTAMPTZ  | null        |                                                                                        |      |
| **updated_at**         | TIMESTAMPTZ  | null        |                                                                                        |      | 


#### Unique constraints
| Name            | Columns                                     |
| --------------- | ------------------------------------------- |
| stages_unique_0 | study_program_id, academic_period_id, name  |
| stages_unique_1 | study_program_id, academic_period_id, order |
### stage_approval_steps

| Name              | Type        | Settings    | References                              | Note |
| ----------------- | ----------- | ----------- | --------------------------------------- | ---- |
| **id**            | BIGSERIAL   | 🔑 PK, null |                                         |      |
| **stage_id**      | BIGINT      | not null    | fk_stage_approval_steps_stage_id_stages |      |
| **step_order**    | INTEGER     | not null    |                                         |      |
| **approver_role** | VARCHAR(30) | not null    |                                         |      |
| **created_at**    | TIMESTAMPTZ | null        |                                         |      |
| **updated_at**    | TIMESTAMPTZ | null        |                                         |      | 


#### Unique constraints
| Name                          | Columns              |
| ----------------------------- | -------------------- |
| stage_approval_steps_unique_0 | stage_id, step_order |
### required_documents

| Name                | Type         | Settings    | References                            | Note |
| ------------------- | ------------ | ----------- | ------------------------------------- | ---- |
| **id**              | BIGSERIAL    | 🔑 PK, null |                                       |      |
| **stage_id**        | BIGINT       | not null    | fk_required_documents_stage_id_stages |      |
| **name**            | VARCHAR(150) | not null    |                                       |      |
| **allowed_formats** | VARCHAR(100) | not null    |                                       |      |
| **max_size_mb**     | INTEGER      | not null    |                                       |      |
| **scope**           | VARCHAR(30)  | not null    |                                       |      |
| **is_required**     | BOOLEAN      | not null    |                                       |      |
| **turnitin_limit**  | DECIMAL(5,2) | null        |                                       |      |
| **genai_limit**     | DECIMAL(5,2) | null        |                                       |      |
| **is_active**       | BOOLEAN      | not null    |                                       |      |
| **created_at**      | TIMESTAMPTZ  | null        |                                       |      |
| **updated_at**      | TIMESTAMPTZ  | null        |                                       |      | 


#### Unique constraints
| Name                        | Columns        |
| --------------------------- | -------------- |
| required_documents_unique_0 | stage_id, name |
### timeline_activities

| Name                   | Type         | Settings    | References                                                 | Note |
| ---------------------- | ------------ | ----------- | ---------------------------------------------------------- | ---- |
| **id**                 | BIGSERIAL    | 🔑 PK, null |                                                            |      |
| **academic_period_id** | BIGINT       | not null    | fk_timeline_activities_academic_period_id_academic_periods |      |
| **stage_id**           | BIGINT       | null        | fk_timeline_activities_stage_id_stages                     |      |
| **activity_type**      | VARCHAR(30)  | not null    |                                                            |      |
| **name**               | VARCHAR(150) | not null    |                                                            |      |
| **week_number**        | INTEGER      | not null    |                                                            |      |
| **normal_open_at**     | TIMESTAMPTZ  | null        |                                                            |      |
| **normal_close_at**    | TIMESTAMPTZ  | null        |                                                            |      |
| **extra_open_at**      | TIMESTAMPTZ  | null        |                                                            |      |
| **extra_close_at**     | TIMESTAMPTZ  | null        |                                                            |      |
| **created_at**         | TIMESTAMPTZ  | null        |                                                            |      |
| **updated_at**         | TIMESTAMPTZ  | null        |                                                            |      | 


### eligibility_requirements

| Name                   | Type         | Settings    | References                                                                                                                 | Note |
| ---------------------- | ------------ | ----------- | -------------------------------------------------------------------------------------------------------------------------- | ---- |
| **id**                 | BIGSERIAL    | 🔑 PK, null |                                                                                                                            |      |
| **study_program_id**   | BIGINT       | not null    | fk_eligibility_requirements_study_program_id_study_programs, fk_eligibility_requirements_study_program_id_academic_periods |      |
| **academic_period_id** | BIGINT       | not null    | fk_eligibility_requirements_academic_period_id_academic_periods                                                            |      |
| **name**               | VARCHAR(150) | not null    |                                                                                                                            |      |
| **value_type**         | VARCHAR(30)  | not null    |                                                                                                                            |      |
| **min_value**          | VARCHAR(50)  | null        |                                                                                                                            |      |
| **alternatives**       | JSONB        | null        |                                                                                                                            |      |
| **requires_proof**     | BOOLEAN      | not null    |                                                                                                                            |      |
| **is_active**          | BOOLEAN      | not null    |                                                                                                                            |      |
| **created_at**         | TIMESTAMPTZ  | null        |                                                                                                                            |      |
| **updated_at**         | TIMESTAMPTZ  | null        |                                                                                                                            |      | 


#### Unique constraints
| Name                              | Columns                                    |
| --------------------------------- | ------------------------------------------ |
| eligibility_requirements_unique_0 | study_program_id, academic_period_id, name |
### assessment_components

| Name                   | Type         | Settings    | References                                                                                                           | Note |
| ---------------------- | ------------ | ----------- | -------------------------------------------------------------------------------------------------------------------- | ---- |
| **id**                 | BIGSERIAL    | 🔑 PK, null |                                                                                                                      |      |
| **study_program_id**   | BIGINT       | not null    | fk_assessment_components_study_program_id_study_programs, fk_assessment_components_study_program_id_academic_periods |      |
| **academic_period_id** | BIGINT       | not null    | fk_assessment_components_academic_period_id_academic_periods                                                         |      |
| **phase**              | VARCHAR(30)  | not null    |                                                                                                                      |      |
| **parent_id**          | BIGINT       | null        | fk_assessment_components_parent_id_assessment_components                                                             |      |
| **name**               | VARCHAR(150) | not null    |                                                                                                                      |      |
| **weight**             | DECIMAL(5,2) | not null    |                                                                                                                      |      |
| **responsible_role**   | VARCHAR(30)  | not null    |                                                                                                                      |      |
| **rubric**             | JSONB        | null        |                                                                                                                      |      |
| **created_at**         | TIMESTAMPTZ  | null        |                                                                                                                      |      |
| **updated_at**         | TIMESTAMPTZ  | null        |                                                                                                                      |      | 


### component_assessor_shares

| Name                        | Type         | Settings    | References                                                                 | Note |
| --------------------------- | ------------ | ----------- | -------------------------------------------------------------------------- | ---- |
| **id**                      | BIGSERIAL    | 🔑 PK, null |                                                                            |      |
| **assessment_component_id** | BIGINT       | not null    | fk_component_assessor_shares_assessment_component_id_assessment_components |      |
| **assessor_role**           | VARCHAR(30)  | not null    |                                                                            |      |
| **share**                   | DECIMAL(5,2) | not null    |                                                                            |      | 


#### Unique constraints
| Name                               | Columns                                |
| ---------------------------------- | -------------------------------------- |
| component_assessor_shares_unique_0 | assessment_component_id, assessor_role |
### grade_scales

| Name                    | Type         | Settings    | References                                                                                         | Note |
| ----------------------- | ------------ | ----------- | -------------------------------------------------------------------------------------------------- | ---- |
| **id**                  | BIGSERIAL    | 🔑 PK, null |                                                                                                    |      |
| **study_program_id**    | BIGINT       | not null    | fk_grade_scales_study_program_id_study_programs, fk_grade_scales_study_program_id_academic_periods |      |
| **academic_period_id**  | BIGINT       | not null    | fk_grade_scales_academic_period_id_academic_periods                                                |      |
| **letter**              | VARCHAR(2)   | not null    |                                                                                                    |      |
| **grade_point**         | DECIMAL(3,2) | not null    |                                                                                                    |      |
| **min_score**           | DECIMAL(5,2) | not null    |                                                                                                    |      |
| **max_score**           | DECIMAL(5,2) | not null    |                                                                                                    |      |
| **is_min_pass**         | BOOLEAN      | not null    |                                                                                                    |      |
| **is_max_extra_window** | BOOLEAN      | not null    |                                                                                                    |      |
| **created_at**          | TIMESTAMPTZ  | null        |                                                                                                    |      |
| **updated_at**          | TIMESTAMPTZ  | null        |                                                                                                    |      | 


#### Unique constraints
| Name                  | Columns                                      |
| --------------------- | -------------------------------------------- |
| grade_scales_unique_0 | study_program_id, academic_period_id, letter |
### result_classifications

| Name                   | Type         | Settings    | References                                                                                                             | Note |
| ---------------------- | ------------ | ----------- | ---------------------------------------------------------------------------------------------------------------------- | ---- |
| **id**                 | BIGSERIAL    | 🔑 PK, null |                                                                                                                        |      |
| **study_program_id**   | BIGINT       | not null    | fk_result_classifications_study_program_id_study_programs, fk_result_classifications_study_program_id_academic_periods |      |
| **academic_period_id** | BIGINT       | not null    | fk_result_classifications_academic_period_id_academic_periods                                                          |      |
| **name**               | VARCHAR(100) | not null    |                                                                                                                        |      |
| **description**        | TEXT         | null        |                                                                                                                        |      |
| **order**              | INTEGER      | not null    |                                                                                                                        |      |
| **created_at**         | TIMESTAMPTZ  | null        |                                                                                                                        |      |
| **updated_at**         | TIMESTAMPTZ  | null        |                                                                                                                        |      | 


#### Unique constraints
| Name                            | Columns                                    |
| ------------------------------- | ------------------------------------------ |
| result_classifications_unique_0 | study_program_id, academic_period_id, name |
### users

| Name   | Type   | Settings    | References | Note |
| ------ | ------ | ----------- | ---------- | ---- |
| **id** | BIGINT | 🔑 PK, null |            |      | 


### files

| Name   | Type   | Settings    | References | Note |
| ------ | ------ | ----------- | ---------- | ---- |
| **id** | BIGINT | 🔑 PK, null |            |      | 


### form_templates

| Name                   | Type        | Settings    | References                                                                                             | Note |
| ---------------------- | ----------- | ----------- | ------------------------------------------------------------------------------------------------------ | ---- |
| **id**                 | BIGSERIAL   | 🔑 PK, null |                                                                                                        |      |
| **study_program_id**   | BIGINT      | not null    | fk_form_templates_study_program_id_study_programs, fk_form_templates_study_program_id_academic_periods |      |
| **academic_period_id** | BIGINT      | not null    | fk_form_templates_academic_period_id_academic_periods                                                  |      |
| **type**               | VARCHAR(30) | not null    |                                                                                                        |      |
| **file_id**            | BIGINT      | not null    | fk_form_templates_file_id_files                                                                        |      |
| **is_active**          | BOOLEAN     | not null    |                                                                                                        |      |
| **uploaded_by**        | BIGINT      | not null    | fk_form_templates_uploaded_by_users                                                                    |      |
| **uploaded_at**        | TIMESTAMPTZ | not null    |                                                                                                        |      |
| **created_at**         | TIMESTAMPTZ | null        |                                                                                                        |      |
| **updated_at**         | TIMESTAMPTZ | null        |                                                                                                        |      | 


## Relationships

- **program_configurations to study_programs**: many_to_one
- **program_configurations to academic_periods**: many_to_one
- **program_configurations to academic_periods**: many_to_one
- **stages to study_programs**: many_to_one
- **stages to academic_periods**: many_to_one
- **stages to academic_periods**: many_to_one
- **stage_approval_steps to stages**: many_to_one
- **required_documents to stages**: many_to_one
- **timeline_activities to academic_periods**: many_to_one
- **timeline_activities to stages**: many_to_one
- **eligibility_requirements to study_programs**: many_to_one
- **eligibility_requirements to academic_periods**: many_to_one
- **eligibility_requirements to academic_periods**: many_to_one
- **assessment_components to study_programs**: many_to_one
- **assessment_components to academic_periods**: many_to_one
- **assessment_components to academic_periods**: many_to_one
- **component_assessor_shares to assessment_components**: many_to_one
- **grade_scales to study_programs**: many_to_one
- **grade_scales to academic_periods**: many_to_one
- **grade_scales to academic_periods**: many_to_one
- **result_classifications to study_programs**: many_to_one
- **result_classifications to academic_periods**: many_to_one
- **result_classifications to academic_periods**: many_to_one
- **form_templates to study_programs**: many_to_one
- **form_templates to academic_periods**: many_to_one
- **form_templates to academic_periods**: many_to_one
- **form_templates to files**: many_to_one
- **form_templates to users**: many_to_one
- **assessment_components to assessment_components**: many_to_one

## Database Diagram

```mermaid
erDiagram
	program_configurations }o--|| study_programs : references
	program_configurations }o--|| academic_periods : references
	program_configurations }o--|| academic_periods : references
	stages }o--|| study_programs : references
	stages }o--|| academic_periods : references
	stages }o--|| academic_periods : references
	stage_approval_steps }o--|| stages : references
	required_documents }o--|| stages : references
	timeline_activities }o--|| academic_periods : references
	timeline_activities }o--|| stages : references
	eligibility_requirements }o--|| study_programs : references
	eligibility_requirements }o--|| academic_periods : references
	eligibility_requirements }o--|| academic_periods : references
	assessment_components }o--|| study_programs : references
	assessment_components }o--|| academic_periods : references
	assessment_components }o--|| academic_periods : references
	component_assessor_shares }o--|| assessment_components : references
	grade_scales }o--|| study_programs : references
	grade_scales }o--|| academic_periods : references
	grade_scales }o--|| academic_periods : references
	result_classifications }o--|| study_programs : references
	result_classifications }o--|| academic_periods : references
	result_classifications }o--|| academic_periods : references
	form_templates }o--|| study_programs : references
	form_templates }o--|| academic_periods : references
	form_templates }o--|| academic_periods : references
	form_templates }o--|| files : references
	form_templates }o--|| users : references
	assessment_components }o--|| assessment_components : references

	study_programs {
		BIGINT id
	}

	academic_periods {
		BIGINT id
		BIGINT study_program_id
	}

	program_configurations {
		BIGSERIAL id
		BIGINT study_program_id
		BIGINT academic_period_id
		JSONB parameters
		INTEGER version
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	stages {
		BIGSERIAL id
		BIGINT study_program_id
		BIGINT academic_period_id
		VARCHAR(100) name
		INTEGER order
		VARCHAR(30) phase
		VARCHAR(30) mode
		BOOLEAN is_active
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	stage_approval_steps {
		BIGSERIAL id
		BIGINT stage_id
		INTEGER step_order
		VARCHAR(30) approver_role
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	required_documents {
		BIGSERIAL id
		BIGINT stage_id
		VARCHAR(150) name
		VARCHAR(100) allowed_formats
		INTEGER max_size_mb
		VARCHAR(30) scope
		BOOLEAN is_required
		DECIMAL(5,2) turnitin_limit
		DECIMAL(5,2) genai_limit
		BOOLEAN is_active
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	timeline_activities {
		BIGSERIAL id
		BIGINT academic_period_id
		BIGINT stage_id
		VARCHAR(30) activity_type
		VARCHAR(150) name
		INTEGER week_number
		TIMESTAMPTZ normal_open_at
		TIMESTAMPTZ normal_close_at
		TIMESTAMPTZ extra_open_at
		TIMESTAMPTZ extra_close_at
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	eligibility_requirements {
		BIGSERIAL id
		BIGINT study_program_id
		BIGINT academic_period_id
		VARCHAR(150) name
		VARCHAR(30) value_type
		VARCHAR(50) min_value
		JSONB alternatives
		BOOLEAN requires_proof
		BOOLEAN is_active
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	assessment_components {
		BIGSERIAL id
		BIGINT study_program_id
		BIGINT academic_period_id
		VARCHAR(30) phase
		BIGINT parent_id
		VARCHAR(150) name
		DECIMAL(5,2) weight
		VARCHAR(30) responsible_role
		JSONB rubric
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	component_assessor_shares {
		BIGSERIAL id
		BIGINT assessment_component_id
		VARCHAR(30) assessor_role
		DECIMAL(5,2) share
	}

	grade_scales {
		BIGSERIAL id
		BIGINT study_program_id
		BIGINT academic_period_id
		VARCHAR(2) letter
		DECIMAL(3,2) grade_point
		DECIMAL(5,2) min_score
		DECIMAL(5,2) max_score
		BOOLEAN is_min_pass
		BOOLEAN is_max_extra_window
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	result_classifications {
		BIGSERIAL id
		BIGINT study_program_id
		BIGINT academic_period_id
		VARCHAR(100) name
		TEXT description
		INTEGER order
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	users {
		BIGINT id
	}

	files {
		BIGINT id
	}

	form_templates {
		BIGSERIAL id
		BIGINT study_program_id
		BIGINT academic_period_id
		VARCHAR(30) type
		BIGINT file_id
		BOOLEAN is_active
		BIGINT uploaded_by
		TIMESTAMPTZ uploaded_at
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}
```