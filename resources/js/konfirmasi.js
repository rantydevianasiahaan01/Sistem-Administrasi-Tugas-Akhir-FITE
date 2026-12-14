// Livewire memasang handler wire:confirm (el.__livewire_confirm) hanya sekali, saat elemen pertama kali dibuat.
// Bila morph memakai ulang tombol yang sama untuk aksi lain (mis. "Nonaktifkan" menjadi "Aktifkan" setelah diklik),
// atribut wire:confirm berubah/hilang tetapi handler lama tetap menempel: tombol Aktifkan ikut menanyakan
// "Nonaktifkan akun ...?", dan sebaliknya tombol Nonaktifkan yang muncul belakangan tidak bertanya sama sekali.
// Setelah setiap morph, handler disamakan lagi dengan atribut wire:confirm yang sekarang ada di elemen.

const atributKonfirmasi = (el) => {
    for (const attr of el.attributes) {
        if (attr.name === 'wire:confirm' || attr.name.startsWith('wire:confirm.')) {
            return attr;
        }
    }

    return null;
};

// Sama dengan perilaku wire:confirm bawaan Livewire (termasuk modifier .prompt "pertanyaan|jawaban").
const buatHandler = (attr) => {
    const pakaiPrompt = attr.name.split('.').slice(1).includes('prompt');
    const pesan = attr.value.replaceAll('\\n', '\n') || 'Lanjutkan?';

    return (action, instead) => {
        if (pakaiPrompt) {
            const [pertanyaan, harapan] = pesan.split('|');
            if (harapan && window.prompt(pertanyaan) === harapan) {
                action();
            } else {
                instead();
            }

            return;
        }

        if (window.confirm(pesan)) {
            action();
        } else {
            instead();
        }
    };
};

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morph.updated', ({ el }) => {
        const attr = atributKonfirmasi(el);

        if (attr) {
            el.__livewire_confirm = buatHandler(attr);
        } else if (el.__livewire_confirm) {
            delete el.__livewire_confirm;
        }
    });
});
