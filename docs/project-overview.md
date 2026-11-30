# Project Overview — Sistem Administrasi Tugas Akhir Paperless FITE

## 1. Document Information

| Field | Value |
|---|---|
| Document ID | DOC-01 Project Overview |
| Version | 0.1 |
| Status | **Draft**: not approved, needs human review |
| Date | 30 November 2026 |
| Prepared for | Kelompok 4 (Tim A), owner of Modul 1 |
| Prepared by | Claude (AI assistant), acting as Principal Business Analyst |
| Primary source | `claude/project-context-inventory.md` (DOC-00, v0.1, 30 Nov 2026), called **INV** below |
| Audience | Developers (Kelompok 4 and Kelompok 5), stakeholders (client, course lecturers), AI coding agents |
| Purpose | The main introduction to the project: what it is, why it exists, who it serves, where its boundaries are and what success looks like. It defines **no** architecture and **no** new requirements. |

### 1.1 How to read this document

Every statement uses the same classification as INV:

| Tag | Meaning |
|---|---|
| **[A]** | Verified fact: stated in a project source or a recorded team decision. It has not been checked against the real world. |
| **[B]** | Assumption: appears in a source but is not confirmed |
| **[C]** | Recommendation or proposed wording from analysis. It needs approval before anyone treats it as fact. |
| **[D]** | Unknown / TBD |
| **[E]** | Decision that needs human approval |

References such as `INV §5` point to sections of the inventory. IDs such as `U-xx`, `C-xx`, `Q-xx`, `D-xx` and `TD-xx` are the inventory's own IDs.

### 1.2 Note for AI coding agents

- Treat this document as orientation, not as a specification. For behaviour, use the SRS. For contracts, use the public contract specification. For data, use the ERD (see §18).
- When this document and a source disagree, or a topic is tagged [D] or [E], do not choose an answer yourself. Raise it with the team.
- The system holds data and does not create it: it never generates letters, fills in forms, sends email or judges document content (§9).
- Prodi differences are handled as **configuration data, never as prodi-specific code** (§14).

---

## 2. Project Introduction

**Sistem Administrasi Tugas Akhir (TA) Paperless FITE** is a web system for running the administration of the final-year project (Tugas Akhir) at FITE, Institut Teknologi Del, without paper. [A] (INV §1.1–1.2)

- It serves the study programs **S1IF, S1SI and S1TE**. New prodi can be added through configuration. [A] (INV §1.4)
- It is built as a student **Proyek Kolaborasi**: two teams build one system, and course lecturers (PABWE, and Kriptografi in Sprint 7) assess it. [A] (INV §1.5)
- The system has two modules:

| Module | Owner | Covers |
|---|---|---|
| **Modul 1** (M00–M05) | Kelompok 4 (Tim A) | Platform, access and security; configuration; registration and eligibility; topics, groups and supervisors; guidance (MoM) and weekly logbook (LA); documents and checks, up to the point where a group is **ready to submit for seminar/sidang** |
| **Modul 2** (M06–M12 + F00.9) | Kelompok 5 (Tim B) | Everything from seminar/sidang onward, up to the **Surat Keterangan Lulus** |

[A] (INV §1.6–1.7, §3.1)

This overview describes **Modul 1 in detail**. It covers Modul 2 only as a dependency and consumer. [A] (INV §1.10)

---

## 3. Project Background

| # | Situation today | Tag | Ref |
|---|---|---|---|
| 3.1 | TA administration runs on paper forms, with eCourse and Google Drive used to collect documents. | A | INV §2.1 |
| 3.2 | The three prodi follow largely the same TA process. They differ in values: timeline, required documents, weights, similarity limits, minimum guidance sessions and group size. | A | INV §2.2 |
| 3.3 | BAA official forms are in use: Template MoM TA 2026, Template LA TAIF 2026/2027 and Surat Pernyataan Siap Maju SEMPRO. | A | INV §2.4 |
| 3.4 | The library runs Turnitin checks outside any system. | A | INV §2.5 |
| 3.5 | Official letters such as the SK Pembimbing are signed outside the system, for example by the Dekan. | A | INV §2.6 |
| 3.6 | Requirements come from three Pedoman TA books (S1IF, S1SI, S1TE), two client meetings (Pertemuan 2 with Administrasi FITE; Pertemuan 3 with Koordinator TA IF on 11 Nov 2026), and the Koordinator TA's request for weekly reports. | A | INV §2.3 |

---

## 4. Problem Statement

### 4.1 Documented problems

| # | Problem | Tag | Ref |
|---|---|---|---|
| P-1 | The TA cycle, from registration to graduation letter, depends on paper and scattered tools (paper forms, eCourse, Google Drive). | A | INV §2.1, §3.1 |
| P-2 | Approvals for registration, supervisors, MoM, LA and similarity checks have no traceable record that works without paper signatures. | A | INV §3.4 |
| P-3 | The Koordinator TA cannot easily see each group's weekly progress (LA) or give feedback on it. | A | INV §3.3 |
| P-4 | Each prodi has different rules, so a single process tool must support them without separate per-prodi builds. | A | INV §3.2 |

### 4.2 Problem statement (proposed wording) [C]

> Coordinators, lecturers, students and faculty administration at FITE run the TA process on paper forms and scattered online tools, and the rules differ between three study programs. As a result, approvals cannot be traced without paper signatures, and coordinators have little visibility of group progress. A single paperless system that is configurable per prodi would let one complete TA cycle run without paper and give every party a shared, traceable record.

### 4.3 Not documented [D]

No measured baseline exists: time spent per process, number of lost documents, or the cost of the current process. (INV §3.5, U-19) Section 13 therefore describes business value in qualitative terms only.

---

## 5. Project Vision

No source states a formal vision. (INV §3, §4) The wording below is **proposed [C]**, built only from verified facts (INV §3.1, §3.2), and needs team approval:

> **One complete Tugas Akhir cycle at FITE, from registration to the Surat Keterangan Lulus, run paperless in a single system that adapts to each study program's rules through configuration.**

---

## 6. Project Mission

No source states a formal mission. The wording below is **proposed [C]** and is derived from INV §4 and §7:

Kelompok 4 will deliver Modul 1 as the foundation of the paperless TA system:

1. Provide secure local accounts, access control and a shared platform (files, notifications, announcements) that Modul 2 can build on.
2. Turn each prodi's TA rules into configuration, so one product serves S1IF, S1SI, S1TE and future prodi.
3. Take every student group from registration to "ready to submit for seminar/sidang", recording each approval digitally.
4. Give the Koordinator TA continuous visibility of group progress and a channel for feedback.
5. Expose stable, documented contracts so Kelompok 5 can integrate Modul 2 without touching Modul 1's internals.

---

## 7. Project Objectives

Objectives are verified [A] unless tagged otherwise. Measurable targets are taken from the sources as written.

| ID | Objective | Measure / target | Tag | Ref |
|---|---|---|---|---|
| OBJ-01 | Deliver all Modul 1 **Must** features within Sprints 4–6 | 47 Must FR delivered: Sprint 4 = 16, Sprint 5 = 19, Sprint 6 = 12 | A | INV §4.1, §8.1–8.2 |
| OBJ-02 | Make one TA cycle run paperless, end to end, with Modul 2 | Full-cycle demo from registration (Modul 1) to Surat Keterangan Lulus (Modul 2) at the final presentation (week M16) | A | INV §4.4 |
| OBJ-03 | Each team delivers a working front end, back end and API | Accepted against Panduan Proyek Kolaborasi §4.1 by the PABWE lecturer | A (rule) / D (approval status, U-03) | INV §4.2, U-03 |
| OBJ-04 | Demonstrate Modul 1 security features | Sprint 7 demo of password hashing, AES encryption and access/API protection, assessed by the Kriptografi lecturer | A | INV §4.3 |
| OBJ-05 | Usability | ≥ 80% task completion without help; SUS score ≥ 70; core tasks in ≤ 3 clicks | A | INV §4.5 (NFR-10…12) |
| OBJ-06 | Capacity | Load test with 100 concurrent users | A (target) | INV §5.4 (NFR-01) |
| OBJ-07 | Support all prodi from one product | Zero prodi-specific code branches; prodi rules held only as configuration data | A | INV §3.2, §10.3 (NFR-22) |
| OBJ-08 | Enable Modul 2 integration on schedule | Shared schema agreed by the end of Sprint 3; Modul 1 dependencies delivered by Sprints 4, 5 and 6 as listed in §14.3 | A | INV §11 |
| OBJ-09 | Accessibility (Should) | Lighthouse accessibility ≥ 90; usable at 360 px screen width | A | INV §9.16 |
| — | Business outcomes beyond the course, such as FITE adopting the system after the project | **Not defined** | D | INV §4.6, U-19 |

---

## 8. Project Scope

### 8.1 Scope baseline [A]

| Item | Value | Ref |
|---|---|---|
| Functional requirements (Modul 1) | 57 FR (47 Must, 10 Should) across M00–M05 | INV §8.1 |
| Non-functional requirements | 26 NFR (18 Must, 8 Should) | INV §8.1 |
| User stories | 83 (68 Must, 15 Should) | INV §0 (S5) |
| Use cases | 71, with business rules BR-01…BR-48 | INV §0 (S6) |
| Prodi | S1IF, S1SI, S1TE, plus new prodi through configuration | INV §1.4 |
| Delivery window | Sprints 4–6 for features; Sprint 7 for testing and the security demo; presentation in week M16 | INV §8.2, §10.1 |

### 8.2 In scope: Modul 1 sub-modules [A] (INV §7)

| Sub-module | In scope (business level) |
|---|---|
| **M00** Core platform, access & security | Local-account login, profile, own password change, one global role per account; account management by BAAF (Excel import, identity-verified password reset); master data (periods, rooms); central file storage; in-app notifications; announcements; Beranda (home page); security protections; integration interface for Modul 2 |
| **M01** Configuration | Per-prodi configuration profile, with a snapshot frozen per group; stages, milestones and approval chains; timeline; required documents with Turnitin/GenAI limits; eligibility checklist with alternatives (e.g., TOEFL/IELTS); assessment components, weights, rubrics and grade scale; copy configuration (Should) |
| **M02** Registration & eligibility | TA registration per active period with drafts; evidence upload; verification by the Koordinator; status, history and resubmission |
| **M03** Topics, groups & supervisors | Koordinator groups eligible students into named groups; any member proposes a title; lecturers claim or reject; Koordinator validates and publishes supervisors; SK data export; staged group workspace; "Anak bimbingan" (supervisees) view. Should: topics, quota warning, title/supervisor change, "Anak penguji" (examinees) view |
| **M04** Guidance, MoM & LA | Guidance scheduling; MoM upload (official form file plus summary data) approved by the Pembimbing Utama; count of valid guidance sessions; weekly LA approved by the Pembimbing Utama; Koordinator feedback and LA history; monitoring of inactive groups; official template download. Should: action items, Google Calendar sync, LA reminders |
| **M05** Documents & checks | Upload of documents per stage; supervisor review; Turnitin and GenAI evidence validated by the Koordinator; file validation; readiness ("kesiapan maju") status for Modul 2. Should: preview |

### 8.3 Scope changes relative to the original module split [A]

- Seven features from the original split (S1) were removed by team decision. Six FR were added (FR-M00-13, FR-M00-14, FR-M03-10…13), plus FR-M00-15. (INV §8.3)
- Rule: changes after Sprint 2 need approval from the client and the course lecturers. **Approval status is not recorded** [D] (U-02, Q-02).
- Deferred S1SI-specific features: F01.8, F01.9, F05.6. (INV §8.5)

---

## 9. Out of Scope

### 9.1 Explicitly excluded [A] (INV §7, §10)

| Excluded | Note |
|---|---|
| Letter generation, form filling, judging document content | The system holds data; it does not produce or assess it (BR-23) |
| Digital signatures in Modul 1 | Official letters are signed outside the system. F00.9 in Modul 2 is **unresolved** [E] (C-07) |
| Central audit trail | Replaced by per-feature decision history (NFR-09). Valid only if the scope change is approved [E] (C-08) |
| Email of any kind | In-app notifications only. BAAF hands credentials over in person |
| Self-registration and forgot-password flows | Accounts are created and reset by BAAF |
| Role delegation and role switching | One global role per account; separate Koordinator account per prodi |
| Kaprodi approval step | Except possibly S1TE, which is still to be confirmed [E] (C-19) |
| Integration with CIS / SDI, or pulling sks/IPK from the campus system | CIS is a UI reference only |
| Turnitin API | The library runs checks; students upload the evidence |
| Document version-history UI, lecturer comments on MoM, discussion replies | — |
| Actors: system admin, Kaprodi, GBK, Dekan | Not system users |

### 9.2 Outside Modul 1, owned by Modul 2 [A]

Seminar/sidang scheduling and execution, assessment, examiner assignment workflow, and the Surat Keterangan Lulus (M06–M12 + F00.9). (INV §1.7)

---

## 10. Target Users

### 10.1 System actors [A] (INV §5)

| Actor | How they get an account | What they gain from Modul 1 |
|---|---|---|
| **Mahasiswa** (student) | Global role, imported by BAAF | One place to register, propose a title, upload MoM, LA, documents and Turnitin/GenAI evidence, and track status |
| **Dosen** (lecturer) | Global role, imported by BAAF | Claim or reject title proposals |
| **Dosen Pembimbing 1 (Utama) / 2 (Pendamping)** | Per-group role, active after supervisors are published | Confirm schedules and review documents; **only the Pembimbing Utama** approves or returns MoM and LA; sees Turnitin/GenAI results |
| **Dosen Penguji 1/2** (examiners) | Per-group role, assigned in Modul 2 | Limited read access to title, documents and schedule ("Anak penguji", Should) |
| **Koordinator TA** | **Dedicated account per prodi**, separate from the person's Dosen account | Periods, configuration, grouping, supervisor validation and publication, templates, similarity validation, LA feedback, cancelling MoM/LA |
| **BAAF** (Biro Administrasi Akademik FITE) | Faculty level, all prodi | Account management, Excel import, password reset, rooms, announcements, publishing the SK |

System consumers: **Modul 2 / Kelompok 5**, through Modul 1's contracts and API. External (Should): **Google Calendar**. [A]

### 10.2 User characteristics

| # | Characteristic | Tag | Ref |
|---|---|---|---|
| 10.2.1 | Students mostly use phones; lecturers have limited time; the Koordinator monitors many groups | A | INV §5.1 |
| 10.2.2 | The Koordinator TA role changes hands every year | A | INV §10.7 |
| 10.2.3 | One active Koordinator account per prodi | B | INV §10.7 (BR-47) |
| 10.2.4 | Volume: ≥ 1,000 accounts, 3 prodi, 2 periods | B (estimate) | INV §5.3 (NFR-04) |
| 10.2.5 | Real peak concurrent usage | D | INV §5.4 |

---

## 11. Main Stakeholders

| Stakeholder | Role / interest | Tag | Ref |
|---|---|---|---|
| **Koordinator TA** | **Client**; main source of requirements | A | INV §6 |
| Koordinator TA S1SI and S1TE | Confirm prodi-specific rules | A | INV §6 |
| Dosen pengampu (course lecturers) | Reviewers; approve scope changes after Sprint 2 | A | INV §6 |
| Dosen PABWE | Approves the architecture and API structure | A (role) / D (approval, U-03) | INV §6 |
| Dosen Kriptografi | Assesses security features in Sprint 7 | A | INV §6 |
| BAAF / Administrasi FITE | Operational user; source of requirements (Pertemuan 2) | A | INV §6 |
| Kelompok 5 (Tim B) | Partner team; consumer of Modul 1; co-owner of the shared schema | A | INV §6 |
| Perpustakaan (library) | Runs Turnitin checks outside the system | A | INV §6 |
| Dekan | Signs the SK outside the system | A | INV §6 |
| **Kelompok 4** | Eliza Novita T. Rajagukguk (PM); Rachel N. Gurning (System Analyst); Amos Cornelius Ambarita (UI/UX; Scrum Master Sprint 3); Bona Muara Jaya Sianturi and Thimoty Geraldino Sianipar (Backend); Kifran Hutasoit (Frontend); Miftahul Jannah Siregar (QA/Tester) | A (as stated by the owner) | INV §6 |
| Names of the client, lecturers and Kelompok 5 members | — | D | U-21 |

---

## 12. High-Level System Capabilities

At business level, without implementation detail [A] (INV §7):

| # | Capability | Who benefits |
|---|---|---|
| CAP-01 | **Secure access**: local accounts managed by BAAF, role-based access, protection of sensitive data | Everyone |
| CAP-02 | **Prodi configuration**: each prodi's TA rules (stages, timeline, documents, limits, eligibility, assessment, grade scale) kept as data and frozen per group once it starts | Koordinator TA, all prodi |
| CAP-03 | **TA registration and eligibility verification** with evidence and resubmission | Mahasiswa, Koordinator |
| CAP-04 | **Group formation, title proposal and supervisor assignment** through to publication and SK data export | Koordinator, Mahasiswa, Dosen, BAAF |
| CAP-05 | **Group workspace** that opens in stages | Mahasiswa, Pembimbing |
| CAP-06 | **Guidance record (MoM)** with digital approval and a valid-session count | Mahasiswa, Pembimbing Utama |
| CAP-07 | **Weekly logbook (LA)** with approval, Koordinator feedback, history and inactive-group monitoring | Koordinator, Pembimbing Utama, Mahasiswa |
| CAP-08 | **Document submission and similarity evidence** (Turnitin, GenAI) validated by the Koordinator | Mahasiswa, Koordinator, Pembimbing |
| CAP-09 | **Readiness status** ("kesiapan maju"): the hand-off point to Modul 2 | Kelompok 5, Koordinator |
| CAP-10 | **Communication**: in-app notifications, announcements with PDF attachments, Beranda | Everyone |
| CAP-11 | **Official templates**: the BAA forms available for download | Mahasiswa, Pembimbing |
| CAP-12 | **Integration interface** that Modul 2 uses instead of reading Modul 1 data directly | Kelompok 5 |

---

## 13. Expected Business Value

No measured baseline exists [D] (U-19), so the value below is **qualitative**. It is derived from the documented problems in §4.1 and tagged [C] where it goes beyond restating them.

| Value | Linked problem | Evidence available | Tag |
|---|---|---|---|
| Paperless TA administration up to seminar/sidang readiness, and to graduation together with Modul 2 | P-1 | Full-cycle demo (OBJ-02) | A (goal) |
| Traceable approvals without paper signatures | P-2 | Per-feature decision history (NFR-09) | A (goal) |
| Koordinator visibility of weekly progress and a feedback channel | P-3 | LA features, which cannot be cut (INV §10.2) | A (goal) |
| One product serving all prodi, with yearly rule changes handled through configuration | P-4 | NFR-22; configuration snapshot per group | A (goal) |
| Less dependence on scattered tools (eCourse, Drive) for collecting TA documents | P-1 | — | C |
| Easier hand-over when the Koordinator changes each year, because rules and history live in the system | P-3, §10.2.2 | — | C |
| Quantified savings (time, cost, fewer lost documents) | — | No baseline | D |

---

## 14. Project Constraints

### 14.1 Business and process constraints [A] (INV §10)

| ID | Constraint |
|---|---|
| BC-01 | Fixed sprint calendar from Sprint 1 (week M9) to the Sprint 7 test (M15), with the presentation in M16. **Calendar dates are not documented** [D] (U-01) |
| BC-02 | Security features (F00.11–F00.13) and LA features (F04.12–F04.14) may not be cut. Candidate to cut if needed: F04.7 |
| BC-03 | No prodi-specific code branches (NFR-22) |
| BC-04 | The system holds data only: no letters, no form filling, no judging of content |
| BC-05 | No email; credentials are handed over in person by BAAF |
| BC-06 | No CIS integration: access to SDI needs a responsible lecturer and a confidentiality agreement |
| BC-07 | Scope changes after Sprint 2 need approval from the client and the course lecturers |
| BC-08 | UI text in Indonesian; dates shown as "14 November 2026" in WIB |

### 14.2 Technical constraints (summary only) [A]

The team has **already fixed** these, so they constrain the project. Details belong in the architecture and setup documents, not here. (INV §9, §12)

- One web application (monolith) that both teams share. Modul 2 reaches Modul 1 **only** through published contracts or the versioned REST API, never through direct data access. (TD-06, TD-07, TD-13)
- PostgreSQL 17 database. The schema is maintained in a separate schema project inside the same repository. (TD-08, TD-10)
- Security baseline: hashed passwords, login and API throttling, encryption of designated sensitive data, HTTPS. (INV §9.12)
- Deployment on a campus VPS using containers is an **assumption** [B] (NFR-20). Server details are unknown [D] (U-08).
- Development tooling and the repository are not yet verified as working [A] (INV §9.17). Repository state is unknown [D] (U-10).

### 14.3 Integration dependencies (Modul 1 → Modul 2) [A] (INV §11)

| Needed by | What Modul 1 must deliver |
|---|---|
| End of Sprint 3 | Shared schema agreed with Kelompok 5 (users, roles, prodi, periods, groups, stages) |
| Sprint 4 | Authentication, access control, configuration (stages/timeline), groups and supervisors |
| Sprint 5 | Required documents, weights/rubrics/scale, files, notifications, announcements; examiner candidates and assignment service; grade-scale seed data (needs Kelompok 5 agreement) |
| Sprint 6 | Readiness service and valid-guidance count; Modul 2 provides an assessment-status provider back to Modul 1 |

External dependencies: official BAA form files (Sprint 5), BAAF Excel data and Pedoman TA values for seed data (Sprints 4–5), campus server/domain/TLS [D], GitHub plan [D], Google Workspace (Should) [D].

---

## 15. Success Criteria

Each criterion is measurable and traceable to a source. Criteria tagged D/E cannot be confirmed until the linked question is resolved.

| ID | Criterion | Verification | Tag | Ref |
|---|---|---|---|---|
| SC-01 | All 47 Must FR of Modul 1 accepted by the end of Sprint 6 | Sprint reviews against the SRS acceptance criteria | A | OBJ-01 |
| SC-02 | Per-sprint Must delivery: 16 (S4), 19 (S5), 12 (S6) | Sprint review | A | INV §8.2 |
| SC-03 | Full TA cycle demonstrated, from registration to Surat Keterangan Lulus, at M16 | Final presentation | A | OBJ-02 |
| SC-04 | Security features demonstrated and assessed in Sprint 7 | Kriptografi assessment | A | OBJ-04 |
| SC-05 | ≥ 80% task completion without help; SUS ≥ 70; core tasks ≤ 3 clicks | Usability test | A | OBJ-05 |
| SC-06 | System handles the 100-concurrent-user load-test target | Load test | A | OBJ-06 |
| SC-07 | All three prodi run on configuration alone, with no prodi-specific code | Code review and architecture tests | A | OBJ-07 |
| SC-08 | Modul 2 consumes Modul 1 only through contracts or the API; each dependency in §14.3 is delivered by its sprint | Integration check with Kelompok 5 | A | OBJ-08 |
| SC-09 | PABWE lecturer accepts the architecture and API structure | Written approval | E | D-04, Q-04 |
| SC-10 | Client and lecturers approve the scope baseline, including post-Sprint-2 changes | Recorded approval | E | D-02, Q-02 |
| SC-11 (Should) | Lighthouse accessibility ≥ 90; usable at 360 px | Lighthouse audit | A | OBJ-09 |

---

## 16. Assumptions

Assumptions taken from the sources and not yet confirmed [B] (INV §16.B):

| ID | Assumption | Ref | Confirm via |
|---|---|---|---|
| AS-01 | ≥ 1,000 accounts, 3 prodi, 2 periods | NFR-04 | — |
| AS-02 | Deployment on a campus VPS with Docker Compose | NFR-20 | Q-12 |
| AS-03 | One active Koordinator account per prodi | BR-47 | — |
| AS-04 | The Koordinator can open every group workspace in their prodi | FR-M03-11 | Q-15 |
| AS-05 | Signed file links expire after 5 minutes; checksum is verified on download | FR-M00-05 | — |
| AS-06 | Announcement categories [FITE], [BAAF], [Koordinator TA], [Info]; only the creator edits | FR-M00-13 | Q-16 |
| AS-07 | Beranda content for Dosen, Koordinator and BAAF | FR-M00-14 | Q-16 |
| AS-08 | MoM entries may be back-dated by up to 7 days | FR-M04-02 | Q-19 |
| AS-09 | Pembimbing Utama = Pembimbing 1 | FR-M04-03 | — |
| AS-10 | Google Sheets import works by downloading to .xlsx/.csv | FR-M01-03 | — |
| AS-11 | Only the Koordinator manages templates, not BAAF | FR-M04-10 | Q-15 |

Assumptions made **by this document** [C]:

- AS-12: The SRS and team decisions dated on or after 26 Nov 2026 are the requirements baseline, and the two PDF extracts are superseded. This follows the inventory's best reading of C-01 and needs approval under D-01 / Q-01.

---

## 17. Unresolved Questions

The full list with context is in INV §13, §14 and §17. The questions below block or shape this overview most directly.

### 17.1 Priority 1: blocking architecture, integration or Sprint 4

| Q | Question | Approver |
|---|---|---|
| Q-01 | Is SRS Rev26Nov (or later) plus decisions from 26–30 Nov the single baseline, with the PDF extracts superseded? | Kelompok 4 PM/SA |
| Q-02 | Have the client and lecturers approved the post-Sprint-2 scope changes? Where is the approval recorded? | Client + lecturers |
| Q-03 | What is the outcome on F00.9 (digital signature + QR) and F00.8 (generator)? Has the Kriptografi lecturer been consulted? | K4 + K5 + Kriptografi lecturer |
| Q-04 | Has the PABWE lecturer approved one monolith + versioned API? | PABWE lecturer |
| Q-05 | What are the calendar dates of Sprints 4–7 and the presentation, and which sprint is the team in now? | PM |
| Q-06 | Is examiner data stored in Modul 1 and written by Modul 2? | K4 + K5 |
| Q-07 | Is the 30 Nov repository-structure draft approved? | K4 (+ K5) |
| Q-08 | When will Kelompok 5 provide its SRS/ERD, and who approves the public contracts? | K5 |
| Q-09 | What is the current state of the repository? | Owner |

### 17.2 Priority 2: before detailed design

Q-10 role-switch remnants and the Koordinator scope mechanism; Q-11 prodi master data and the calendar; Q-12 campus server details; Q-13 GitHub plan; Q-14 the full list of sensitive data to encrypt; Q-15 Koordinator workspace access, template manager and "Anak penguji" visibility; Q-16 Beranda content and announcement rules.

### 17.3 Priority 3: client confirmations

Q-17 Kaprodi step in S1TE; Q-18 group code format; Q-19 how valid guidance is counted and the MoM back-date limit; Q-20 default LA deadline; Q-21 GenAI/Turnitin limits; Q-22 whether TA-II needs a new registration; Q-23 large files as links, and whether the campus uses Google Workspace; Q-24 upload of the Panduan, Pedoman and BAA forms; Q-25 names of the client, lecturers and Kelompok 5 contact, and post-course ownership.

### 17.4 Gaps specific to this overview [D]

- No formal vision or mission statement: §5 and §6 are proposals.
- No business baseline or post-project ownership (U-19): §13 is qualitative only.
- No sprint dates (U-01): success criteria cannot carry calendar deadlines.

---

## 18. Related Documents

Status reflects INV §0 and the current Project file list. Documents listed as "newer than INV" were **not** used as sources for this overview.

| Document | Version | Role | Status |
|---|---|---|---|
| `claude/project-context-inventory.md` | v0.1, 30 Nov | Primary source of this overview | Draft |
| `Pembagian_Modul_TA_Paperless_Final (3).docx` | Revisi 2, 16 Nov | Module split, features, sprint plan | Reference |
| `SRS_Modul1_FR_NFR_Kelompok4_Rev30Nov.docx` (also in `claude/`) | Rev 30 Nov | Requirements (FR/NFR) | **Newer than INV** (INV used Rev26Nov) |
| `User_Stories_Modul1_Kelompok4_Rev26Nov.docx` | Rev 26 Nov | User stories | Current per INV; wording fixes pending (C-04) |
| `Use_Case_Specification_Modul1_Rev26Nov.docx` | Rev 26 Nov | Use cases, BR-01…48 | Current per INV; fixes pending (C-06, C-13) |
| `Use_Case_Scenario_Modul1_Rev26Nov.docx` | Rev 26 Nov | Scenarios | Not reviewed in INV |
| `Use_Case_Diagram_Modul1_Rev26Nov.drawio` | Rev 26 Nov | Use case diagram | Not reviewed in INV |
| `Rancangan_Route_API_Modul1_Modul2_v3.md` (also in `claude/`) | v3 | API route design | **Newer than INV** (INV used v2) |
| `Spesifikasi_Kontrak_Publik_Modul1_v1.0_30Nov.md` (also in `claude/`) | v1.0, 30 Nov | Public contracts for Modul 2 | **Newer than INV**; may answer part of U-07 |
| `claude/drawDB_ERD_Modul1_v1.8_Part1…4.sql` + `claude/Perubahan_ERD_v1.8_30Nov.md` | v1.8, 30 Nov | Data model | **Newer than INV** (INV used v1.7) |
| `claude/Keputusan_Struktur_Repo_Modul1_30Nov.md` | 30 Nov | Repository structure decisions | Draft (D-07) |
| `claude/Panduan_Inisialisasi_Repo_Monolith_PostgreSQL_v3.md` | v3, 27 Nov | Repository setup guide | Not yet executed |
| `claude/Perubahan_Alur_Penguji_Siapa_Bertindak_Sebagai_Apa.md` | 27 Nov | Examiner flow correction | Proposed |
| `Functional Requirements 1.pdf`, `Non-Functional Requirements 1.pdf` | 24 Nov | Older SRS extract | **Superseded** (pending D-01) |

**Referenced elsewhere but not in the Project** (INV §0): Panduan Proyek Kolaborasi; Pedoman TA S1IF/S1SI/S1TE; Hasil Requirement 2; BAA Spesifikasi Modul 04/05/06; the three BAA forms; Modul 2 SRS/ERD; `ARCHITECTURE.md`; `docs/SCHEMA.md`.

---

## Change History

| Version | Date | Author | Change |
|---|---|---|---|
| 0.1 | 30 Nov 2026 | Claude (AI) | First draft from project-context-inventory v0.1 |
