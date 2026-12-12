{{--
    Riwayat pengajuan & keputusan (FR-M02-04 AC2; Figma K-01b / M02 "Riwayat keputusan"): terbaru di atas,
    titik biru = kejadian terakhir. $history = ta_registrations.decision_history,
    $studentName (opsional) = nama mahasiswa, $itemNames (opsional) = [eligibility_requirement_id => nama syarat].
--}}
@php
    $studentName ??= null;
    $itemNames ??= [];
    $events = ['submitted' => 'Pendaftaran diajukan', 'resubmitted' => 'Diajukan ulang setelah perbaikan', 'decided' => 'Keputusan Koordinator TA'];
    $list = array_values(array_filter(array_reverse($history ?? []), fn ($h) => isset($events[$h['event'] ?? ''])));
@endphp
@if ($list !== [])
    <ol class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
        @foreach ($list as $i => $h)
            @php
                $decided = ($h['event'] ?? null) === 'decided';
                $flagged = $decided ? collect($h['items'] ?? [])->where('needs_fix', true)->map(fn ($x) => $itemNames[$x['eligibility_requirement_id']] ?? null)->filter()->values()->all() : [];
                $by = $decided ? ($h['decided_by_name'] ?? 'Koordinator TA') : $studentName;
            @endphp
            <li @class(['relative ps-8', 'pb-6' => ! $loop->last])>
                <span @class(['absolute start-0 top-0.5 size-4 rounded-full border-2', 'border-fite-primary bg-fite-primary' => $i === 0, 'border-[#9AA3AF] bg-white' => $i > 0])></span>
                @unless ($loop->last)<span class="absolute start-[7px] top-5 bottom-0 w-px bg-fite-divider"></span>@endunless
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-fite-text">{{ $events[$h['event']] }}</span>
                    <x-ui.badge-status :status="$decided ? ($h['decision'] ?? 'pending') : 'pending'" dot />
                </div>
                <p class="mt-1 text-xs text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::singkat($h['at'] ?? null) }}@if ($by) · oleh {{ $by }}@endif</p>
                @if (! empty($h['reason']))
                    <div class="mt-2 rounded-lg bg-fite-subtle p-3 text-sm text-fite-text">
                        {{ $h['reason'] }}
                        @if ($flagged !== [])
                            <p class="mt-1 text-xs text-fite-text-secondary">Item ditandai: {{ implode(', ', $flagged) }}</p>
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ol>
    <p class="mt-2 text-xs text-fite-text-secondary">Riwayat bersifat tetap (hanya bertambah) dan tidak dapat diubah.</p>
@endif
