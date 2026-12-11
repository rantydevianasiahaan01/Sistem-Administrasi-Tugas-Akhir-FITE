// Navigasi terasa cepat & jelas (masukan 8 Des 2026: "berpindah halaman terasa berat, tidak ada indikator loading").
// 1. Semua tautan internal di dalam aplikasi pindah halaman lewat Livewire.navigate (tanpa muat ulang penuh,
//    CSS/JS tidak diunduh ulang). Tautan unduhan/pratinjau berkas, tab baru, dan data-reload tetap biasa.
// 2. Indikator: bilah progres kuning di atas (kontras dengan header biru), konten diredupkan, kursor "memuat",
//    dan pengumuman untuk pembaca layar.
// 3. Aksi tombol Livewire yang lebih dari 300 ms menampilkan bilah proses tipis (polling tidak dihitung).

const root = document.documentElement;
const umumkan = (teks) => {
    const el = document.getElementById('fite-status-navigasi');
    if (el) el.textContent = teks;
};

// ---------- 1. Tautan internal → SPA ----------
const pakaiWireNavigate = (a) => [...a.attributes].some((x) => x.name.startsWith('wire:navigate'));
const bukanNavigasi = (a) => {
    if (!a || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-reload')) return true;
    if (a.getAttribute('aria-disabled') === 'true') return true;
    if ([...a.attributes].some((x) => x.name.startsWith('wire:click'))) return true;
    const href = a.getAttribute('href') || '';
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return true;
    let url;
    try { url = new URL(a.href, location.href); } catch { return true; }
    if (url.origin !== location.origin) return true;
    if (url.pathname === location.pathname && url.hash) return true; // jangkar di halaman yang sama
    // Berkas, API, keluar, dan halaman tamu memuat ulang biasa.
    return /\/(api|berkas|files|storage|unduh|pratinjau|logout|login|keluar|livewire|prototipe)(\/|$)|\.(pdf|docx?|xlsx?|csv|zip|png|jpe?g)$/i.test(url.pathname)
        || /\/(unduh|pratinjau|download|preview|ekspor|export|template[a-z-]*)(\/|$|\?)/i.test(url.pathname); // juga /template-impor
};

// ---------- 2. Indikator pindah halaman ----------
// Dimulai tepat saat tautan diklik (bukan menunggu Livewire, yang pada tautan hasil prefetch baru memberi sinyal di akhir),
// selesai pada 'livewire:navigated'. Menu yang diklik langsung disorot supaya terasa responsif.
let tundaRedup;
let pengaman;
const mulaiMemuat = (a) => {
    clearTimeout(tundaRedup);
    clearTimeout(pengaman);
    tundaRedup = setTimeout(() => root.classList.add('fite-memuat'), 450); // hanya diredupkan bila benar-benar lama
    pengaman = setTimeout(selesaiMemuat, 20000);
    root.setAttribute('aria-busy', 'true');
    umumkan('Memuat halaman…');
    const menu = a?.closest('aside, nav');
    if (menu) {
        menu.querySelectorAll('[data-fite-dipilih]').forEach((x) => x.removeAttribute('data-fite-dipilih'));
        a.setAttribute('data-fite-dipilih', '');
    }
};
function selesaiMemuat() {
    clearTimeout(tundaRedup);
    clearTimeout(pengaman);
    root.classList.remove('fite-memuat');
    root.removeAttribute('aria-busy');
}

const klikBiasa = (e) => e.button === 0 && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey;

// Fase capture: Livewire memanggil preventDefault pada tautan wire:navigate di elemennya sendiri,
// jadi indikator untuk tautan itu dipasang sebelum Livewire menanganinya.
document.addEventListener('click', (e) => {
    const a = e.target.closest?.('a[href]');
    if (a && klikBiasa(e) && pakaiWireNavigate(a) && a.getAttribute('aria-disabled') !== 'true') mulaiMemuat(a);
}, true);

// Tautan internal lain (tanpa wire:navigate) → Livewire.navigate.
document.addEventListener('click', (e) => {
    if (e.defaultPrevented || !klikBiasa(e)) return;
    const a = e.target.closest?.('a[href]');
    if (!a || !window.Livewire?.navigate || pakaiWireNavigate(a) || bukanNavigasi(a)) return;
    e.preventDefault();
    mulaiMemuat(a);
    window.Livewire.navigate(a.href);
});

// Navigasi dibatalkan (mis. formulir belum disimpan, resources/js/sesi.js) → hentikan indikator.
document.addEventListener('livewire:navigate', (e) => {
    if (e.defaultPrevented) selesaiMemuat();
});
document.addEventListener('livewire:navigated', () => {
    selesaiMemuat();
    umumkan(document.title ? `Halaman ${document.title.split('·')[0].trim()} dimuat` : '');
});

// ---------- 3. Indikator aksi Livewire ----------
let aktif = 0;
let tundaProses;
const bilah = () => document.getElementById('fite-proses');
const mulai = () => {
    aktif++;
    clearTimeout(tundaProses);
    tundaProses = setTimeout(() => { if (aktif > 0) bilah()?.classList.add('aktif'); }, 300);
};
const selesai = () => {
    aktif = Math.max(0, aktif - 1);
    if (aktif === 0) {
        clearTimeout(tundaProses);
        bilah()?.classList.remove('aktif');
    }
};

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ commit, succeed, fail }) => {
        const calls = commit?.calls ?? [];
        const polling = calls.length === 0 || calls.every((c) => c.method === '$refresh');
        if (polling) return;
        mulai();
        succeed(() => selesai());
        fail(() => selesai());
    });
});
