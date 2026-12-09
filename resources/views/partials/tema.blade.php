{{--
    Tema terang/gelap. Pilihan disimpan di localStorage 'fite.tema' (light | dark); bawaan 'light' (Figma).
    Pilihan "Sistem" dihapus (9 Des 2026): nilai lama 'system' dibaca sebagai 'light'. Dijalankan di <head> sebelum halaman digambar agar tidak berkedip.
    Dipakai tombol di header: window.FiteTema.set('dark'), window.FiteTema.toggle().
--}}
<script>
    (() => {
        const baca = () => { try { return localStorage.getItem('fite.tema') === 'dark' ? 'dark' : 'light' } catch (e) { return 'light' } };
        const terapkan = (t) => document.documentElement.classList.toggle('dark', t === 'dark');

        window.FiteTema = {
            get: baca,
            isDark: () => document.documentElement.classList.contains('dark'),
            set(t) {
                try { localStorage.setItem('fite.tema', t) } catch (e) {}
                document.documentElement.classList.add('tema-transisi');
                terapkan(t);
                setTimeout(() => document.documentElement.classList.remove('tema-transisi'), 250);
                window.dispatchEvent(new CustomEvent('fite-tema', { detail: t }));
            },
            toggle() { this.set(this.isDark() ? 'light' : 'dark') },
        };

        terapkan(baca());
        // wire:navigate menyalin atribut <html> halaman baru (tanpa .dark). Terapkan lagi tepat saat
        // halaman ditukar (sebelum digambar) dan sesudahnya, lalu kabari tombol tema di header.
        document.addEventListener('livewire:navigating', (e) => e.detail?.onSwap?.(() => terapkan(baca())));
        document.addEventListener('livewire:navigated', () => {
            terapkan(baca());
            window.dispatchEvent(new CustomEvent('fite-tema', { detail: baca() }));
        });
    })();
</script>
