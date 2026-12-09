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
                terapkanWarna(bacaWarna());
                setTimeout(() => document.documentElement.classList.remove('tema-transisi'), 250);
                window.dispatchEvent(new CustomEvent('fite-tema', { detail: t }));
            },
            toggle() { this.set(this.isDark() ? 'light' : 'dark') },
        };

        // Warna bilah atas: biru (bawaan) | merah | hitam | hijau | ungu, atribut data-warna-kepala pada <html>.
        const WARNA = ['biru', 'merah', 'hitam', 'hijau', 'ungu'];
        const bacaWarna = () => { try { const w = localStorage.getItem('fite.warna-kepala'); return WARNA.includes(w) ? w : 'biru' } catch (e) { return 'biru' } };
        // Warna dipasang langsung sebagai variabel --fite-kepala pada <html> (tidak bergantung pada hasil build CSS).
        // [terang, teks sekunder terang, gelap]: mode gelap memakai versi gelap dari warna yang dipilih.
        const HEX = {
            biru: ['#0066CC', '#DBEAFE', '#0C2A4D'],
            merah: ['#C0392B', '#FDE2DE', '#5C1A15'],
            hitam: ['#1F2937', '#E5E7EB', '#0B1220'],
            hijau: ['#0F7A5C', '#D1FAE5', '#0A3D2F'],
            ungu: ['#5B4B9E', '#E9E5FB', '#2E2654'],
        };
        const terapkanWarna = (w) => {
            const html = document.documentElement;
            html.dataset.warnaKepala = w;
            const gelap = html.classList.contains('dark');
            html.style.setProperty('--fite-kepala', gelap ? HEX[w][2] : HEX[w][0]);
            gelap ? html.style.removeProperty('--color-fite-header-sub') : html.style.setProperty('--color-fite-header-sub', HEX[w][1]);
        };
        window.FiteWarnaKepala = {
            get: bacaWarna,
            set(w) {
                if (! WARNA.includes(w)) return;
                try { localStorage.setItem('fite.warna-kepala', w) } catch (e) {}
                terapkanWarna(w);
                window.dispatchEvent(new CustomEvent('fite-warna-kepala', { detail: w }));
            },
        };
        terapkan(baca());
        terapkanWarna(bacaWarna());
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
