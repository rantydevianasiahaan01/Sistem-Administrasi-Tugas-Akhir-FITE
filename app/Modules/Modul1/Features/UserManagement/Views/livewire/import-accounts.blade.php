{{-- Tab Impor akun dari Excel (FR-M00-03 AC1, AC2, AC5). --}}
<div class="space-y-6" @if ($pending) wire:poll.5s @endif>
    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif

    <section class="rounded-xl border border-fite-border bg-white p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <flux:heading size="lg">Impor akun Mahasiswa dan Dosen</flux:heading>
                <flux:text>
                    Kolom: Username, Nama, Peran, Kode Prodi, Kelas (opsional). Tanpa email.
                    Akun Koordinator TA dan BAAF tidak dibuat lewat impor.
                </flux:text>
            </div>
            <x-ui.button variant="secondary" icon="arrow-down-tray" href="{{ route('m1.akun.import-template') }}">Unduh template</x-ui.button>
        </div>

        <form wire:submit="upload" class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1 space-y-1">
                <label for="impor-berkas" class="text-sm font-medium text-fite-text">Berkas (.xlsx atau .csv, maks. 5 MB)</label>
                <input id="impor-berkas" type="file" wire:model="file" accept=".xlsx,.csv"
                    class="block w-full rounded-lg border border-fite-border bg-white text-sm text-fite-text file:me-3 file:border-0 file:bg-fite-tint file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-fite-primary" />
                @error('file') <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
                <p wire:loading wire:target="file" class="text-sm text-fite-text-secondary">Mengunggah…</p>
            </div>
            <x-ui.button type="submit" icon="arrow-up-tray" wire:loading.attr="disabled" wire:target="file,upload">Impor</x-ui.button>
        </form>
    </section>

    <x-ui.table
        :headers="['Berkas', 'Diunggah', 'Baris', 'Berhasil', 'Gagal', 'Status', 'Kata sandi awal']"
        :empty="$imports->isEmpty()"
        empty-title="Belum ada impor"
        empty-description="Riwayat impor Anda akan muncul di sini."
    >
        @foreach ($imports as $i)
            <tr wire:key="import-{{ $i->id }}">
                <td class="font-medium">{{ $i->file_name }}</td>
                <td class="whitespace-nowrap text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::tanggalWaktu($i->created_at) }}</td>
                <td>{{ $i->total_rows ?? '—' }}</td>
                <td>{{ $i->success_count ?? '—' }}</td>
                <td>
                    @if (($i->failed_count ?? 0) > 0 || ($i->status === 'failed' && $i->failed_rows))
                        <details>
                            <summary class="cursor-pointer text-fite-danger">{{ $i->failed_count ?: 'Lihat' }}</summary>
                            <ul class="mt-2 space-y-1 text-xs text-fite-text-secondary">
                                @foreach ($i->failed_rows ?? [] as $f)
                                    <li>Baris {{ $f['row'] ?? '?' }}: {{ implode(' ', $f['reasons'] ?? []) }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @else
                        {{ $i->failed_count ?? '—' }}
                    @endif
                </td>
                <td>
                    @switch($i->status)
                        @case('done') <x-ui.badge-status status="aktif">Selesai</x-ui.badge-status> @break
                        @case('failed') <x-ui.badge-status status="ditolak">Gagal</x-ui.badge-status> @break
                        @default <x-ui.badge-status status="diproses" />
                    @endswitch
                </td>
                <td>
                    @if ($i->status === 'done' && ($i->success_count ?? 0) > 0)
                        @if ($i->credentials_downloaded_at === null)
                            <x-ui.button size="sm" variant="secondary" href="{{ route('m1.akun.import-credentials', $i->id) }}">Unduh (sekali)</x-ui.button>
                        @else
                            <span class="text-xs text-fite-text-secondary">Sudah diunduh {{ \App\Shared\Support\TanggalWib::tanggalWaktu($i->credentials_downloaded_at) }}</span>
                        @endif
                    @else
                        —
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</div>
