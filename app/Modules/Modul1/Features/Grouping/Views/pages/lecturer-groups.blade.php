{{-- /anak-bimbingan (FR-M03-12) dan /anak-penguji (FR-M03-13, baca saja). $groups dari LecturerGroupsService. --}}
<x-layouts::app :title="$title">
    <div class="mx-auto w-full max-w-[1120px] space-y-6">
        <x-ui.page-header :title="$title" :description="$description" />

        @if ($groups === [])
            <x-ui.empty-state icon="users" :title="$empty" />
        @else
            <div class="grid gap-4 md:grid-cols-2">
                {{-- 13 Des 2026: kelompok yang perlu tindakan tampil paling atas dan bingkainya merah. --}}
                @foreach (collect($groups)->sortByDesc(fn ($g) => ($tindakan ?? [])[$g['id']] ?? 0)->values() as $g)
                    @php($perlu = ($tindakan ?? [])[$g['id']] ?? 0)
                    <article @class(['flex flex-col gap-3 rounded-xl border bg-white p-5', 'border-[#FCA5A5] ring-1 ring-[#FCA5A5]' => $perlu > 0, 'border-fite-border' => $perlu === 0])>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-semibold text-fite-text">{{ $g['name'] }}</h2>
                            <span class="text-xs text-fite-text-secondary">{{ $g['official_code'] }} · {{ $g['period']['name'] }}</span>
                            @foreach ($g['my_role_labels'] as $label)
                                <x-ui.badge-status status="diproses">{{ $label }}</x-ui.badge-status>
                            @endforeach
                            @if ($perlu > 0)
                                <span class="ms-auto inline-flex items-center gap-1 rounded-full bg-[#DC2626] px-2 py-0.5 text-[11px] font-semibold text-white">{{ $perlu }} perlu tindakan</span>
                            @endif
                        </div>
                        <p class="text-sm text-fite-text">{{ $g['current_title'] ?? 'Judul belum ditetapkan' }}</p>
                        <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                            <dt class="text-fite-text-secondary">Anggota</dt>
                            <dd>{{ collect($g['members'])->map(fn ($m) => $m['name'].' ('.$m['username'].')')->implode(', ') ?: '—' }}</dd>
                            <dt class="text-fite-text-secondary">Dosen</dt>
                            <dd>{{ collect($g['lecturers'])->map(fn ($l) => $l['role_label'].': '.$l['name'])->implode(' · ') }}</dd>
                            <dt class="text-fite-text-secondary">Status</dt>
                            <dd>{{ $g['status'] }}</dd>
                        </dl>
                        @if ($g['workspace_url'])
                            <div class="mt-auto">
                                <x-ui.button size="sm" variant="secondary" href="{{ $g['workspace_url'] }}">Buka ruang kelompok</x-ui.button>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts::app>
