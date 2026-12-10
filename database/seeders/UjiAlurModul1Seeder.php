<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\SupervisorAssignmentService;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Services\GroupService;
use App\Modules\Modul1\Features\Guidance\Services\MeetingMinuteService;
use App\Modules\Modul1\Features\Guidance\Services\ScheduleService;
use App\Modules\Modul1\Features\Registration\Services\RegistrationVerificationService;
use App\Modules\Modul1\Features\Registration\Services\StudentRegistrationService;
use App\Modules\Modul1\Features\Titles\Services\TitleProposalService;
use App\Modules\Modul1\Features\Titles\Services\TopicService;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Jalan pintas uji alur Modul 1 (hanya APP_ENV=local):
 *   php artisan db:seed --class=UjiAlurModul1Seeder
 *
 * Membuat mahasiswa "Mahasiswa Uji" (11S26100, kata sandi: password) lalu menjalankan alur lewat layanan aplikasi
 * yang sama dengan antarmuka: pendaftaran → Layak → kelompok → topik dosen + proposal → diambil dosen →
 * pembimbing ditetapkan & dipublikasikan → 1 jadwal bimbingan dikonfirmasi → MoM disetujui Pembimbing Utama.
 * Lanjutkan uji coba dari LA mingguan, formulir bimbingan, dokumen, similarity, dan kesiapan maju.
 *
 * Membutuhkan akun bawaan DatabaseSeeder: baaf.fite, koordinator.if, rina.siregar (atau rosni.panjaitan), andreas.hutabarat.
 */
class UjiAlurModul1Seeder extends Seeder
{
    private const NIM = '11S26100';

    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('UjiAlurModul1Seeder hanya untuk APP_ENV=local. Dilewati.');

            return;
        }
        if (User::query()->where('username', self::NIM)->exists()) {
            $this->command?->warn('Akun '.self::NIM.' sudah ada. Pakai akun itu, atau kosongkan database lalu jalankan db:seed dan seeder ini lagi.');

            return;
        }

        $akun = fn (string $u) => User::query()->where('username', $u)->first()
            ?? throw new \RuntimeException("Akun bawaan {$u} tidak ditemukan. Jalankan php artisan db:seed lebih dulu.");
        [$baaf, $koor, $p1, $p2] = [$akun('baaf.fite'), $akun('koordinator.if'), (User::query()->where('username', 'rosni.panjaitan')->first() ?? $akun('rina.siregar')), $akun('andreas.hutabarat')];
        $prodi = (int) $koor->study_program_id;
        $gate = app(GroupAccessGate::class);

        // 1. BAAF membuat akun mahasiswa; kata sandi dibuat "password" agar mudah dipakai saat uji coba.
        app(UserAccountService::class)->create(['role' => 'mahasiswa', 'username' => self::NIM, 'name' => 'Mahasiswa Uji',
            'study_program_id' => $prodi, 'class' => '13IF1'], $baaf);
        $mhs = User::query()->where('username', self::NIM)->firstOrFail();
        $mhs->forceFill(['password' => 'password', 'must_change_password' => false])->save();
        $this->langkah('Akun Mahasiswa Uji dibuat');

        // 2. Pendaftaran TA (nilai + bukti) lalu diverifikasi Koordinator: Layak.
        $reg = app(StudentRegistrationService::class);
        $r = $reg->create($mhs);
        foreach ($r->items()->with('requirement')->get() as $item) {
            $req = $item->requirement;
            $alt = $req->alternatives ? (is_string($req->alternatives) ? json_decode($req->alternatives, true) : $req->alternatives) : null;
            $nama = mb_strtolower((string) $req->name);
            [$nilai, $pilihan] = match (true) {
                $alt !== null && $alt !== [] => ['520', (string) ($alt[0]['name'] ?? 'TOEFL ITP')],
                str_contains($nama, 'perilaku') => ['A', null],
                str_contains($nama, 'ipk') => ['3,25', null],
                default => ['120', null],
            };
            $reg->attachEvidence($r, $mhs, (int) $req->id, $this->pdf('Bukti '.$req->name), $nilai, $pilihan);
        }
        $r = $reg->submit($r->refresh(), $mhs);
        app(RegistrationVerificationService::class)->verify($r, $koor, 'eligible',
            $r->items()->get()->map(fn ($i) => ['eligibility_requirement_id' => $i->eligibility_requirement_id, 'check_result' => 'met'])->all(), null);
        $this->langkah('Pendaftaran diajukan dan diverifikasi: Layak');

        // 3. Koordinator membentuk kelompok.
        $nomor = Group::query()->where('study_program_id', $prodi)->count() + 1;
        $group = app(GroupService::class)->create($koor, $prodi, 'TAIF-'.$nomor, [$mhs->id]);
        $this->langkah("Kelompok {$group->name} dibentuk");

        // 4. Dosen menawarkan topik, Koordinator memverifikasi, mahasiswa mengambilnya dengan proposal, dosen mengambil usulan.
        $topics = app(TopicService::class);
        $topic = $topics->save($p1, ['title' => 'Sistem Deteksi Plagiarisme Kode Program Mahasiswa Berbasis Abstract Syntax Tree',
            'field' => 'Rekayasa Perangkat Lunak',
            'description' => 'Mendeteksi kemiripan kode tugas pemrograman mahasiswa dengan membandingkan struktur Abstract Syntax Tree.']);
        $topics->verify($koor, $topic);
        $titles = app(TitleProposalService::class);
        $proposal = $titles->submit($gate->summary($group->id), $mhs, ['title' => $topic->title, 'field' => $topic->field,
            'description' => 'Kelompok mengambil topik dosen dan akan membangun prototipe pendeteksi berbasis AST untuk tugas Python dan Java.'],
            $this->pdf('Proposal TA Mahasiswa Uji'), $topic->id);
        $proposal = $titles->claim($proposal, $p1);
        $this->langkah('Topik dosen diambil kelompok (proposal PDF), usulan diambil '.$p1->name);

        // 5. Koordinator menetapkan Pembimbing 1 & 2 lalu memublikasikan.
        $titles->approveSupervisor($proposal, $koor, $p2->id);
        app(SupervisorAssignmentService::class)->publishMany($prodi, [$group->id]);
        $this->langkah('Pembimbing ditetapkan dan dipublikasikan (P1 '.$p1->name.', P2 '.$p2->name.')');

        // 6. Bimbingan pertama: jadwal diajukan, dikonfirmasi P1, sesi dianggap sudah berlangsung, MoM disetujui.
        $summary = $gate->summary($group->id);
        $sebagaiMhs = RoomActor::of($gate, $summary, $mhs);
        $sebagaiP1 = RoomActor::of($gate, $summary, $p1);
        $jadwal = app(ScheduleService::class)->propose($sebagaiMhs, [
            'lecturer_id' => $p1->id, 'scheduled_at' => CarbonImmutable::now('Asia/Jakarta')->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'),
            'mode' => 'offline', 'location_or_link' => 'Ruang Dosen GD 5 lt. 2', 'agenda' => 'Diskusi ruang lingkup dan rencana metode',
        ]);
        app(ScheduleService::class)->confirm($sebagaiP1, $jadwal);
        $mulai = CarbonImmutable::now('Asia/Jakarta')->subHours(2)->startOfHour();
        DB::table('guidance_schedules')->where('id', $jadwal->id)->update(['scheduled_at' => $mulai->utc()]); // simulasi: sesi sudah lewat
        $moms = app(MeetingMinuteService::class);
        $mom = $moms->submit($sebagaiMhs, [
            'guidance_schedule_id' => $jadwal->id, 'meeting_date' => $mulai->toDateString(), 'start_time' => $mulai->format('H:i'),
            'end_time' => $mulai->addHour()->format('H:i'), 'place_mode' => 'Luring · Ruang Dosen GD 5 lt. 2',
            'attendances' => [$mhs->id => 'present'], 'lecturers' => [(string) $p1->id], 'actions' => ['Susun bab 1', 'Kumpulkan dataset kode tugas'],
        ], $this->pdf('MoM Bimbingan 1'));
        $moms->approve($sebagaiP1, $mom);
        $this->langkah('Bimbingan ke-1: jadwal dikonfirmasi, MoM '.$mom->code().' disetujui');

        $this->command?->newLine();
        $this->command?->info('Siap. Login mahasiswa: '.self::NIM.' / password - ruang kelompok: /kelompok/'.$group->id);
        $this->command?->line('Lanjutkan dari: Kelompok TA > Laporan Kegiatan (LA) > Unggah LA.');
    }

    private function langkah(string $teks): void
    {
        $this->command?->line('  - '.$teks);
    }

    /** PDF kecil yang valid untuk bukti/proposal/MoM. */
    private function pdf(string $judul): UploadedFile
    {
        $isi = 'BT /F1 16 Tf 72 720 Td ('.preg_replace('/[()\\\\]/', '', $judul).') Tj ET';
        $objek = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($isi)." >>\nstream\n{$isi}\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        $pdf = "%PDF-1.4\n";
        $posisi = [];
        foreach ($objek as $i => $o) {
            $posisi[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$o}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref
0 '.(count($objek) + 1)."\n0000000000 65535 f \n";
        foreach ($posisi as $p) {
            $pdf .= sprintf("%010d 00000 n \n", $p);
        }
        $pdf .= 'trailer
<< /Size '.(count($objek) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        $path = tempnam(sys_get_temp_dir(), 'uji').'.pdf';
        file_put_contents($path, $pdf);

        return new UploadedFile($path, str_replace(' ', '_', $judul).'.pdf', 'application/pdf', null, true);
    }
}
