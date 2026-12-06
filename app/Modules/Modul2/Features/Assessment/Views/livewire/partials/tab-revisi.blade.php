{{-- F09.1: ringkasan revisi pada Ruang Ujian. Belum ada frame Figma khusus tab ini; memakai gaya kartu Ruang Ujian. Memakai variabel halaman induk. --}}
@php
    $statusRevisi = match ($revisiInfo['status'] ?? null) {
        'completed' => ['Selesai', 'bg-[#F0FDF4] text-[#166534]'],
        'returned' => ['Dikembalikan', 'bg-[#FEF2F2] text-[#991B1B]'],
        default => ['Sedang berjalan', 'bg-[#FFFBEB] text-[#92400E]'],
    };
@endphp

<section class="{{ $kartu }} p-6" aria-labelledby="judul-revisi">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h2 id="judul-revisi" class="text-lg font-semibold leading-7 text-fite-text">Revisi</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">Revisi dibuka otomatis setelah berita acara dikonfirmasi lengkap dengan hasil Lulus Dengan Perbaikan.</p>
        </div>
        @if ($revisiInfo)
            <span class="{{ $chip }} mt-2 {{ $statusRevisi[1] }}">{{ $statusRevisi[0] }}</span>
        @endif
    </div>

    @if ($revisiInfo)
        <dl class="mt-4 grid gap-4 border-t border-fite-border pt-4 sm:grid-cols-3">
            <div>
                <dt class="text-xs text-fite-text-secondary">Dibuka</dt>
                <dd class="mt-1 text-sm font-medium text-fite-text">{{ $waktu($revisiInfo['openedAt']) }}</dd>
            </div>
            <div>
                <dt class="text-xs text-fite-text-secondary">Tenggat revisi</dt>
                <dd class="mt-1 text-sm font-medium text-fite-text">{{ $revisiInfo['dueDate'] ? \App\Shared\Support\TanggalWib::tanggal($revisiInfo['dueDate']) : 'Belum ditetapkan Ketua Sidang' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-fite-text-secondary">Lembar masukan</dt>
                <dd class="mt-1 text-sm font-medium text-fite-text">{{ collect($feedbackSemua)->filter(fn ($baris) => $baris['record'])->count() }} lembar menjadi daftar revisi</dd>
            </div>
        </dl>
        <div class="mt-4">
            <a href="{{ route('m2.revisions.approvals', ['revisi' => $revisiInfo['id']]) }}" wire:navigate class="{{ $tombolGaris }} h-11 px-4 text-sm">Buka halaman persetujuan revisi</a>
        </div>
    @elseif ($decision)
        <div class="mt-4 rounded-lg border border-fite-border bg-[#F8FAFC] px-3.5 py-3 text-sm text-fite-text">
            Hasil sidang <strong class="font-semibold">{{ $decision->outcome->label() }}</strong> tidak membuka tahap revisi.
        </div>
    @else
        <div class="mt-4 rounded-xl bg-[#E8F1FC] px-6 py-5 text-[#004C99]">
            <p class="text-base font-semibold">Menunggu keputusan sidang</p>
            <p class="mt-1 text-sm">Tahap revisi dibuka setelah Pembimbing 2 dan kedua penguji mengonfirmasi berita acara.</p>
        </div>
    @endif
</section>
