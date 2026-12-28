const antreanKasir = document.querySelector('#antrean-kasir');
const tombolSuara = document.querySelector('#suara-pesanan');
const pencarianKasir = document.querySelector('#cari-pesanan-kasir');
const hasilCariKasir = document.querySelector('#hasil-cari-kasir');
const notifikasiKasir = document.querySelector('#notifikasi-kasir');
const statusSuaraKasir = document.querySelector('#status-suara-kasir');
const tautanMasukUlang = document.querySelector('#masuk-ulang-kasir');

function daftarKodePesanan(bagianAntrean) {
    return Array.from(bagianAntrean.querySelectorAll('[data-kode-pesanan]'), (kartu) => kartu.dataset.kodePesanan);
}

function tabAntreanAktif() {
    return new URLSearchParams(window.location.search).get('tab') ?? 'kerja';
}

function terapkanTampilanAntrean() {
    const tautan = Array.from(antreanKasir.querySelectorAll('[data-tampilan-antrean]'));
    const tab = tabAntreanAktif();
    const terpilih = tautan.find((item) => item.dataset.tampilanAntrean === tab) ?? tautan[0];

    for (const item of tautan) {
        const dipilih = item === terpilih;
        if (dipilih) {
            item.setAttribute('aria-current', 'page');
        } else {
            item.removeAttribute('aria-current');
        }
        document.getElementById(item.getAttribute('aria-controls')).hidden = !dipilih;
    }
    saringPesananKasir();
}

function saringPesananKasir() {
    const isi = pencarianKasir.value.trim().toLocaleLowerCase('id');
    const filterMeja = isi.match(/\bmeja\s+(\d+)\b/);
    const kata = (filterMeja ? isi.replace(filterMeja[0], '') : isi).trim().split(/\s+/).filter(Boolean);
    const menyaring = isi !== '';
    let jumlahTerlihat = 0;

    for (const tautan of antreanKasir.querySelectorAll('[data-tampilan-antrean]')) {
        const panel = document.getElementById(tautan.getAttribute('aria-controls'));
        let jumlahCocok = 0;

        for (const kartu of panel.querySelectorAll('[data-kode-pesanan]')) {
            const meja = kartu.dataset.meja;
            const nama = kartu.querySelector('.nama-pemesan-kasir').textContent;
            const bidang = [kartu.dataset.kodePesanan, nama, meja ? 'meja ' + meja : 'takeaway']
                .join(' ').toLocaleLowerCase('id');
            const mejaCocok = !filterMeja || (meja !== '' && Number(meja) === Number(filterMeja[1]));
            const cocok = mejaCocok && kata.every((bagian) => bidang.includes(bagian));
            kartu.hidden = !cocok;
            jumlahCocok += Number(cocok);
        }

        for (const kelompok of panel.querySelectorAll('.kelompok-antrean-kasir')) {
            const jumlahKelompok = kelompok.querySelectorAll('[data-kode-pesanan]:not([hidden])').length;
            kelompok.hidden = menyaring && jumlahKelompok === 0;
            kelompok.querySelector(':scope > h4 span').textContent = jumlahKelompok;
        }
        for (const pesan of panel.querySelectorAll('.kosong-antrean-kasir')) {
            pesan.hidden = menyaring;
        }

        const angka = tautan.querySelector('[data-jumlah-asli]');
        angka.textContent = menyaring ? jumlahCocok : angka.dataset.jumlahAsli;
        angka.hidden = !menyaring && angka.dataset.jumlahAsli === '';
        if (!panel.hidden) {
            jumlahTerlihat = jumlahCocok;
        }
    }

    antreanKasir.querySelector('.pesanan-berikutnya').hidden = menyaring;
    const pesan = jumlahTerlihat > 0
        ? jumlahTerlihat + ' pesanan ditemukan di tab ini.'
        : 'Tidak ada pesanan yang cocok di tab ini.';
    hasilCariKasir.hidden = !menyaring;
    if (hasilCariKasir.textContent !== pesan) {
        hasilCariKasir.textContent = pesan;
    }
}

antreanKasir.addEventListener('click', (event) => {
    const tautan = event.target.closest('a[data-tampilan-antrean]');
    if (!tautan || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
    }

    event.preventDefault();
    if (tautan.href !== window.location.href) {
        window.history.pushState(null, '', tautan.href);
    }
    terapkanTampilanAntrean();
});
window.addEventListener('popstate', terapkanTampilanAntrean);
pencarianKasir.closest('.pencarian-antrean-kasir').hidden = false;
pencarianKasir.addEventListener('input', saringPesananKasir);
saringPesananKasir();

const kodeDikenal = new Set(daftarKodePesanan(antreanKasir));
let suaraAktif = false;
let audio;
let timer;
let sedangMemuat = false;
let sesiAktif = true;
let koneksiTerputus = false;

tombolSuara.addEventListener('click', async () => {
    if (suaraAktif) {
        suaraAktif = false;
        tombolSuara.textContent = 'Aktifkan suara';
        statusSuaraKasir.textContent = '';
        return;
    }

    tombolSuara.disabled = true;
    try {
        const PemutarAudio = window.AudioContext ?? window.webkitAudioContext;
        if (!PemutarAudio) {
            throw new Error('Audio tidak didukung.');
        }

        audio ??= new PemutarAudio();
        await audio.resume();
        if (audio.state !== 'running') {
            throw new Error('Audio belum aktif.');
        }

        suaraAktif = true;
        putarNadaKasir();
        tombolSuara.textContent = 'Matikan suara';
        statusSuaraKasir.textContent = 'Notifikasi suara aktif.';
    } catch {
        suaraAktif = false;
        statusSuaraKasir.textContent = 'Notifikasi suara belum aktif. Silakan coba lagi.';
    } finally {
        tombolSuara.disabled = false;
    }
});

function putarNadaKasir() {
    const mulai = audio.currentTime;
    for (const [urutan, frekuensi] of [660, 880].entries()) {
        const awal = mulai + urutan * 0.24;
        const nada = audio.createOscillator();
        const volume = audio.createGain();
        nada.frequency.value = frekuensi;
        volume.gain.setValueAtTime(0.001, awal);
        volume.gain.linearRampToValueAtTime(0.28, awal + 0.015);
        volume.gain.exponentialRampToValueAtTime(0.001, awal + 0.22);
        nada.connect(volume);
        volume.connect(audio.destination);
        nada.start(awal);
        nada.stop(awal + 0.23);
    }
}

async function bunyikanPesananBaru() {
    if (!suaraAktif) {
        return;
    }

    try {
        if (audio.state !== 'running') {
            await audio.resume();
        }
        if (suaraAktif && audio.state === 'running') {
            putarNadaKasir();
        }
    } catch {
        suaraAktif = false;
        tombolSuara.textContent = 'Aktifkan suara';
        statusSuaraKasir.textContent = 'Notifikasi suara terhenti. Aktifkan kembali untuk mendengar pesanan baru.';
    }
}

async function muatAntrean() {
    clearTimeout(timer);
    if (sedangMemuat || !sesiAktif || document.hidden) {
        return;
    }

    sedangMemuat = true;
    let jeda = 5000;
    const permintaan = new AbortController();
    const batasWaktu = setTimeout(() => permintaan.abort(), 8000);

    try {
        const respons = await fetch('?r=kasir/antrean&tab=' + encodeURIComponent(tabAntreanAktif()), {
            cache: 'no-store',
            signal: permintaan.signal,
        });

        if (respons.status === 401) {
            sesiAktif = false;
            notifikasiKasir.textContent = 'Sesi kasir berakhir.';
            tautanMasukUlang.hidden = false;
            return;
        }

        if (!respons.ok) {
            throw new Error('Antrean belum dapat diperbarui.');
        }

        const snapshot = await respons.json();
        let jumlahBaru = 0;
        if (snapshot.versi !== antreanKasir.dataset.versi) {
            const isi = document.createElement('template');
            isi.innerHTML = snapshot.html;
            for (const kode of daftarKodePesanan(isi.content)) {
                if (!kodeDikenal.has(kode)) {
                    jumlahBaru++;
                    kodeDikenal.add(kode);
                }
            }

            const fokus = antreanKasir.contains(document.activeElement) ? document.activeElement : null;
            const tautanFokus = fokus?.getAttribute('href');
            antreanKasir.replaceChildren(isi.content);
            antreanKasir.dataset.versi = snapshot.versi;
            terapkanTampilanAntrean();

            if (fokus) {
                const tautan = [...antreanKasir.querySelectorAll('.panel-antrean-kasir:not([hidden]) a')]
                    .find((item) => item.getAttribute('href') === tautanFokus && !item.closest('[hidden]'));
                const tombolFokus = [...antreanKasir.querySelectorAll('[data-tampilan-antrean]')]
                    .find((item) => item.dataset.tampilanAntrean === fokus.dataset.tampilanAntrean);
                const tombolAktif = antreanKasir.querySelector('[data-tampilan-antrean][aria-current="page"]');
                (tautan ?? tombolFokus ?? tombolAktif)?.focus({ preventScroll: true });
            }
        }

        if (jumlahBaru > 0) {
            notifikasiKasir.textContent = jumlahBaru + ' pesanan baru.';
            bunyikanPesananBaru();
        } else if (koneksiTerputus) {
            notifikasiKasir.textContent = 'Antrean sudah terhubung kembali.';
        }
        koneksiTerputus = false;
    } catch {
        koneksiTerputus = true;
        jeda = 15000;
        notifikasiKasir.textContent = 'Antrean belum dapat diperbarui. Sistem akan mencoba lagi.';
    } finally {
        clearTimeout(batasWaktu);
        sedangMemuat = false;

        if (sesiAktif && !document.hidden) {
            timer = setTimeout(muatAntrean, jeda);
        }
    }
}

document.addEventListener('visibilitychange', muatAntrean);
muatAntrean();
