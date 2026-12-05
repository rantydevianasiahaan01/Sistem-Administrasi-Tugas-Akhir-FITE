<div class="space-y-6">
    <a href="{{ route('m1.registrations.queue') }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-fite-primary hover:underline">
        <flux:icon.arrow-left variant="micro" class="size-4" /> Antrean verifikasi
    </a>

    <x-ui.page-header :title="'Pendaftaran '.($r['student']['name'] ?? '')" :description="($r['student']['username'] ?? '').' · '.($r['student']['class'] ?? '-').' · Diajukan '.\App\Shared\Support\TanggalWib::tanggalWaktu($r['submitted_at'])" />

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    <p class="text-sm">Status: <span class="font-medium">{{ $r['status_label'] }}</span>
        @if ($r['decision_reason']) · Alasan: {{ $r['decision_reason'] }} @endif
    </p>

    <x-ui.table :headers="['Syarat', 'Minimum', 'Isian', 'Bukti', 'Saran', 'Hasil cek', 'Perlu diganti']" :empty="$r['items'] === []" empty-title="Tidak ada syarat">
        @foreach ($r['items'] as $i)
            @php($rid = $i['eligibility_requirement_id'])
            <tr wire:key="v-{{ $i['id'] }}">
                <td class="font-medium">{{ $i['name'] }}</td>
                <td>{{ $i['min_value'] ?? '—' }}</td>
                <td>{{ $i['selected_alternative'] ? $i['selected_alternative'].': ' : '' }}{{ $i['value'] ?? '—' }}</td>
                <td>
                    @if ($i['proof'])
                        <livewire:modul1-files::file-link :file-id="$i['proof']['file_id']" label="Lihat" :preview="true" wire:key="vp-{{ $i['proof']['file_id'] }}" />
                    @else
                        <span class="text-fite-text-secondary">—</span>
                    @endif
                </td>
                <td>{{ ['met' => 'Terpenuhi', 'not_met' => 'Tidak terpenuhi'][$i['suggested_result']] ?? '—' }}</td>
                <td>
                    @if ($r['can_verify'])
                        <flux:select wire:model="results.{{ $rid }}" aria-label="Hasil cek {{ $i['name'] }}">
                            <flux:select.option value="met">Terpenuhi</flux:select.option>
                            <flux:select.option value="not_met">Tidak terpenuhi</flux:select.option>
                        </flux:select>
                    @else
                        {{ ['met' => 'Terpenuhi', 'not_met' => 'Tidak terpenuhi'][$i['check_result']] ?? '—' }}
                    @endif
                </td>
                <td>
                    @if ($r['can_verify'])
                        <flux:checkbox wire:model="flags.{{ $rid }}" aria-label="Tandai {{ $i['name'] }} perlu diganti" />
                    @else
                        {{ $i['needs_fix'] ? 'Ya' : '—' }}
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    @if ($r['can_verify'])
        <section class="space-y-4 rounded-xl border border-fite-border bg-white p-5">
            <h2 class="text-base font-semibold text-fite-text">Keputusan</h2>
            <flux:radio.group wire:model.live="decision">
                <flux:radio value="eligible" label="Layak" />
                <flux:radio value="needs_fix" label="Perlu perbaikan (tandai item yang harus diganti)" />
                <flux:radio value="ineligible" label="Tidak layak" />
            </flux:radio.group>
            @error('decision') <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
            @error('items') <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
            @if ($decision !== 'eligible')
                <flux:textarea wire:model="reason" label="Alasan (wajib)" rows="3" />
                @error('reason') <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
            @endif
            <x-ui.button wire:click="verify" wire:confirm="Simpan keputusan? Mahasiswa akan diberi notifikasi.">Simpan keputusan</x-ui.button>
        </section>
    @endif

    @if ($r['history'] !== [])
        @include('modul1-registration::partials.history', ['history' => $r['history']])
    @endif
</div>
