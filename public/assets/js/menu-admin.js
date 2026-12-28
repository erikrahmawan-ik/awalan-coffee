const hargaNormalMenu = document.getElementById('harga-menu');
const diskonMenu = document.getElementById('diskon-menu');
const hargaJualMenu = document.getElementById('harga-jual-menu');

if (hargaNormalMenu && diskonMenu && hargaJualMenu) {
    function hitungPratinjauHarga() {
        const inputHarga = hargaNormalMenu.value.trim().replace(',', '.');
        const angkaHarga = inputHarga.match(/^(\d{1,10})(?:\.(\d{1,2}))?$/);
        const diskon = diskonMenu.value === '' ? 0 : Number(diskonMenu.value);

        if (!angkaHarga || diskonMenu.validity.badInput || !Number.isInteger(diskon) || diskon < 0 || diskon > 100) {
            hargaJualMenu.value = '—';
            return;
        }

        const sen = Number(angkaHarga[1]) * 100 + Number((angkaHarga[2] ?? '').padEnd(2, '0'));
        const hasil = Math.floor((sen * (100 - diskon) + 50) / 100);
        const desimal = hasil % 100 === 0 ? 0 : 2;
        hargaJualMenu.value = 'Rp' + (hasil / 100).toLocaleString('id-ID', {
            minimumFractionDigits: desimal,
            maximumFractionDigits: desimal,
        });
    }

    hargaNormalMenu.addEventListener('input', hitungPratinjauHarga);
    diskonMenu.addEventListener('input', hitungPratinjauHarga);
    hitungPratinjauHarga();
    hargaJualMenu.closest('p').hidden = false;
}

const unggahanFotoMenu = document.getElementById('foto-menu');

if (unggahanFotoMenu) {
    const bagianFoto = unggahanFotoMenu.closest('fieldset');
    const fotoTersimpan = bagianFoto.querySelector('.pratinjau-foto-admin');
    const pratinjau = document.createElement('img');
    pratinjau.className = 'pratinjau-foto-admin';
    pratinjau.alt = 'Pratinjau foto menu yang dipilih';
    pratinjau.hidden = true;
    unggahanFotoMenu.before(pratinjau);
    let alamatFoto;

    unggahanFotoMenu.addEventListener('change', () => {
        if (alamatFoto) {
            URL.revokeObjectURL(alamatFoto);
        }

        const foto = unggahanFotoMenu.files[0];
        alamatFoto = foto && ['image/jpeg', 'image/png', 'image/webp'].includes(foto.type) && foto.size <= 2 * 1024 * 1024
            ? URL.createObjectURL(foto)
            : null;
        if (alamatFoto) {
            pratinjau.src = alamatFoto;
        } else {
            pratinjau.removeAttribute('src');
        }
        pratinjau.hidden = !alamatFoto;
        if (fotoTersimpan) {
            fotoTersimpan.hidden = Boolean(alamatFoto);
        }
    });
}

document.querySelectorAll('[data-konfirmasi-hapus-kategori]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm('Hapus kategori beserta menunya dari katalog? Riwayat pesanan tetap tersimpan.')) {
            event.preventDefault();
        }
    });
});
