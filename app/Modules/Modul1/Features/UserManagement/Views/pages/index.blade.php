{{--
    /kelola/akun (FR-M00-03). Figma: 04 · BAAF FITE › B02 · BAAF · Kelola Akun.
    Tiga tab: Daftar akun, Pemegang akun Koordinator, Impor akun dari Excel (?tab=akun|pemegang|impor).
--}}
@php
    $tabs = [
        'akun' => 'Daftar akun',
        'pemegang' => 'Pemegang akun Koordinator',
        'impor' => 'Impor akun dari Excel',
    ];
    $tab = array_key_exists((string) request('tab'), $tabs) ? (string) request('tab') : 'akun';
@endphp

<x-layouts::app :title="__('Kelola Akun')">
    <div class="mx-auto w-full max-w-[1120px]">
        <x-ui.page-header title="Kelola Akun" description="Tambah, ubah, nonaktifkan akun, dan reset kata sandi." />

        <nav class="mb-6 flex gap-1 overflow-x-auto border-b border-fite-border" aria-label="Bagian Kelola Akun">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('m1.akun.index', $key === 'akun' ? [] : ['tab' => $key]) }}"
                   @if ($tab === $key) aria-current="page" @endif
                   @class([
                       '-mb-px whitespace-nowrap border-b-2 px-3 py-2.5 text-sm transition-colors',
                       'border-fite-primary font-semibold text-fite-primary' => $tab === $key,
                       'border-transparent text-fite-text-secondary hover:text-fite-text' => $tab !== $key,
                   ])>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($tab === 'pemegang')
            <livewire:modul1-user-management::coordinator-holders />
        @elseif ($tab === 'impor')
            <livewire:modul1-user-management::import-accounts />
        @else
            <livewire:modul1-user-management::accounts />
        @endif
    </div>
</x-layouts::app>
