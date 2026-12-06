{{--
    Tema terang/gelap. Pilihan disimpan di localStorage 'fite.tema' (light | dark | system);
    bawaan 'light' (Figma). Dijalankan di <head> sebelum halaman digambar agar tidak berkedip.
    Dipakai tombol di header: window.FiteTema.set('dark'), window.FiteTema.toggle().
--}}
<script>
    (() => {
        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const baca = () => { try { return localStorage.getItem('fite.tema') || 'light' } catch (e) { return 'light' } };
        const terapkan = (t) => document.documentElement.classList.toggle('dark', t === 'dark' || (t === 'system' && media.matches));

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
        media.addEventListener('change', () => baca() === 'system' && terapkan('system'));
        // wire:navigate menyalin atribut <html> halaman baru (tanpa .dark). Terapkan lagi tepat saat
        // halaman ditukar (sebelum digambar) dan sesudahnya, lalu kabari tombol tema di header.
        document.addEventListener('livewire:navigating', (e) => e.detail?.onSwap?.(() => terapkan(baca())));
        document.addEventListener('livewire:navigated', () => {
            terapkan(baca());
            window.dispatchEvent(new CustomEvent('fite-tema', { detail: baca() }));
        });
    })();
</script>
