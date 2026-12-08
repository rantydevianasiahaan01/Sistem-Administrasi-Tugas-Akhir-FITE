/*
 * Kotak unggah berkas baku (x-ui.unggah-berkas). Masukan 8 Des 2026:
 *  - pemilihan berkas harus jelas (kotak besar, bisa diseret, nama + ukuran berkas terpilih);
 *  - berkas yang terlalu besar / jenisnya salah ditolak DI PERAMBAN sebelum diunggah, dengan pesan yang
 *    menyebut batasnya (dulu server lokal Windows menolak berkas > 2 MB dan pesannya membingungkan);
 *  - status jelas: kosong → mengunggah (persen) → siap dikirim / gagal.
 *
 * Livewire memasang pendengar "change" langsung di <input type="file" wire:model>. Pemeriksaan di sini dipasang
 * pada fase capture di pembungkusnya, sehingga berkas yang ditolak tidak pernah sampai ke Livewire.
 */
const formatUkuran = (byte) => {
    if (byte < 1024) return `${byte} B`;
    if (byte < 1024 * 1024) return `${(byte / 1024).toFixed(0)} KB`;
    const mb = byte / 1024 / 1024;
    return `${Number.isInteger(mb) ? mb : mb.toFixed(1).replace('.', ',')} MB`;
};

document.addEventListener('alpine:init', () => {
    window.Alpine.data('unggahBerkas', (cfg) => ({
        status: 'kosong', // kosong | mengunggah | siap | galat
        nama: '',
        ukuran: '',
        persen: 0,
        pesan: '',
        seret: false,

        init() {
            // Properti dikosongkan server (mis. setelah berkas terkirim) → kotak kembali kosong.
            this.$watch(() => this.$wire.$get(cfg.model), (nilai) => {
                if (!nilai && this.status === 'siap') this.kosongkan();
            });
        },

        izin() {
            return cfg.accept.split(',').map((s) => s.trim().toLowerCase()).filter((s) => s.startsWith('.')).map((s) => s.slice(1));
        },

        periksa(e) {
            const berkas = e.target.files?.[0];
            if (!berkas) return;
            const ext = (berkas.name.split('.').pop() || '').toLowerCase();
            const izin = this.izin();
            let galat = '';
            if (izin.length && !izin.includes(ext)) {
                galat = `Jenis berkas .${ext} tidak diterima. Pilih berkas ${izin.map((x) => x.toUpperCase()).join('/')}.`;
            } else if (berkas.size === 0) {
                galat = 'Berkas kosong. Pilih berkas lain.';
            } else if (berkas.size > cfg.maksByte) {
                galat = `Ukuran berkas ${formatUkuran(berkas.size)} melebihi batas ${formatUkuran(cfg.maksByte)}. Perkecil berkas (mis. kompres PDF) lalu pilih lagi.`;
            }
            this.nama = berkas.name;
            this.ukuran = formatUkuran(berkas.size);
            if (galat) {
                e.stopPropagation(); // jangan diunggah
                e.target.value = '';
                this.status = 'galat';
                this.pesan = galat;
                return;
            }
            this.pesan = '';
            this.persen = 0;
            this.status = 'mengunggah';
        },

        mulai() {
            this.status = 'mengunggah';
            this.persen = 0;
        },
        progres(e) {
            this.persen = e.detail?.progress ?? this.persen;
        },
        selesai() {
            this.status = 'siap';
            this.persen = 100;
        },
        gagal() {
            this.status = 'galat';
            this.pesan = 'Berkas gagal diunggah ke server. Periksa koneksi lalu pilih berkas lagi.';
            this.$refs.f.value = '';
        },

        hapus() {
            this.$wire.$set(cfg.model, null);
            this.kosongkan();
        },
        kosongkan() {
            this.status = 'kosong';
            this.nama = '';
            this.ukuran = '';
            this.persen = 0;
            this.pesan = '';
            if (this.$refs.f) this.$refs.f.value = '';
        },
        pilih() {
            this.$refs.f.click();
        },

        jatuhkan(e) {
            this.seret = false;
            const berkas = e.dataTransfer?.files?.[0];
            if (!berkas || this.$refs.f.disabled) return;
            const dt = new DataTransfer();
            dt.items.add(berkas);
            this.$refs.f.files = dt.files;
            this.$refs.f.dispatchEvent(new Event('change', { bubbles: true }));
        },
    }));
});
