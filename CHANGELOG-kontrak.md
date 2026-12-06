# Changelog Kontrak Publik Modul 1

Format: setiap versi mencantumkan golongan perubahan (tambahan / merusak / perilaku), lihat `docs/adr/0002-kontrak-publik.md`. Permukaan dikunci di `tests/Contracts/surface.lock.json`.

## Belum dirilis

### Perilaku

Implementasi asli yang kini menggantikan Fake (`MODUL1_CONTRACTS=auto`) dan berbeda dari Fake pada kasus di luar skenario contoh:

- `ExaminerAssignmentService::assign` menolak (409) sebelum pembimbing kelompok dipublikasikan; penugasan lama dinonaktifkan, bukan dihapus.
- `AnnouncementService::publish` oleh Koordinator dengan `studyProgramIds` kosong otomatis menargetkan prodinya.
- `ExaminerCandidateProvider`: `activeExaminingCount` menghitung penugasan aktif lintas periode.
- `ConfigurationReader::snapshotForGroup` membaca komponen, bobot, porsi penilai, rubrik, skala nilai, dan klasifikasi hasil dari konfigurasi asli (Grading); komponen diikat per fase, jadi tahap-tahap sefase berbagi komponen.
- `DocumentReader::forStage` mengembalikan seluruh item checklist tahap, termasuk yang belum diunggah (satu per anggota untuk dokumen `per_student`).

## 1.0.0 — kunci 7 Desember 2026 (tag `contracts-v1.0.0` menyusul)

Rilis awal dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 November 2026). 62 berkas.

Interface Modul 1 (15):

| Domain | Interface | Disediakan fitur |
|---|---|---|
| Groups | `GroupAccessGate` | Grouping |
| Examiners | `ExaminerCandidateProvider`, `ExaminerAssignmentService` | Grouping |
| Timeline | `TimelineWindowService` | Timeline |
| Configuration | `ConfigurationReader` | Configuration (+ Grading) |
| Files | `FileStorageService`, `FileAccessService`, `FileAccessResolver` | Files (`FileAccessResolver` diimplementasikan fitur pemilik berkas, termasuk Modul 2) |
| Notifications | `NotificationService` | Notifications |
| Announcements | `AnnouncementService` | Announcements |
| MasterData | `PeriodReader`, `RoomReader` | MasterData |
| Documents | `DocumentReader` | Documents |
| Readiness | `ReadinessService` | Readiness |
| Progress | `ProgressReader` | Monitoring |

Kontrak masukan dari Modul 2: `App\Contracts\Modul2\Assessment\AssessmentStatusProvider` (+ `AssessmentPhase`, `StageAssessmentStatus`), diimplementasikan Kelompok 5; sementara memakai `NullAssessmentStatusProvider`.

Catatan v1.0.0: `Common` punya tambahan yang kompatibel dibanding teks spesifikasi dan ikut dikunci sebagai bagian v1.0.0: helper `ResourceNotFoundException::for()`, `NotAuthorizedException::for()`, `RuleViolationException::because()`, dan `ResourceNotFoundException`/`NotAuthorizedException` tidak `final`.
