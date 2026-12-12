// Lencana sidebar langsung segar (temuan demo M06–M07, 10 Des 2026).
// Sidebar digambar sekali saat halaman dimuat, di luar komponen Livewire. Setelah aksi Livewire (Ajukan, Setujui,
// Tetapkan jadwal, Publikasikan, dst.) angka lencana diambil ulang dari /menu/lencana dan diperbarui di tempat.
let timer = null;

const segarkanLencana = () => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        const url = document.querySelector('meta[name="menu-lencana-url"]')?.content;
        if (!url || !document.querySelector('[data-lencana]')) return;
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const angka = await res.json();
            document.querySelectorAll('[data-lencana]').forEach((el) => {
                const n = Number(angka[el.dataset.lencana] ?? 0);
                el.textContent = String(n);
                el.setAttribute('aria-label', `${n} perlu tindakan`);
                el.classList.toggle('hidden!', n <= 0);
            });
        } catch {
            // Lencana tidak boleh mengganggu halaman; angka lama tetap tampil.
        }
    }, 250);
};

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ commit, succeed }) => {
        // Hanya setelah pemanggilan aksi (klik tombol), bukan saat mengetik di formulir.
        if (!commit?.calls?.length) return;
        succeed(() => segarkanLencana());
    });
});

window.addEventListener('menu-lencana-segar', segarkanLencana);
