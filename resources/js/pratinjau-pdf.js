/**
 * Pratinjau PDF di dalam halaman dengan PDF.js (FR-M00-05, BR-42).
 * Tidak bergantung pada penampil PDF bawaan browser, sehingga berkas tidak pernah
 * terunduh otomatis meskipun browser diatur "unduh PDF" (mis. Chrome/Edge tertentu).
 *
 *   <div x-data="pratinjauPdf('{{ $url }}')"> <div x-ref="halaman"></div> </div>
 */
let pdfjsSiap = null;

function muatPdfjs() {
    pdfjsSiap ??= Promise.all([
        import('pdfjs-dist'),
        import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
    ]).then(([pdfjs, worker]) => {
        pdfjs.GlobalWorkerOptions.workerSrc = worker.default;
        return pdfjs;
    });

    return pdfjsSiap;
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('pratinjauPdf', (url) => ({
        memuat: true,
        gagal: false,
        jumlah: 0,

        async init() {
            try {
                const pdfjs = await muatPdfjs();
                const dokumen = await pdfjs.getDocument({ url, withCredentials: true }).promise;
                this.jumlah = dokumen.numPages;
                const wadah = this.$refs.halaman;
                const lebar = Math.max(320, wadah.clientWidth - 32);

                for (let n = 1; n <= dokumen.numPages; n++) {
                    const halaman = await dokumen.getPage(n);
                    const dasar = halaman.getViewport({ scale: 1 });
                    const skala = Math.min(2, lebar / dasar.width);
                    const tampil = halaman.getViewport({ scale: skala * (window.devicePixelRatio || 1) });

                    const kanvas = document.createElement('canvas');
                    kanvas.width = tampil.width;
                    kanvas.height = tampil.height;
                    kanvas.style.width = `${dasar.width * skala}px`;
                    kanvas.className = 'mx-auto mb-4 block max-w-full bg-white shadow-sm';
                    kanvas.setAttribute('aria-label', `Halaman ${n} dari ${dokumen.numPages}`);
                    wadah.appendChild(kanvas);

                    await halaman.render({ canvasContext: kanvas.getContext('2d'), viewport: tampil }).promise;
                    this.memuat = false;
                }
            } catch (e) {
                console.error('Pratinjau PDF gagal', e);
                this.gagal = true;
            } finally {
                this.memuat = false;
            }
        },
    }));
});
