{{-- Kartu isian tahap (tambah/ubah) di Tahapan TA. --}}
<form wire:key="form-{{ $kunci }}" wire:submit="simpanTahap" class="flex flex-col gap-3 rounded-xl border-2 border-fite-primary bg-white p-4 shadow-fite-card">
    <h3 class="text-[15px] font-semibold text-fite-heading">{{ $judulForm }}</h3>
    <flux:input wire:model="form.name" label="Nama tahap" placeholder="mis. Konfirmasi topik akhir" />
    <flux:input wire:model="form.syarat" label="Syarat dimulai" placeholder="mis. Pembimbing ditetapkan" />
    @error('form.syarat')<p class="-mt-2 text-xs text-fite-danger">{{ $message }}</p>@enderror
    <flux:select wire:model.live="form.mode" label="Mode">
        <flux:select.option value="approval_chain">Rantai approval</flux:select.option>
        <flux:select.option value="timeline_only">Cukup timeline</flux:select.option>
    </flux:select>
    @if (($form['mode'] ?? '') === 'approval_chain')
        <flux:select wire:model="form.rantai" label="Rantai approval">
            @foreach ($pilihanRantai as $v => $l)<flux:select.option value="{{ $v }}">{{ $l }}</flux:select.option>@endforeach
        </flux:select>
    @endif
    <fieldset>
        <legend class="text-sm font-medium text-fite-text">Timeline</legend>
        <div class="mt-1.5 grid grid-cols-2 gap-3">
            <flux:input type="date" wire:model="form.buka" label="Buka" />
            <flux:input type="date" wire:model="form.tutup" label="Tutup" />
            <flux:input type="date" wire:model="form.tambahan_buka" label="Buka tambahan" />
            <flux:input type="date" wire:model="form.tambahan_tutup" label="Tutup tambahan" />
        </div>
        <p class="mt-1 text-xs text-fite-text-secondary">Kosongkan bila belum dijadwalkan. Jendela tambahan opsional dan dimulai setelah jendela utama ditutup.</p>
    </fieldset>
    <div class="mt-1 flex justify-end gap-2 border-t border-fite-divider pt-3">
        <x-ui.button type="button" size="sm" variant="secondary" wire:click="batalForm">Batal</x-ui.button>
        <x-ui.button type="submit" size="sm" wire:loading.attr="disabled" wire:target="simpanTahap">Simpan</x-ui.button>
    </div>
</form>
