{{-- F08.10: tautan rapat dan rekaman satu sidang daring bagi pihak terkait. Belum ada frame Figma; mengikuti gaya kartu Ruang Ujian. --}}
<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold text-fite-text">Sidang Daring</h1>
        <p class="mt-1 text-sm text-fite-text-secondary">Tautan Zoom dan rekaman sidang yang dikelola BAAF.</p>
    </div>

    <x-ui.card class="p-6">
        <h2 class="text-lg font-semibold leading-7 text-fite-text">{{ $jadwal['stageName'] }} · {{ $jadwal['groupCode'] }}</h2>
        <p class="mt-0.5 text-xs text-fite-text-secondary">{{ $jadwal['when'] }}{{ $jadwal['room'] ? ' · '.$jadwal['room'] : '' }}</p>

        <div class="mt-4 border-t border-fite-border pt-4">
            @if ($jadwal['isOnline'])
                @include('modul2-assessment::livewire.partials.tautan-daring', ['daring' => $jadwal])
            @else
                <p class="text-sm text-fite-text-secondary">Sidang ini tidak dilaksanakan daring, sehingga tidak ada tautan Zoom maupun rekaman.</p>
            @endif
        </div>
    </x-ui.card>
</div>
