// Salin teks ke clipboard. navigator.clipboard hanya tersedia di konteks aman (HTTPS / localhost);
// bila diakses lewat alamat lain (mis. IP jaringan kampus) dipakai cadangan textarea + execCommand('copy').
window.salinTeks = async (teks) => {
    if (window.isSecureContext && navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(teks);
            return true;
        } catch {
            // jatuh ke cadangan di bawah
        }
    }

    const area = document.createElement('textarea');
    area.value = teks;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '-1000px';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    let berhasil = false;
    try {
        berhasil = document.execCommand('copy');
    } catch {
        berhasil = false;
    }
    area.remove();

    return berhasil;
};
