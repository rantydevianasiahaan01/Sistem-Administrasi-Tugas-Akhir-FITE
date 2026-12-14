{{--
    Isian umpan balik Koordinator TA (HTML v6 fbFields): jenis + isi; opsional saat validasi, wajib untuk umpan balik tambahan.
    12 Des 2026: bahasa formal ("umpan balik"); saat opsional dipisah garis dari isi kotak di atasnya.
--}}
<div @class(['space-y-3', 'mt-5 border-t border-fite-divider pt-4' => ! $wajib])>
    @unless ($wajib)
        <p class="text-sm font-semibold text-fite-text">Umpan balik <span class="font-normal text-fite-text-secondary">(opsional)</span></p>
    @endunless
    <flux:select wire:model="fbTipe" label="Jenis">
        <flux:select.option value="">{{ $wajib ? 'Pilih jenis' : 'Tanpa umpan balik' }}</flux:select.option>
        @foreach (\App\Modules\Modul1\Features\Guidance\Models\MomFeedback::TYPES as $k => $v)
            <flux:select.option value="{{ $k }}">{{ $v }}</flux:select.option>
        @endforeach
    </flux:select>
    @error('fbTipe')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
    <flux:textarea wire:model="fbIsi" label="Isi" rows="3" placeholder="Contoh: Tetapkan target tanggal untuk setiap rencana tindak lanjut." />
    @error('fbIsi')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
    <p class="text-xs text-fite-text-secondary">Dapat dilihat oleh anggota kelompok dan pembimbing.</p>
</div>
