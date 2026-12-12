\set QUIET on
SET client_min_messages = warning;
CREATE OR REPLACE FUNCTION t(name text, stmt text, expect text) RETURNS text LANGUAGE plpgsql AS $$
BEGIN
  BEGIN EXECUTE stmt;
  EXCEPTION WHEN OTHERS THEN
    IF SQLSTATE = expect THEN RETURN 'PASS  '||name||' ('||SQLSTATE||')'; ELSE RETURN 'FAIL  '||name||' got '||SQLSTATE||' '||SQLERRM; END IF;
  END;
  IF expect = 'ok' THEN RETURN 'PASS  '||name||' (diterima)'; END IF;
  RETURN 'FAIL  '||name||' diterima, seharusnya '||expect;
END $$;
INSERT INTO study_programs (id, code, name) VALUES (1,'IF','S1IF'),(2,'SI','S1SI');
INSERT INTO academic_periods (id, study_program_id, name, semester, start_date, end_date, status) VALUES
 (1,1,'2026/2027','odd','2026-08-17','2027-01-15','active'),(2,2,'2026/2027','odd','2026-08-17','2027-01-15','active');
INSERT INTO users (id, username, name, account_type, password, study_program_id) VALUES
 (1,'baaf','BAAF','baaf','x',NULL),(2,'koor.if','Koordinator TA S1IF','coordinator','x',1),
 (3,'koor.si','Koordinator TA S1SI','coordinator','x',2),(4,'dosen1','Dosen 1','lecturer','x',1),
 (5,'11s20001','Mhs 1','student','x',1),(6,'dosen2','Dosen 2','lecturer','x',1);
INSERT INTO ta_registrations (id, student_id, academic_period_id, status) VALUES (1,5,1,'eligible');
INSERT INTO stages (id, study_program_id, academic_period_id, name, "order", phase, mode) VALUES (1,1,1,'Seminar Proposal',1,'ta_1','approval_chain');
INSERT INTO required_documents (id, stage_id, name, allowed_formats, scope) VALUES (1,1,'Proposal TA','pdf','per_group');
INSERT INTO ta_groups (id, study_program_id, academic_period_id, name, sequence_number, official_code, config_version, config_snapshot, created_by)
 VALUES (1,1,1,'TAIF-1',1,'TAIF-2026/2027-01',1,'{}',2),(2,1,1,'TAIF-2',2,'TAIF-2026/2027-02',1,'{}',2);
INSERT INTO group_members (ta_group_id, student_id, ta_registration_id, joined_at) VALUES (1,5,1,now());
INSERT INTO group_lecturers (ta_group_id, lecturer_id, role, assigned_by, assigned_at) VALUES (1,4,'supervisor_1',2,now());
INSERT INTO files (id, original_name, stored_name, path, mime_type, size, checksum_sha256, uploaded_by, uploaded_at)
 VALUES (1,'a.pdf','a','p','application/pdf',1,repeat('a',64),5,now());
INSERT INTO document_submissions (id, ta_group_id, required_document_id, file_id, status) VALUES (1,1,1,1,'pending_review');
INSERT INTO similarity_checks (id, ta_group_id, study_program_id, stage_id, document_submission_id, turnitin_percent, turnitin_proof_file_id, genai_percent, genai_proof_file_id)
 VALUES (1,1,1,1,1,14,1,6,1);

SELECT setval(pg_get_serial_sequence('users','id'), (SELECT max(id) FROM users));
-- Modul 2 · M06
INSERT INTO assessment_submissions (id, ta_group_id, stage_id, submitted_by, submitted_at) VALUES (100,1,1,5,now());
SELECT t('M06 dua pengajuan hidup per kelompok per kegiatan (BR-02)', $q$INSERT INTO assessment_submissions (ta_group_id,stage_id,attempt_no,submitted_by,submitted_at) VALUES (1,1,2,5,now())$q$, '23505');
SELECT t('M06 status pengajuan tidak dikenal', $q$UPDATE assessment_submissions SET status='draft' WHERE id=100$q$, '23514');
SELECT t('M06 completed tanpa completed_at', $q$UPDATE assessment_submissions SET status='completed' WHERE id=100$q$, '23514');
SELECT t('M06 tandai seminar ulang', $q$UPDATE assessment_submissions SET status='retake_required' WHERE id=100$q$, 'ok');
SELECT t('M06 pengajuan baru setelah seminar ulang boleh', $q$INSERT INTO assessment_submissions (ta_group_id,stage_id,attempt_no,submitted_by,submitted_at) VALUES (1,1,2,5,now())$q$, 'ok');
SELECT t('M06 gate passed tidak konsisten', $q$INSERT INTO submission_gate_checks (assessment_submission_id,cycle,documents_complete,similarity_passed,guidance_sufficient,passed,source,checked_at) VALUES (100,1,true,false,true,true,'mock',now())$q$, '23514');
SELECT t('M06 langkah approval BAAF ditolak', $q$INSERT INTO submission_approvals (assessment_submission_id,cycle,step,step_order,decision,decided_by,decided_at) VALUES (100,1,'baaf',3,'approved',1,now())$q$, '23514');
SELECT t('M06 tolak tanpa catatan (BR-05)', $q$INSERT INTO submission_approvals (assessment_submission_id,cycle,step,step_order,decision,note,decided_by,decided_at) VALUES (100,1,'supervisor',1,'rejected','  ',4,now())$q$, '23514');
SELECT t('M06 urutan langkah salah', $q$INSERT INTO submission_approvals (assessment_submission_id,cycle,step,step_order,decision,decided_by,decided_at) VALUES (100,1,'coordinator',1,'approved',2,now())$q$, '23514');
-- Modul 2 · M07
SELECT t('M07 jam selesai sebelum jam mulai', $q$INSERT INTO assessment_schedules (assessment_submission_id,exam_date,start_time,end_time,time_set_by,time_set_at) VALUES (100,'2026-12-10','10:00','09:00',2,now())$q$, '23514');
SELECT t('M07 jadwal draf tanpa ruangan boleh', $q$INSERT INTO assessment_schedules (assessment_submission_id,exam_date,start_time,end_time,time_set_by,time_set_at) VALUES (100,'2026-12-10','10:00','12:00',2,now())$q$, 'ok');
SELECT t('M07 dua jadwal satu pengajuan (BR-06)', $q$INSERT INTO assessment_schedules (assessment_submission_id,exam_date,start_time,end_time,time_set_by,time_set_at) VALUES (100,'2026-12-11','10:00',NULL,2,now())$q$, '23505');
SELECT t('M07 venue_set tanpa ruangan dan tautan (BR-07)', $q$UPDATE assessment_schedules SET status='venue_set', venue_set_by=1 WHERE assessment_submission_id=100$q$, '23514');
SELECT t('M07 venue_set tanpa penetap', $q$UPDATE assessment_schedules SET status='venue_set', meeting_url='https://x' WHERE assessment_submission_id=100$q$, '23514');
SELECT t('M07 publish tanpa penerbit', $q$UPDATE assessment_schedules SET status='published', meeting_url='https://x', venue_set_by=1 WHERE assessment_submission_id=100$q$, '23514');
SELECT t('M07 publish lengkap dengan tautan', $q$UPDATE assessment_schedules SET status='published', meeting_url='https://x', venue_set_by=1, published_by=1, published_at=now() WHERE assessment_submission_id=100$q$, 'ok');
SELECT t('M07 penjadwalan ulang tanpa alasan', $q$INSERT INTO schedule_changes (assessment_schedule_id,previous_value,new_value,reason,changed_by,changed_at) SELECT id,'{}','{}','  ',1,now() FROM assessment_schedules$q$, '23514');
-- Modul 2 · M08
INSERT INTO assessment_components (id, study_program_id, academic_period_id, phase, name, weight, responsible_role) VALUES (100,1,1,'ta_1','Presentasi',50,'examiner_1');
INSERT INTO score_sheets (id, assessment_schedule_id, student_id, assessor_id, assessor_role, component) SELECT 100,id,5,4,'supervisor_1','defense' FROM assessment_schedules LIMIT 1;
INSERT INTO feedback_sheets (id, assessment_schedule_id, ta_group_id, lecturer_id, lecturer_role, content, version, status, submitted_at) SELECT 100,id,1,4,'supervisor_1','perbaiki bab 1',1,'submitted',now() FROM assessment_schedules LIMIT 1;
INSERT INTO minutes_submissions (id, assessment_schedule_id, version, minutes_number, outcome, file_id, submitted_by, submitted_at) SELECT 100,id,1,'BA-001','passed_with_revision',1,4,now() FROM assessment_schedules LIMIT 1;
INSERT INTO assessment_results (id, assessment_schedule_id, minutes_submission_id, outcome, minutes_number, decided_by, decided_at) SELECT 100,id,100,'passed_with_revision','BA-001',4,now() FROM assessment_schedules LIMIT 1;
SELECT t('M08 versi daftar hadir ganda', $q$INSERT INTO attendance_sheets (assessment_schedule_id,version,file_id,uploaded_by,uploaded_at) SELECT id,1,1,4,now() FROM assessment_schedules, generate_series(1,2)$q$, '23505');
SELECT t('M08 versi daftar hadir nol ditolak', $q$INSERT INTO attendance_sheets (assessment_schedule_id,version,file_id,uploaded_by,uploaded_at) VALUES ((SELECT id FROM assessment_schedules LIMIT 1),0,1,4,now())$q$, '23514');
SELECT t('M08 masukan dikirim tanpa isi maupun file', $q$INSERT INTO feedback_sheets (assessment_schedule_id,ta_group_id,lecturer_id,lecturer_role,version,status,submitted_at) VALUES ((SELECT id FROM assessment_schedules LIMIT 1),1,6,'examiner_1',1,'submitted',now())$q$, '23514');
SELECT t('M08 masukan dikirim tanpa waktu kirim', $q$INSERT INTO feedback_sheets (assessment_schedule_id,ta_group_id,lecturer_id,lecturer_role,content,version,status) VALUES ((SELECT id FROM assessment_schedules LIMIT 1),1,6,'examiner_1','ok',1,'submitted')$q$, '23514');
SELECT t('M08 masukan versi sama dosen sama ditolak', $q$INSERT INTO feedback_sheets (assessment_schedule_id,ta_group_id,lecturer_id,lecturer_role,content,version,status,submitted_at) VALUES ((SELECT id FROM assessment_schedules LIMIT 1),1,4,'supervisor_1','ulang',1,'submitted',now())$q$, '23505');
SELECT t('M08 masukan versi baru dosen sama boleh', $q$INSERT INTO feedback_sheets (assessment_schedule_id,ta_group_id,lecturer_id,lecturer_role,content,version,status,submitted_at) VALUES ((SELECT id FROM assessment_schedules LIMIT 1),1,4,'supervisor_1','versi 2',2,'submitted',now())$q$, 'ok');
SELECT t('M08 berita acara nomor kosong ditolak', $q$INSERT INTO minutes_submissions (assessment_schedule_id,version,minutes_number,outcome,file_id,submitted_by,submitted_at) VALUES ((SELECT id FROM assessment_schedules LIMIT 1),2,'  ','passed_without_revision',1,4,now())$q$, '23514');
SELECT t('M08 konfirmasi berita acara oleh supervisor_1 ditolak', $q$INSERT INTO minutes_confirmations (minutes_submission_id,lecturer_id,lecturer_role,confirmed_at) VALUES (100,4,'supervisor_1',now())$q$, '23514');
SELECT t('M08 konfirmasi berita acara ganda dosen sama', $q$INSERT INTO minutes_confirmations (minutes_submission_id,lecturer_id,lecturer_role,confirmed_at) VALUES (100,6,'examiner_1',now()),(100,6,'examiner_1',now())$q$, '23505');
SELECT t('M08 nilai pembimbingan oleh penguji', $q$INSERT INTO score_sheets (assessment_schedule_id,student_id,assessor_id,assessor_role,component) VALUES ((SELECT id FROM assessment_schedules LIMIT 1),5,6,'examiner_1','supervision')$q$, '23514');
SELECT t('M08 nilai pengujian oleh pembimbing', $q$INSERT INTO score_sheets (assessment_schedule_id,student_id,assessor_id,assessor_role,component) VALUES ((SELECT id FROM assessment_schedules LIMIT 1),5,4,'supervisor_1','examination')$q$, '23514');
SELECT t('M08 kunci nilai tanpa waktu kirim', $q$UPDATE score_sheets SET status='locked' WHERE id=100$q$, '23514');
SELECT t('M08 skor negatif', $q$INSERT INTO score_items (score_sheet_id,assessment_component_id,score) VALUES (100,100,-1)$q$, '23514');
SELECT t('M08 buka kunci tanpa alasan', $q$INSERT INTO score_unlocks (score_sheet_id,unlocked_by,reason,unlocked_at) VALUES (100,2,' ',now())$q$, '23514');
SELECT t('M08 dua keputusan satu jadwal', $q$INSERT INTO assessment_results (assessment_schedule_id,minutes_submission_id,outcome,minutes_number,decided_by,decided_at) VALUES ((SELECT id FROM assessment_schedules LIMIT 1),100,'failed_retake','BA-002',4,now())$q$, '23505');
SELECT t('M08 kategori keputusan tidak dikenal', $q$UPDATE assessment_results SET outcome='passed' WHERE id=100$q$, '23514');
-- Modul 2 · M09
INSERT INTO revisions (id, assessment_result_id, ta_group_id) VALUES (100,100,1);
INSERT INTO revision_submissions (id, revision_id, version, file_id, note, submitted_by, submitted_at) VALUES (100,100,1,1,'n',5,now());
SELECT t('M09 tenggat terisi sebagian ditolak', $q$UPDATE revisions SET due_date='2026-12-20' WHERE id=100$q$, '23514');
SELECT t('M09 tenggat lengkap boleh', $q$UPDATE revisions SET due_date='2026-12-20', due_set_by=4, due_set_at=now() WHERE id=100$q$, 'ok');
SELECT t('M09 status revisi lama (open) ditolak', $q$UPDATE revisions SET status='open' WHERE id=100$q$, '23514');
SELECT t('M09 completed tanpa completed_at', $q$UPDATE revisions SET status='completed' WHERE id=100$q$, '23514');
SELECT t('M09 dua daftar revisi satu keputusan', $q$INSERT INTO revisions (assessment_result_id,ta_group_id) VALUES (100,1)$q$, '23505');
SELECT t('M09 versi revisi ganda', $q$INSERT INTO revision_submissions (revision_id,version,file_id,note,submitted_by,submitted_at) VALUES (100,1,1,'n',5,now())$q$, '23505');
SELECT t('M09 kirim revisi tanpa catatan boleh', $q$INSERT INTO revision_submissions (revision_id,version,file_id,note,submitted_by,submitted_at) VALUES (100,2,1,NULL,5,now())$q$, 'ok');
SELECT t('M09 kirim revisi catatan spasi ditolak', $q$INSERT INTO revision_submissions (revision_id,version,file_id,note,submitted_by,submitted_at) VALUES (100,3,1,'  ',5,now())$q$, '23514');
SELECT t('M09 tanggapan revisi kosong ditolak', $q$INSERT INTO revision_responses (revision_submission_id,feedback_sheet_id,response) VALUES (100,100,'  ')$q$, '23514');
SELECT t('M09 tanggapan revisi ganda lembar sama', $q$INSERT INTO revision_responses (revision_submission_id,feedback_sheet_id,response) VALUES (100,100,'sudah'),(100,100,'lagi')$q$, '23505');
SELECT t('M09 kembalikan revisi tanpa catatan', $q$INSERT INTO revision_approvals (revision_submission_id,lecturer_id,lecturer_role,decision,decided_at) VALUES (100,4,'supervisor_1','returned',now())$q$, '23514');
SELECT t('M09 setujui revisi tanpa catatan boleh', $q$INSERT INTO revision_approvals (revision_submission_id,lecturer_id,lecturer_role,decision,decided_at) VALUES (100,4,'supervisor_1','approved',now())$q$, 'ok');
SELECT t('M09 pengingat terkirim ganda', $q$INSERT INTO revision_notifications (revision_id,type,recipient_id,status,sent_at) VALUES (100,'reminder',5,'sent',now()),(100,'reminder',5,'sent',now())$q$, '23505');
SELECT t('M09 pengingat gagal boleh dicoba ulang', $q$INSERT INTO revision_notifications (revision_id,type,recipient_id,status,sent_at) VALUES (100,'reminder',5,'failed',now()),(100,'reminder',5,'failed',now())$q$, 'ok');
-- Modul 2 · M10
INSERT INTO administration_scores (ta_group_id, student_id, phase, assessment_component_id, score, entered_by) VALUES (1,5,'ta_1',100,80,2);
INSERT INTO final_grades (id, ta_group_id, student_id, academic_period_id, phase) VALUES (100,1,5,1,'ta_1');
SELECT t('M10 nilai administrasi ganda', $q$INSERT INTO administration_scores (ta_group_id,student_id,phase,assessment_component_id,score,entered_by) VALUES (1,5,'ta_1',100,90,2)$q$, '23505');
SELECT t('M10 nilai administrasi negatif', $q$INSERT INTO administration_scores (ta_group_id,student_id,phase,assessment_component_id,score,entered_by) VALUES (1,5,'ta_2',100,-5,2)$q$, '23514');
SELECT t('M10 fase tidak dikenal', $q$INSERT INTO final_grades (ta_group_id,student_id,academic_period_id,phase) VALUES (1,5,1,'ta_3')$q$, '23514');
SELECT t('M10 dua nilai akhir satu fase', $q$INSERT INTO final_grades (ta_group_id,student_id,academic_period_id,phase) VALUES (1,5,1,'ta_1')$q$, '23505');
SELECT t('M10 finalisasi tanpa nilai dan huruf', $q$UPDATE final_grades SET status='finalized', finalized_at=now() WHERE id=100$q$, '23514');
SELECT t('M10 publikasi tanpa waktu terbit', $q$UPDATE final_grades SET status='published', final_score=85, letter='A', finalized_at=now() WHERE id=100$q$, '23514');
SELECT t('M10 finalisasi lengkap boleh', $q$UPDATE final_grades SET status='finalized', final_score=85, letter='A', finalized_by=2, finalized_at=now() WHERE id=100$q$, 'ok');
SELECT t('M10 sanggahan tanpa alasan', $q$INSERT INTO grade_appeals (final_grade_id,submitted_by,reason) VALUES (100,5,'  ')$q$, '23514');
SELECT t('M10 sanggahan diputus tanpa catatan', $q$INSERT INTO grade_appeals (final_grade_id,submitted_by,reason,status,decided_by,decided_at) VALUES (100,5,'salah hitung','rejected',2,now())$q$, '23514');
SELECT t('M10 sanggahan diputus lengkap boleh', $q$INSERT INTO grade_appeals (final_grade_id,submitted_by,reason,status,decision_note,decided_by,decided_at) VALUES (100,5,'salah hitung','accepted','diperbaiki',2,now())$q$, 'ok');
-- Modul 2 · M11
SELECT t('M11 artefak tanpa file maupun tautan', $q$INSERT INTO final_artifacts (ta_group_id,student_id,required_document_id,file_id,link_url,status,note,reviewed_by,uploaded_at) VALUES (1,5,1,NULL,NULL,'uploaded',NULL,NULL,now())$q$, '23514');
SELECT t('M11 artefak dikembalikan tanpa catatan', $q$INSERT INTO final_artifacts (ta_group_id,student_id,required_document_id,file_id,link_url,status,note,reviewed_by,uploaded_at) VALUES (1,5,1,1,NULL,'returned',' ',4,now())$q$, '23514');
SELECT t('M11 artefak disetujui tanpa peninjau', $q$INSERT INTO final_artifacts (ta_group_id,student_id,required_document_id,file_id,link_url,status,note,reviewed_by,uploaded_at) VALUES (1,5,1,1,NULL,'approved',NULL,NULL,now())$q$, '23514');
SELECT t('M11 artefak tautan disetujui boleh', $q$INSERT INTO final_artifacts (ta_group_id,student_id,required_document_id,file_id,link_url,status,note,reviewed_by,uploaded_at) VALUES (1,5,1,NULL,'https://repo','approved',NULL,4,now())$q$, 'ok');
SELECT t('M11 artefak ganda per item', $q$INSERT INTO final_artifacts (ta_group_id,student_id,required_document_id,file_id,link_url,status,note,reviewed_by,uploaded_at) VALUES (1,5,1,1,NULL,'uploaded',NULL,NULL,now())$q$, '23505');
SELECT t('M11 STMS tanpa hasil sidang', $q$INSERT INTO graduation_letters (ta_group_id,student_id,type,letter_number,file_id,assessment_result_id,final_grade_id,is_yudisium_ready,issued_by,issued_on) VALUES (1,5,'stms','STMS-1',1,NULL,NULL,false,1,current_date)$q$, '23514');
SELECT t('M11 SKL tanpa nilai akhir', $q$INSERT INTO graduation_letters (ta_group_id,student_id,type,letter_number,file_id,assessment_result_id,final_grade_id,is_yudisium_ready,issued_by,issued_on) VALUES (1,5,'skl','SKL-1',1,NULL,NULL,false,1,current_date)$q$, '23514');
SELECT t('M11 STMS ditandai siap yudisium', $q$INSERT INTO graduation_letters (ta_group_id,student_id,type,letter_number,file_id,assessment_result_id,final_grade_id,is_yudisium_ready,issued_by,issued_on) VALUES (1,5,'stms','STMS-1',1,100,NULL,true,1,current_date)$q$, '23514');
SELECT t('M11 SKL siap yudisium boleh', $q$INSERT INTO graduation_letters (ta_group_id,student_id,type,letter_number,file_id,assessment_result_id,final_grade_id,is_yudisium_ready,issued_by,issued_on) VALUES (1,5,'skl','SKL-1',1,NULL,100,true,1,current_date)$q$, 'ok');
SELECT t('M11 nomor surat ganda', $q$INSERT INTO graduation_letters (ta_group_id,student_id,type,letter_number,file_id,assessment_result_id,final_grade_id,is_yudisium_ready,issued_by,issued_on) VALUES (1,5,'stms','SKL-1',1,100,NULL,false,1,current_date)$q$, '23505');
SELECT t('M11 repositori ganda per kelompok', $q$INSERT INTO repository_entries (ta_group_id,title,abstract,year) VALUES (1,'A','a',2026),(1,'B','b',2026)$q$, '23505');
-- Modul 2 · M12
SELECT t('M12 jenis ekspor tidak dikenal', $q$INSERT INTO report_exports (requested_by,type) VALUES (1,'scores')$q$, '23514');
SELECT t('M12 ekspor nilai oleh Koordinator boleh', $q$INSERT INTO report_exports (requested_by,type,academic_period_id,study_program_id) VALUES (2,'final_grades',1,1)$q$, 'ok');
SELECT t('M12 dua peringatan aktif sejenis', $q$INSERT INTO early_warnings (ta_group_id,type,message,detected_at) VALUES (1,'low_guidance','m',now()),(1,'low_guidance','m',now())$q$, '23505');
SELECT t('M12 peringatan baru setelah selesai boleh', $q$INSERT INTO early_warnings (ta_group_id,type,message,detected_at,resolved_at) VALUES (1,'behind_timeline','m',now(),now()),(1,'behind_timeline','m',now(),NULL)$q$, 'ok');

SELECT t('account_type tidak dikenal', $q$INSERT INTO users (username,name,account_type,password) VALUES ('x1','X','admin','x')$q$, '23514');
SELECT t('akun koordinator tanpa prodi', $q$INSERT INTO users (username,name,account_type,password) VALUES ('x2','X','coordinator','x')$q$, '23514');
SELECT t('dua koordinator aktif satu prodi', $q$INSERT INTO users (username,name,account_type,password,study_program_id) VALUES ('koor.if2','X','coordinator','x',1)$q$, '23505');
SELECT t('koordinator kedua nonaktif boleh', $q$INSERT INTO users (username,name,account_type,password,study_program_id,is_active) VALUES ('koor.if.lama','X','coordinator','x',1,false)$q$, 'ok');
SELECT t('username huruf besar ditolak', $q$INSERT INTO users (username,name,account_type,password) VALUES ('BAAF','X','baaf','x')$q$, '23514');
SELECT t('dua periode aktif satu prodi (BR-35)', $q$INSERT INTO academic_periods (study_program_id,name,semester,start_date,end_date,status) VALUES (1,'2027/2028','odd','2027-08-01','2028-01-01','active')$q$, '23505');
SELECT t('konfigurasi dengan periode prodi lain (FK komposit)', $q$INSERT INTO program_configurations (study_program_id,academic_period_id,parameters) VALUES (1,2,'{}')$q$, '23503');
SELECT t('mahasiswa di dua kelompok aktif (BR-17)', $q$INSERT INTO group_members (ta_group_id,student_id,ta_registration_id,joined_at) VALUES (2,5,1,now())$q$, '23505');
SELECT t('pembimbing jadi penguji kelompok sama (BR-33)', $q$INSERT INTO group_lecturers (ta_group_id,lecturer_id,role,assigned_by,assigned_at) VALUES (1,4,'examiner_1',2,now())$q$, '23505');
SELECT t('dua Pembimbing 1 aktif', $q$INSERT INTO group_lecturers (ta_group_id,lecturer_id,role,assigned_by,assigned_at) VALUES (1,6,'supervisor_1',2,now())$q$, '23505');
SELECT t('dua usulan judul aktif (BR-29)', $q$INSERT INTO title_proposals (ta_group_id,title,description,field,submitted_by,submitted_at) VALUES (1,'A','d','f',5,now()),(1,'B','d','f',5,now())$q$, '23505');
SELECT t('dokumen per_group ganda (NULLS NOT DISTINCT)', $q$INSERT INTO document_submissions (ta_group_id,required_document_id) VALUES (1,1)$q$, '23505');
SELECT t('similarity divalidasi akun Dosen', $q$UPDATE similarity_checks SET validated_by=4, status='passed' WHERE id=1$q$, '23503');
SELECT t('similarity divalidasi Koordinator prodi lain', $q$UPDATE similarity_checks SET validated_by=3, status='passed' WHERE id=1$q$, '23503');
SELECT t('validator_account_type selain coordinator', $q$UPDATE similarity_checks SET validator_account_type='lecturer' WHERE id=1$q$, '23514');
SELECT t('similarity divalidasi Koordinator prodi sendiri', $q$UPDATE similarity_checks SET validated_by=2, status='passed', validated_at=now() WHERE id=1$q$, 'ok');
SELECT t('similarity failed tanpa catatan', $q$UPDATE similarity_checks SET status='failed' WHERE id=1$q$, '23514');
SELECT t('jendela tutup sebelum buka', $q$INSERT INTO timeline_activities (academic_period_id,name,week_number,normal_open_at,normal_close_at) VALUES (1,'X',1,'2026-09-02','2026-09-01')$q$, '23514');
SELECT t('urutan tahap ganda', $q$INSERT INTO stages (study_program_id,academic_period_id,name,"order",phase,mode) VALUES (1,1,'Seminar TA-I',1,'ta_1','timeline_only')$q$, '23505');
SELECT t('batas turnitin di luar 0-100', $q$INSERT INTO required_documents (stage_id,name,allowed_formats,scope,turnitin_limit) VALUES (1,'Laporan','pdf','per_group',120)$q$, '23514');
SELECT t('hapus tahap yang punya dokumen wajib (restrict)', $q$DELETE FROM stages WHERE id=1$q$, '23503');
SELECT t('pendaftaran needs_fix tanpa alasan', $q$UPDATE ta_registrations SET status='needs_fix' WHERE id=1$q$, '23514');
SELECT t('satu pendaftaran per mahasiswa per periode', $q$INSERT INTO ta_registrations (student_id,academic_period_id) VALUES (5,1)$q$, '23505');
SELECT t('LA ganda minggu sama', $q$INSERT INTO weekly_activity_reports (ta_group_id,week_number,period_start,period_end,file_id,submitted_by,submitted_at) VALUES (1,5,'2026-09-14','2026-09-20',1,5,now()),(1,5,'2026-09-14','2026-09-20',1,5,now())$q$, '23505');
