{{--
    Koordinator TA · Validasi Dokumen (Figma K10). 12 Des 2026: keputusan diambil langsung di halaman ini (sebelumnya hanya
    hitungan per kelompok dengan tautan ke ruang kelompok); jumlah menunggu tampil di tab. LA MoM dihapus dari alur; tab
    Dokumen asesmen hanya muncul bila ada dokumen bertanda "divalidasi Koordinator TA" (Pengaturan dokumen wajib) yang menunggu.
--}}
@php
    $tabs = [
        'turnitin' => ['Turnitin & GenAI', $total['turnitin']],
        'formulir' => ['Formulir bimbingan', $total['formulir']],
    ] + ($total['asesmen'] > 0 ? ['asesmen' => ['Dokumen asesmen', $total['asesmen']]] : []);
    $aktif = array_key_exists($tab, $tabs) ? $tab : 'turnitin';
@endphp
<div class="space-y-6">
    <x-ui.page-header title="Validasi Dokumen" description="Hasil Turnitin & GenAI dan formulir bimbingan yang menunggu validasi Anda." />

    <nav class="flex gap-1 overflow-x-auto overflow-y-hidden border-b border-fite-border" role="tablist" aria-label="Jenis validasi">
        @foreach ($tabs as $kunci => [$label, $jumlah])
            <button type="button" role="tab" aria-selected="{{ $aktif === $kunci ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $kunci }}')"
                @class([
                    '-mb-px flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm transition focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'border-fite-primary font-semibold text-fite-primary' => $aktif === $kunci,
                    'border-transparent text-fite-text-secondary hover:text-fite-text' => $aktif !== $kunci,
                ])>
                {{ $label }}
                <span @class([
                    'inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-none tabular-nums',
                    'bg-[#DC2626] text-white' => $jumlah > 0,
                    'bg-fite-subtle text-fite-text-secondary' => $jumlah === 0,
                ])>{{ $jumlah }}</span>
            </button>
        @endforeach
    </nav>

    @if ($aktif === 'formulir')
        <livewire:modul1-guidance::form-validation-queue key="q-formulir" />
    @elseif ($aktif === 'asesmen')
        <livewire:modul1-documents::la-mom-validation-queue key="q-asesmen" />
    @else
        <livewire:modul1-documents::similarity-validation-queue key="q-turnitin" />
    @endif
</div>
