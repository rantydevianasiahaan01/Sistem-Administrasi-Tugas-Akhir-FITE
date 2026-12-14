# ERD - Tabel bawaan Laravel, spatie & Sanctum documentation
## Summary

- [Introduction](#introduction)
- [Database Type](#database-type)
- [Table Structure](#table-structure)
	- [sessions](#sessions)
	- [cache](#cache)
	- [cache_locks](#cache_locks)
	- [jobs](#jobs)
	- [job_batches](#job_batches)
	- [failed_jobs](#failed_jobs)
	- [users](#users)
	- [personal_access_tokens](#personal_access_tokens)
	- [permissions](#permissions)
	- [model_has_permissions](#model_has_permissions)
	- [roles](#roles)
	- [role_has_permissions](#role_has_permissions)
- [Relationships](#relationships)
- [Database Diagram](#database-diagram)

## Introduction

## Database type

- **Database system:** PostgreSQL
## Table structure

### sessions

| Name              | Type         | Settings    | References | Note |
| ----------------- | ------------ | ----------- | ---------- | ---- |
| **id**            | VARCHAR(255) | 🔑 PK, null |            |      |
| **user_id**       | BIGINT       | null        |            |      |
| **ip_address**    | VARCHAR(45)  | null        |            |      |
| **user_agent**    | TEXT         | null        |            |      |
| **payload**       | TEXT         | not null    |            |      |
| **last_activity** | INTEGER      | not null    |            |      | 


### cache

| Name           | Type         | Settings    | References | Note |
| -------------- | ------------ | ----------- | ---------- | ---- |
| **key**        | VARCHAR(255) | 🔑 PK, null |            |      |
| **value**      | TEXT         | not null    |            |      |
| **expiration** | INTEGER      | not null    |            |      | 


### cache_locks

| Name           | Type         | Settings    | References | Note |
| -------------- | ------------ | ----------- | ---------- | ---- |
| **key**        | VARCHAR(255) | 🔑 PK, null |            |      |
| **owner**      | VARCHAR(255) | not null    |            |      |
| **expiration** | INTEGER      | not null    |            |      | 


### jobs

| Name             | Type         | Settings    | References | Note |
| ---------------- | ------------ | ----------- | ---------- | ---- |
| **id**           | BIGSERIAL    | 🔑 PK, null |            |      |
| **queue**        | VARCHAR(255) | not null    |            |      |
| **payload**      | TEXT         | not null    |            |      |
| **attempts**     | SMALLINT     | not null    |            |      |
| **reserved_at**  | INTEGER      | null        |            |      |
| **available_at** | INTEGER      | not null    |            |      |
| **created_at**   | INTEGER      | not null    |            |      | 


### job_batches

| Name               | Type         | Settings    | References | Note |
| ------------------ | ------------ | ----------- | ---------- | ---- |
| **id**             | VARCHAR(255) | 🔑 PK, null |            |      |
| **name**           | VARCHAR(255) | not null    |            |      |
| **total_jobs**     | INTEGER      | not null    |            |      |
| **pending_jobs**   | INTEGER      | not null    |            |      |
| **failed_jobs**    | INTEGER      | not null    |            |      |
| **failed_job_ids** | TEXT         | not null    |            |      |
| **options**        | TEXT         | null        |            |      |
| **cancelled_at**   | INTEGER      | null        |            |      |
| **created_at**     | INTEGER      | not null    |            |      |
| **finished_at**    | INTEGER      | null        |            |      | 


### failed_jobs

| Name           | Type         | Settings         | References | Note |
| -------------- | ------------ | ---------------- | ---------- | ---- |
| **id**         | BIGSERIAL    | 🔑 PK, null      |            |      |
| **uuid**       | VARCHAR(255) | not null, unique |            |      |
| **connection** | TEXT         | not null         |            |      |
| **queue**      | TEXT         | not null         |            |      |
| **payload**    | TEXT         | not null         |            |      |
| **exception**  | TEXT         | not null         |            |      |
| **failed_at**  | TIMESTAMPTZ  | not null         |            |      | 


### users

| Name   | Type   | Settings    | References | Note |
| ------ | ------ | ----------- | ---------- | ---- |
| **id** | BIGINT | 🔑 PK, null |            |      | 


### personal_access_tokens

| Name               | Type         | Settings         | References                                   | Note |
| ------------------ | ------------ | ---------------- | -------------------------------------------- | ---- |
| **id**             | BIGSERIAL    | 🔑 PK, null      |                                              |      |
| **tokenable_type** | VARCHAR(255) | not null         |                                              |      |
| **tokenable_id**   | BIGINT       | not null         | fk_personal_access_tokens_tokenable_id_users |      |
| **name**           | TEXT         | not null         |                                              |      |
| **token**          | VARCHAR(64)  | not null, unique |                                              |      |
| **abilities**      | TEXT         | null             |                                              |      |
| **last_used_at**   | TIMESTAMPTZ  | null             |                                              |      |
| **expires_at**     | TIMESTAMPTZ  | null             |                                              |      |
| **created_at**     | TIMESTAMPTZ  | null             |                                              |      |
| **updated_at**     | TIMESTAMPTZ  | null             |                                              |      | 


### permissions

| Name           | Type         | Settings    | References | Note |
| -------------- | ------------ | ----------- | ---------- | ---- |
| **id**         | BIGSERIAL    | 🔑 PK, null |            |      |
| **name**       | VARCHAR(125) | not null    |            |      |
| **guard_name** | VARCHAR(125) | not null    |            |      |
| **created_at** | TIMESTAMPTZ  | null        |            |      |
| **updated_at** | TIMESTAMPTZ  | null        |            |      | 


#### Unique constraints
| Name                 | Columns          |
| -------------------- | ---------------- |
| permissions_unique_0 | name, guard_name |
### model_has_permissions

| Name              | Type         | Settings    | References                                         | Note |
| ----------------- | ------------ | ----------- | -------------------------------------------------- | ---- |
| **permission_id** | BIGINT       | 🔑 PK, null | fk_model_has_permissions_permission_id_permissions |      |
| **model_type**    | VARCHAR(255) | 🔑 PK, null |                                                    |      |
| **model_id**      | BIGINT       | 🔑 PK, null |                                                    |      | 


### roles

| Name   | Type   | Settings    | References | Note |
| ------ | ------ | ----------- | ---------- | ---- |
| **id** | BIGINT | 🔑 PK, null |            |      | 


### role_has_permissions

| Name              | Type   | Settings    | References                                        | Note |
| ----------------- | ------ | ----------- | ------------------------------------------------- | ---- |
| **permission_id** | BIGINT | 🔑 PK, null | fk_role_has_permissions_permission_id_permissions |      |
| **role_id**       | BIGINT | 🔑 PK, null | fk_role_has_permissions_role_id_roles             |      | 


## Relationships

- **personal_access_tokens to users**: many_to_one
- **model_has_permissions to permissions**: many_to_one
- **role_has_permissions to permissions**: many_to_one
- **role_has_permissions to roles**: many_to_one

## Database Diagram

```mermaid
erDiagram
	personal_access_tokens }o--|| users : references
	model_has_permissions }o--|| permissions : references
	role_has_permissions }o--|| permissions : references
	role_has_permissions }o--|| roles : references

	sessions {
		VARCHAR(255) id
		BIGINT user_id
		VARCHAR(45) ip_address
		TEXT user_agent
		TEXT payload
		INTEGER last_activity
	}

	cache {
		VARCHAR(255) key
		TEXT value
		INTEGER expiration
	}

	cache_locks {
		VARCHAR(255) key
		VARCHAR(255) owner
		INTEGER expiration
	}

	jobs {
		BIGSERIAL id
		VARCHAR(255) queue
		TEXT payload
		SMALLINT attempts
		INTEGER reserved_at
		INTEGER available_at
		INTEGER created_at
	}

	job_batches {
		VARCHAR(255) id
		VARCHAR(255) name
		INTEGER total_jobs
		INTEGER pending_jobs
		INTEGER failed_jobs
		TEXT failed_job_ids
		TEXT options
		INTEGER cancelled_at
		INTEGER created_at
		INTEGER finished_at
	}

	failed_jobs {
		BIGSERIAL id
		VARCHAR(255) uuid
		TEXT connection
		TEXT queue
		TEXT payload
		TEXT exception
		TIMESTAMPTZ failed_at
	}

	users {
		BIGINT id
	}

	personal_access_tokens {
		BIGSERIAL id
		VARCHAR(255) tokenable_type
		BIGINT tokenable_id
		TEXT name
		VARCHAR(64) token
		TEXT abilities
		TIMESTAMPTZ last_used_at
		TIMESTAMPTZ expires_at
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	permissions {
		BIGSERIAL id
		VARCHAR(125) name
		VARCHAR(125) guard_name
		TIMESTAMPTZ created_at
		TIMESTAMPTZ updated_at
	}

	model_has_permissions {
		BIGINT permission_id
		VARCHAR(255) model_type
		BIGINT model_id
	}

	roles {
		BIGINT id
	}

	role_has_permissions {
		BIGINT permission_id
		BIGINT role_id
	}
```