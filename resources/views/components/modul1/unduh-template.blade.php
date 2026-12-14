{{--
    Tautan unduh template form di dekat tempat unggahnya (masukan 8 Des 2026: mahasiswa mengunduh template,
    mengisinya di komputer masing-masing, lalu mengunggahnya kembali). Template prodi bila Koordinator sudah
    mengunggahnya, selain itu template bawaan sistem (FormTemplateDownloadController).

    <x-modul1.unduh-template jenis="mom" :group-id="$group->id" />
    <x-modul1.unduh-template jenis="la" bawaan />
    <x-modul1.unduh-template jenis="spm_sempro" :group-id="$id" catatan="Diisi Dosen Pembimbing." />
--}}
@props(['jenis', 'groupId' => null, 'bawaan' => false, 'catatan' => null])

@php
    $label = \App\Modules\Modul1\Features\Configuration\Models\FormTemplate::TYPES[$jenis] ?? $jenis;
    $url = route('m1.form-templates.unduh', array_filter(['jenis' => $jenis, 'kelompok' => $groupId, 'bawaan' => $bawaan ? 1 : null]));
@endphp

<div {{ $attributes->class('flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border border-fite-border bg-fite-bg px-3 py-2') }}>
    <flux:icon.document-arrow-down class="size-5 shrink-0 text-fite-primary" />
    <a href="{{ $url }}" download data-reload class="text-sm font-semibold text-fite-primary hover:underline focus-visible:outline-2 focus-visible:outline-fite-primary">
        Unduh template {{ $label }} (.docx)
    </a>
    @if ($catatan)
        <span class="text-xs text-fite-text-secondary">{{ $catatan }}</span>
    @elseif (! $bawaan)
        <span class="text-xs text-fite-text-secondary">Isi di komputer Anda, simpan sebagai PDF/DOCX, lalu unggah di sini.</span>
    @endif
</div>
