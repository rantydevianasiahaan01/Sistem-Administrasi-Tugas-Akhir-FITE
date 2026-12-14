{{-- F08.10: tautan Zoom (dari penjadwalan, F07.2) dan rekaman satu sidang (hanya tampilan). Variabel: $daring (hasil OnlineSessionWorkspace::find). --}}
<dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[150px_1fr]">
    <dt class="text-fite-text-secondary">Tautan Zoom</dt>
    <dd class="min-w-0">
        <a href="{{ $daring['meetingUrl'] }}" target="_blank" rel="noopener noreferrer" class="break-all font-semibold text-fite-primary hover:underline">{{ $daring['meetingUrl'] }}</a>
        <span class="sr-only">(membuka tab baru)</span>
    </dd>
    <dt class="text-fite-text-secondary">Rekaman</dt>
    <dd class="min-w-0">
        @if ($daring['recordingUrl'])
            <a href="{{ $daring['recordingUrl'] }}" target="_blank" rel="noopener noreferrer" class="break-all font-semibold text-fite-primary hover:underline">{{ $daring['recordingUrl'] }}</a>
            <span class="sr-only">(membuka tab baru)</span>
        @else
            <span class="text-fite-text-secondary">{{ $daring['examHeld'] ? 'Belum tersedia' : 'Tersedia setelah sidang dilaksanakan' }}</span>
        @endif
    </dd>
</dl>
@if ($daring['updatedAt'])
    <p class="mt-3 text-xs text-fite-text-secondary">Rekaman diperbarui BAAF{{ $daring['updatedBy'] ? " ({$daring['updatedBy']})" : '' }} · {{ str_replace(', ', ' · ', \App\Shared\Support\TanggalWib::tanggalWaktu($daring['updatedAt'])) }}</p>
@endif
