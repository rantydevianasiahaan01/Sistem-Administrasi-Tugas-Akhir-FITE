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

        // Warna bilah atas: biru (bawaan) | merah | hitam | hijau | ungu, atribut data-warna-kepala pada <html>.
        const WARNA = ['biru', 'merah', 'hitam', 'hijau', 'ungu'];
        const bacaWarna = () => { try { const w = localStorage.getItem('fite.warna-kepala'); return WARNA.includes(w) ? w : 'biru' } catch (e) { return 'biru' } };
        const terapkanWarna = (w) => { document.documentElement.dataset.warnaKepala = w };
        window.FiteWarnaKepala = {
            get: bacaWarna,
            set(w) {
                if (! WARNA.includes(w)) return;
                try { localStorage.setItem('fite.warna-kepala', w) } catch (e) {}
                terapkanWarna(w);
                window.dispatchEvent(new CustomEvent('fite-warna-kepala', { detail: w }));
            },
        };
        terapkanWarna(bacaWarna());

        terapkan(baca());
        // wire:navigate menyalin atribut <html> halaman baru (tanpa .dark). Terapkan lagi tepat saat
        // halaman ditukar (sebelum digambar) dan sesudahnya, lalu kabari tombol tema di header.
        document.addEventListener('livewire:navigating', (e) => e.detail?.onSwap?.(() => { terapkan(baca()); terapkanWarna(bacaWarna()) }));
        document.addEventListener('livewire:navigated', () => {
            terapkan(baca());
            terapkanWarna(bacaWarna());
            window.dispatchEvent(new CustomEvent('fite-tema', { detail: baca() }));
        });
    })();
</script>
