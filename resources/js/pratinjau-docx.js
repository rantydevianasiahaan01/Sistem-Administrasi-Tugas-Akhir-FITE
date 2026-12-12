/*
 * Pratinjau DOCX di jendela pratinjau berkas (masukan 8 Des 2026: lembar bimbingan / MoM / LA yang diisi dari
 * template Word "tidak bisa ditinjau" karena peramban tidak bisa menampilkan DOCX).
 * Pustaka docx-preview dimuat hanya saat dibutuhkan (potongan JS terpisah).
 *
 *   <div x-data="pratinjauDocx('https://…/pratinjau?signature=…')"> <div x-ref="halaman"></div> </div>
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('pratinjauDocx', (src) => ({
        memuat: true,
        gagal: false,

        async init() {
            try {
                const [{ renderAsync }, respon] = await Promise.all([
                    import('docx-preview'),
                    fetch(src, { credentials: 'same-origin' }),
                ]);
                if (!respon.ok) throw new Error(`HTTP ${respon.status}`);
                await renderAsync(await respon.blob(), this.$refs.halaman, null, {
                    inWrapper: true,
                    breakPages: true,
                    ignoreLastRenderedPageBreak: true,
                    experimental: false,
                });
            } catch (e) {
                console.error('Pratinjau DOCX gagal', e);
                this.gagal = true;
            } finally {
                this.memuat = false;
            }
        },
    }));
});
