{{-- Riwayat pengajuan dan keputusan (FR-M02-04 AC2). $history = ta_registrations.decision_history --}}
@php
    $events = ['created' => 'Draf dibuat', 'submitted' => 'Diajukan', 'resubmitted' => 'Diajukan ulang', 'decided' => 'Diputuskan'];
    $decisions = ['eligible' => 'Layak', 'needs_fix' => 'Perlu perbaikan', 'ineligible' => 'Tidak layak'];
@endphp
<section class="rounded-xl border border-fite-border bg-white p-5">
    <h2 class="text-base font-semibold text-fite-text">Riwayat</h2>
    <ol class="mt-3 space-y-3 border-s border-fite-border ps-4">
        @foreach (array_reverse($history) as $h)
            <li class="text-sm">
                <p class="font-medium text-fite-text">
                    {{ $events[$h['event'] ?? ''] ?? ($h['event'] ?? '-') }}
                    @if (($h['event'] ?? null) === 'decided')
                        : {{ $decisions[$h['decision'] ?? ''] ?? '' }}
                    @endif
                </p>
                <p class="text-xs text-fite-text-secondary">
                    {{ \App\Shared\Support\TanggalWib::tanggalWaktu($h['at'] ?? null) }}
                    @if (! empty($h['decided_by_name'])) · {{ $h['decided_by_name'] }} @endif
                </p>
                @if (! empty($h['reason']))
                    <p class="mt-1 text-fite-text">Alasan: {{ $h['reason'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</section>
