<?php

declare(strict_types=1);

// Kotak unggah berkas (masukan 8 Des 2026): batas yang ditampilkan dan diperiksa di peramban = batas dokumen atau
// batas server, mana yang lebih kecil; pesan gagal unggah tidak lagi menyebut nama properti ("uploads.2").

use App\Shared\Support\UkuranBerkas;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

it('membaca batas php.ini dan batas unggah Livewire', function () {
    expect(UkuranBerkas::iniByte('2M'))->toBe(2 * 1024 * 1024)
        ->and(UkuranBerkas::iniByte('512K'))->toBe(512 * 1024)
        ->and(UkuranBerkas::iniByte('1G'))->toBe(1024 ** 3)
        ->and(UkuranBerkas::iniByte('0'))->toBe(0)
        ->and(UkuranBerkas::batas(10 * 1024 * 1024))->toBe('10 MB')
        ->and(UkuranBerkas::batasServerByte())->toBeLessThanOrEqual(12288 * 1024); // aturan bawaan Livewire 12 MB
});

it('kotak unggah menampilkan jenis, batas efektif, dan kesalahan server', function () {
    view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag(['berkas' => 'Berkas wajib PDF.'])));
    $html = Blade::render('<x-ui.unggah-berkas model="berkas" accept=".pdf,.docx" :maks-mb="5" label="File LA" wajib />');

    expect($html)->toContain('wire:model="berkas"')->toContain('PDF/DOCX')->toContain('Pilih berkas')
        ->toContain('unggahBerkas(')->toContain('Berkas wajib PDF.')
        ->toContain('maks. '.UkuranBerkas::batas((int) min(5 * 1024 * 1024, UkuranBerkas::batasServerByte())));
});

it('pesan gagal unggah Livewire memakai kata "berkas", bukan nama properti', function () {
    // Livewire memvalidasi unggahan sementara sebagai files.0 (FileUploadController).
    $pesan = Validator::make(['files' => ['bukan-angka']], ['files.*' => 'integer'])->errors()->first();
    expect($pesan)->toStartWith('Berkas')->not->toContain('files')
        ->and(__('validation.uploaded', ['attribute' => 'berkas']))->toContain('gagal diunggah')->toContain('batas server');
});
