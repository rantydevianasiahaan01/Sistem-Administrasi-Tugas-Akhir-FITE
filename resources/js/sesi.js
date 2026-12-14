// Kenyamanan sesi (NFR-08, NFR-14):
// 1. Peringatan sebelum sesi berakhir (idle) dan pesan Indonesia saat sesi sudah habis (HTTP 419),
//    lalu arahkan ke halaman masuk — bukan dialog bahasa Inggris "This page has expired".
// 2. Peringatan saat meninggalkan halaman dengan formulir yang belum disimpan.

const toast = (text, variant = 'warning', duration = 8000) => {
    if (window.Flux?.toast) window.Flux.toast({ text, variant, duration });
};

// ---------- 1. Sesi ----------
const menitSesi = Number(document.querySelector('meta[name="fite-sesi-menit"]')?.content || 0);
let timerPeringatan;
let timerHabis;

const jadwalkanSesi = () => {
    if (!menitSesi) return;
    clearTimeout(timerPeringatan);
    clearTimeout(timerHabis);
    const ms = menitSesi * 60 * 1000;
    const sebelum = Math.min(5 * 60 * 1000, ms / 2);
    timerPeringatan = setTimeout(
        () => toast('Sesi Anda akan berakhir dalam 5 menit karena tidak ada aktivitas. Simpan pekerjaan Anda atau muat ulang halaman.', 'warning', 20000),
        ms - sebelum,
    );
    timerHabis = setTimeout(() => {
        window.fiteSesiHabis = true;
    }, ms);
};

const sesiHabis = () => {
    toast('Sesi Anda sudah berakhir. Silakan masuk kembali; isian yang belum disimpan perlu diisi ulang.', 'danger', 10000);
    formKotor.clear();
    setTimeout(() => window.location.assign('/login'), 2500);
};

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('request', ({ fail, succeed }) => {
        succeed(() => jadwalkanSesi()); // setiap permintaan ke server memperpanjang sesi
        fail(({ status, preventDefault }) => {
            if (status === 419) {
                preventDefault();
                sesiHabis();
            } else if (status === 403) {
                preventDefault();
                toast('Anda tidak memiliki akses untuk tindakan ini.', 'danger');
            }
        });
    });
});
jadwalkanSesi();

// ---------- 2. Formulir belum disimpan ----------
// Formulir yang dipantau: <form> dengan wire:submit atau method POST di area konten. Kolom pencarian/filter
// (wire:model.live di luar form) tidak dihitung. Tandai data-tanpa-peringatan untuk mengecualikan formulir.
const formKotor = new Set();
const dipantau = (el) => {
    const form = el?.closest?.('form');
    if (!form || form.hasAttribute('data-tanpa-peringatan')) return null;
    const livewire = [...form.attributes].some((a) => a.name.startsWith('wire:submit'));
    return livewire || (form.method || '').toLowerCase() === 'post' ? form : null;
};

['input', 'change'].forEach((ev) =>
    document.addEventListener(ev, (e) => {
        if (e.target?.type === 'hidden' || e.target?.name === '_token') return;
        const form = dipantau(e.target);
        if (form) formKotor.add(form);
    }, true),
);
document.addEventListener('submit', (e) => formKotor.delete(e.target), true);

const adaYangBelumDisimpan = () => {
    for (const f of formKotor) {
        if (!f.isConnected) formKotor.delete(f);
    }
    return formKotor.size > 0;
};

window.addEventListener('beforeunload', (e) => {
    if (adaYangBelumDisimpan() && !window.fiteSesiHabis) {
        e.preventDefault();
        e.returnValue = '';
    }
});

document.addEventListener('livewire:navigate', (e) => {
    if (adaYangBelumDisimpan() && !window.confirm('Ada isian yang belum disimpan. Tinggalkan halaman ini?')) {
        e.preventDefault();
        return;
    }
    formKotor.clear();
});

// Setelah komponen Livewire selesai menyimpan (pesan sukses tampil), formulir dianggap bersih.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ component, succeed }) => {
        succeed(() => queueMicrotask(() => {
            const w = component.$wire;
            if (typeof w?.notice === 'string' && w.notice !== '') {
                component.el.querySelectorAll('form').forEach((f) => formKotor.delete(f));
            }
        }));
    });
});
