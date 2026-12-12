// Waktu relatif WIB & notifikasi toast (masukan 7 Des 2026).

// <x-ui.waktu>: keterangan relatif yang terus diperbarui tanpa memuat ulang halaman.
const relatif = (iso) => {
    const detik = Math.round((Date.now() - new Date(iso).getTime()) / 1000);
    const lalu = detik >= 0;
    const s = Math.abs(detik);
    const fmt = (n, satuan) => (lalu ? `${n} ${satuan} lalu` : `${n} ${satuan} lagi`);
    if (s < 45) return lalu ? 'baru saja' : 'sebentar lagi';
    if (s < 3600) return fmt(Math.round(s / 60), 'menit');
    if (s < 86400) return fmt(Math.round(s / 3600), 'jam');
    const hari = Math.round(s / 86400);
    if (hari === 1) return lalu ? 'kemarin' : 'besok';
    if (hari < 30) return fmt(hari, 'hari');
    if (hari < 365) return fmt(Math.round(hari / 30), 'bulan');
    return fmt(Math.round(hari / 365), 'tahun');
};

document.addEventListener('alpine:init', () => {
    window.Alpine.data('fiteWaktu', (iso) => ({
        relatif: relatif(iso),
        init() {
            this.timer = setInterval(() => (this.relatif = relatif(iso)), 30000);
        },
        destroy() {
            clearInterval(this.timer);
        },
    }));

});

// Toast untuk setiap pesan sukses/gagal komponen Livewire (properti `notice` / `problem`), supaya hasil aksi
// terlihat walau pesan di atas halaman sedang tidak tampak (mis. "Simpan Draf" di bawah formulir pendaftaran).
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ component, commit, succeed }) => {
        if (!commit?.calls?.length) return;
        succeed(() => {
            queueMicrotask(() => {
                const w = component.$wire;
                if (!window.Flux?.toast) return;
                if (typeof w?.notice === 'string' && w.notice !== '') window.Flux.toast({ text: w.notice, variant: 'success' });
                if (typeof w?.problem === 'string' && w.problem !== '') window.Flux.toast({ text: w.problem, variant: 'danger' });
                if (Array.isArray(w?.problems) && w.problems.length) window.Flux.toast({ text: w.problems.join(' '), variant: 'danger' });
            });
        });
    });
});
