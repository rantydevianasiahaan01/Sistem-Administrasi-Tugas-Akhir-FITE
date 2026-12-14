{{--
    Tabel checklist syarat + bukti (Figma K-01b / M02 "Hasil cek per syarat"; HTML v6 ChecklistTable).
    $items  = item dari RegistrationPresenter
    $mode   = 'result' (badge hasil cek) | 'verify' (pilihan Memenuhi / Tidak Memenuhi, wire:model results.<id>) | 'none'
    $results (mode verify) = pilihan saat ini dari komponen Livewire
--}}
@php
    $mode ??= 'result';
    $results ??= [];
    $minimum = function (array $i): string {
        $alts = $i['alternatives'] ?? [];
        if (! empty($alts)) {
            return collect($alts)->map(fn ($a) => trim(($a['name'] ?? '').' '.($a['min_value'] ?? '')))->filter()->implode(' / ');
        }
        if (($i['min_value'] ?? null) === null || $i['min_value'] === '') {
            return '—';
        }

        return $i['min_value'].(str_contains(mb_strtolower((string) $i['name']), 'sks') ? ' sks' : '');
    };
@endphp
<div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
    <table class="w-full min-w-[680px] text-sm">
        <thead class="bg-fite-subtle text-left text-xs text-fite-text-secondary">
            <tr>
                <th class="p-4 font-medium">Syarat</th>
                <th class="p-4 font-medium">Minimum</th>
                <th class="p-4 font-medium">Isian</th>
                <th class="p-4 font-medium">Bukti</th>
                @if ($mode !== 'none')<th class="p-4 font-medium">Hasil cek</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $i)
                @php($rid = $i['eligibility_requirement_id'])
                <tr wire:key="ck-{{ $i['id'] }}" @class(['border-t border-fite-divider align-middle', 'bg-[#FFF1F2]/60' => $mode === 'result' && $i['needs_fix']])>
                    <td class="p-4 font-medium text-fite-text">{{ $i['name'] }}</td>
                    <td class="p-4 text-fite-text-secondary">{{ $minimum($i) }}</td>
                    <td class="p-4 text-fite-text">
                        @if ($i['selected_alternative'])<span class="block text-xs text-fite-text-secondary">{{ $i['selected_alternative'] }}</span>@endif
                        {{ $i['value'] ?? '—' }}
                    </td>
                    <td class="p-4">
                        @if ($i['proof'])
                            <p class="break-all text-[13px] font-medium text-fite-text">{{ $i['proof']['original_name'] ?? 'Bukti' }}</p>
                            <div class="-ms-1.5 mt-0.5">
                                <livewire:modul1-files::file-link :file-id="$i['proof']['file_id']" variant="tautan" wire:key="fl-{{ $i['proof']['file_id'] }}" />
                            </div>
                        @else
                            <span class="text-fite-text-secondary">—</span>
                        @endif
                    </td>
                    @if ($mode === 'verify')
                        <td class="p-4">
                            <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Hasil cek {{ $i['name'] }}">
                                @foreach (['met' => 'Memenuhi', 'not_met' => 'Tidak Memenuhi'] as $val => $lbl)
                                    @php($on = ($results[$rid] ?? null) === $val)
                                    <label @class([
                                        'inline-flex cursor-pointer items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold transition-colors has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-fite-primary',
                                        'border-[#016630] bg-[#F0FDF4] text-[#016630]' => $on && $val === 'met',
                                        'border-[#9F0712] bg-[#FEF2F2] text-[#9F0712]' => $on && $val === 'not_met',
                                        'border-fite-border bg-white text-fite-text-secondary hover:border-fite-input' => ! $on,
                                    ])>
                                        <input type="radio" class="sr-only" name="hasil-{{ $rid }}" value="{{ $val }}" wire:model.live="results.{{ $rid }}">{{ $lbl }}
                                    </label>
                                @endforeach
                            </div>
                        </td>
                    @elseif ($mode === 'result')
                        <td class="p-4"><x-ui.badge-status :status="$i['check_result'] ?? 'unchecked'" dot /></td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
