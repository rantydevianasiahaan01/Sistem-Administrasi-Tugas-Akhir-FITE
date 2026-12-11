{{-- Isian feedback Koordinator TA (HTML v6 fbFields): tipe + isi; opsional saat validasi, wajib untuk feedback tambahan. --}}
<div class="mt-3 space-y-3">
    <flux:select wire:model="fbTipe" :label="'Tipe feedback'.($wajib ? '' : ' (opsional)')">
        <flux:select.option value="">{{ $wajib ? 'Pilih tipe' : 'Tanpa feedback' }}</flux:select.option>
        @foreach (\App\Modules\Modul1\Features\Guidance\Models\MomFeedback::TYPES as $k => $v)
            <flux:select.option value="{{ $k }}">{{ $v }}</flux:select.option>
        @endforeach
    </flux:select>
    @error('fbTipe')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
    <flux:textarea wire:model="fbIsi" label="Isi feedback" rows="3" placeholder="mis. Rencana tindak lanjut perlu target tanggal yang jelas." />
    @error('fbIsi')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
    <p class="text-xs text-fite-text-secondary">Feedback terlihat oleh anggota kelompok dan pembimbing. Tidak ada fitur balasan.</p>
</div>
