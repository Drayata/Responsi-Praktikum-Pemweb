// assets/js/script.js - BagiPangan Native JavaScript
// Semua halaman tetap berfungsi tanpa file ini. Isinya hanya mempermudah.

function showToast(message, duration = 3200) {
    const toast = document.getElementById('toast');
    toast.textContent = message;
    toast.classList.add('on');
    clearTimeout(window.toastTimer);
    window.toastTimer = setTimeout(() => toast.classList.remove('on'), duration);
}

// Preview gambar sebelum diupload. data-maks di input berisi batas ukuran dalam MB.
function setupImagePreview(inputId, previewImgId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewImgId);
    if (!input || !preview) return;

    input.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        if (file.size > Number(this.dataset.maks) * 1024 * 1024) {
            showToast('Ukuran foto maksimal ' + this.dataset.maks + ' MB.');
            this.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
            preview.hidden = false;
            const inisial = preview.parentElement.querySelector('.inisial');
            if (inisial) inisial.hidden = true;
        };
        reader.readAsDataURL(file);
    });
}

// Perbarui badge notifikasi (dipanggil tiap 60 detik)
function refreshBadge(badge) {
    fetch(badge.dataset.url)
        .then(res => res.json())
        .then(data => {
            document.querySelectorAll('.lonceng-angka').forEach((angka) => {
                angka.textContent = data.unread;
                angka.hidden = data.unread === 0;
                angka.parentElement.setAttribute('aria-label', 'Notifikasi' + (data.unread ? ', ' + data.unread + ' belum dibaca' : ''));
            });
        })
        .catch(() => {}); // abaikan jika koneksi terputus, coba lagi nanti
}

// Buka-tutup menu HP
function siapkanMenu() {
    const tombol = document.getElementById('navToggle');
    const menu = document.getElementById('mobileMenu');
    if (!tombol || !menu) return;

    const atur = (buka) => {
        menu.classList.toggle('buka', buka);
        tombol.setAttribute('aria-expanded', buka);
    };
    tombol.addEventListener('click', () => atur(!menu.classList.contains('buka')));
    menu.addEventListener('click', (e) => { if (e.target.closest('a')) atur(false); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menu.classList.contains('buka')) {
            atur(false);
            tombol.focus();
        }
    });
}

// Saring makanan menurut jam datang. Tanpa JS, semua kartu tetap tampil.
function siapkanSaringJam() {
    const geser = document.getElementById('jam');
    const kartu = [...document.querySelectorAll('[data-batas]')];
    if (!geser || kartu.length === 0) return;

    const LANGKAH = 1800; // 30 menit, dalam detik
    const SEHARI = 86400;
    const bulat = (detik) => Math.floor(detik / LANGKAH) * LANGKAH;
    const awal = bulat(Date.now() / 1000);
    const akhir = Math.min(bulat(Math.max(...kartu.map((k) => Number(k.dataset.batas)))), awal + SEHARI);
    if (akhir <= awal) return; // rentang terlalu sempit untuk digeser

    const pilihan = { timeZone: 'Asia/Jakarta' };
    const tanggal = (d) => new Date(d * 1000).toLocaleDateString('id-ID', pilihan);
    const jam = (d) => new Date(d * 1000).toLocaleTimeString('id-ID', { ...pilihan, hour: '2-digit', minute: '2-digit' }).replace(':', '.');
    const tulis = (d) => d === awal ? 'Sekarang' : (tanggal(d) === tanggal(awal) ? '' : 'Besok ') + jam(d);

    const teks = document.getElementById('jamTeks');
    const hasil = document.getElementById('hasilSaring');
    const kosong = document.getElementById('saringKosong');

    function saring() {
        const datang = Number(geser.value);
        let tampil = 0;
        kartu.forEach((k) => {
            const sempat = datang === awal || Number(k.dataset.batas) >= datang;
            k.hidden = !sempat;
            if (sempat) tampil++;
        });
        teks.textContent = tulis(datang);
        geser.setAttribute('aria-valuetext', tulis(datang));
        hasil.textContent = tampil + ' makanan masih sempat diambil, dari yang paling cepat tutup';
        kosong.hidden = tampil > 0;
    }

    geser.min = awal;
    geser.max = akhir;
    geser.step = LANGKAH;
    geser.value = awal;
    document.getElementById('jamAkhir').textContent = tulis(akhir);
    document.getElementById('kotakJam').hidden = false;
    geser.addEventListener('input', saring);
    document.getElementById('saringUlang').addEventListener('click', () => { geser.value = awal; saring(); geser.focus(); });
    saring();
}

// Satu dari beberapa tombol aktif, lewat klik atau arahan kursor
function siapkanPilihSatu(tombol, atribut, saatAktif = () => {}) {
    const pilih = (aktif) => {
        tombol.forEach((t) => t.setAttribute(atribut, t === aktif));
        saatAktif(aktif);
    };
    const bisaArah = window.matchMedia('(hover: hover) and (min-width: 901px)');
    tombol.forEach((t) => {
        t.addEventListener('click', () => pilih(t));
        t.addEventListener('mouseenter', () => { if (bisaArah.matches) pilih(t); });
    });
}

// Konfirmasi dua langkah untuk form hapus dan batal.
// <form data-konfirmasi="Pertanyaan (boleh kosong)" data-ya="Ya, hapus" data-tidak="Batal">
function siapkanKonfirmasi() {
    let tutupYangTerbuka = null;

    document.querySelectorAll('form[data-konfirmasi]').forEach((form) => {
        const awal = form.querySelector('[type=submit]');
        const buat = (jenis, kelas, isi) => {
            const tombol = document.createElement('button');
            tombol.type = jenis;
            tombol.className = 'btn-kecil ' + kelas;
            tombol.textContent = isi;
            return tombol;
        };
        const ya = buat('submit', 'btn-ya', form.dataset.ya);
        const tidak = buat('button', form.dataset.konfirmasi ? 'btn-garis' : 'btn-polos', form.dataset.tidak);
        if (awal.ariaLabel) ya.setAttribute('aria-label', 'Ya, ' + awal.ariaLabel.toLowerCase());

        const kotak = document.createElement('span');
        kotak.className = 'konfirmasi';
        kotak.hidden = true;
        if (form.dataset.konfirmasi) {
            const teks = document.createElement('span');
            teks.className = 'konfirmasi-teks';
            teks.textContent = form.dataset.konfirmasi;
            kotak.append(teks);
        }
        kotak.append(ya, tidak);
        form.append(kotak);

        const tutup = () => {
            kotak.hidden = true;
            awal.hidden = false;
            tutupYangTerbuka = null;
        };
        const urung = () => { tutup(); awal.focus(); };

        awal.addEventListener('click', (e) => {
            e.preventDefault();
            if (tutupYangTerbuka) tutupYangTerbuka();
            awal.hidden = true;
            kotak.hidden = false;
            tutupYangTerbuka = tutup;
            ya.focus();
        });
        // Klik kedua dari klik ganda jatuh di tombol ini, jangan dianggap setuju
        ya.addEventListener('click', (e) => { if (e.detail > 1) e.preventDefault(); });
        tidak.addEventListener('click', urung);
        kotak.addEventListener('keydown', (e) => { if (e.key === 'Escape') urung(); });
    });
}

// Tombol "Tampilkan" pada kata sandi
function siapkanLihatSandi() {
    document.querySelectorAll('[data-lihat-sandi]').forEach((tombol) => {
        const input = document.getElementById(tombol.dataset.lihatSandi);
        tombol.hidden = false;
        tombol.addEventListener('click', () => {
            const lihat = input.type === 'password';
            input.type = lihat ? 'text' : 'password';
            tombol.textContent = lihat ? 'Sembunyikan' : 'Tampilkan';
        });
    });
}

// Halaman masuk: chip akun uji coba mengisi form
function siapkanAkunUji() {
    const kotak = document.getElementById('akunUji');
    if (!kotak) return;
    kotak.hidden = false;
    const semua = kotak.querySelectorAll('button');
    semua.forEach((tombol) => tombol.addEventListener('click', () => {
        semua.forEach((t) => t.setAttribute('aria-pressed', t === tombol));
        document.getElementById('email').value = tombol.dataset.email;
        document.getElementById('password').value = 'password123';
    }));
}

// Petunjuk panjang dan kecocokan kata sandi, dipakai di halaman daftar dan ganti sandi
function siapkanCekSandi() {
    const status = document.querySelector('[data-cek-sandi]');
    if (!status) return;
    const [sandi, ulang] = status.dataset.cekSandi.split(',').map((id) => document.getElementById(id));
    const petunjukAwal = status.textContent;

    const cek = () => {
        let isi = petunjukAwal;
        let baik = null;
        if (sandi.value && sandi.value.length < 6) {
            isi = 'Kurang ' + (6 - sandi.value.length) + ' karakter lagi.';
            baik = false;
        } else if (sandi.value && ulang.value) {
            baik = sandi.value === ulang.value;
            isi = baik ? 'Kata sandi cocok.' : 'Kata sandi belum sama.';
        } else if (sandi.value) {
            isi = 'Panjangnya cukup. Ketik sekali lagi di kolom ulangi.';
        }
        status.textContent = isi;
        status.classList.toggle('baik', baik === true);
        status.classList.toggle('kurang', baik === false);
    };
    sandi.addEventListener('input', cek);
    ulang.addEventListener('input', cek);
}

// Halaman daftar: label nama mengikuti peran
function siapkanPeran() {
    const label = document.getElementById('labelNama');
    if (!label) return;
    document.querySelectorAll('input[name=role]').forEach((radio) => radio.addEventListener('change', () => {
        label.textContent = radio.dataset.label;
        document.getElementById('nama').placeholder = radio.dataset.contoh;
    }));
}

// Halaman pesan: tombol kurang dan tambah porsi
function siapkanJumlah() {
    const input = document.getElementById('jumlah_porsi');
    if (!input) return;
    const maks = Number(input.max);
    const tombol = [...document.querySelectorAll('[data-langkah]')];
    const kirim = document.getElementById('kirimPesanan');

    const atur = (nilai) => {
        const porsi = Math.min(Math.max(Math.trunc(nilai) || 1, 1), maks);
        input.value = porsi;
        kirim.textContent = 'Pesan ' + porsi + ' porsi';
        tombol.forEach((t) => { t.disabled = Number(t.dataset.langkah) < 0 ? porsi <= 1 : porsi >= maks; });
    };
    tombol.forEach((t) => {
        t.hidden = false;
        t.addEventListener('click', () => atur(Number(input.value) + Number(t.dataset.langkah)));
    });
    input.addEventListener('change', () => atur(Number(input.value)));
    atur(Number(input.value));
}

// Halaman ulasan: kata untuk tiap bintang
function siapkanBintang() {
    const kata = document.getElementById('kataBintang');
    if (!kata) return;
    document.querySelectorAll('input[name=rating]').forEach((radio) => radio.addEventListener('change', () => {
        kata.textContent = radio.dataset.kata;
    }));
}

// Form donasi: kartu contoh ikut berubah sambil form diisi
function siapkanPratinjau() {
    const kartu = document.getElementById('pratinjau');
    if (!kartu) return;
    const form = document.getElementById('formDonasi');
    const isi = (nama) => form.elements[nama].value.trim();
    const tulis = (kunci, teks) => { kartu.querySelector('[data-isi=' + kunci + ']').textContent = teks; };
    const gambar = document.getElementById('gambarPratinjau');
    const pola = Object.entries(JSON.parse(kartu.dataset.pola));
    const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    // Sama dengan batas_ambil() di includes/tampilan.php
    const batas = (nilai) => {
        if (!nilai) return '--.--';
        const waktu = new Date(nilai);
        const besok = new Date();
        besok.setDate(besok.getDate() + 1);
        const jam = nilai.slice(11, 16).replace(':', '.');
        if (waktu.toDateString() === new Date().toDateString()) return jam;
        if (waktu.toDateString() === besok.toDateString()) return 'Besok ' + jam;
        return waktu.getDate() + ' ' + bulan[waktu.getMonth()] + ' ' + jam;
    };

    const perbarui = () => {
        const alamat = isi('alamat_ambil');
        tulis('nama', isi('nama_makanan') || 'Nama makanan');
        tulis('batas', batas(isi('batas_waktu')));
        tulis('alamat', kartu.dataset.penyedia + (alamat ? ', ' + alamat : ''));
        tulis('kondisi', isi('deskripsi'));
        tulis('porsi', (Number(isi(kartu.dataset.porsi)) || 0) + ' porsi');

        // Foto unggahan diutamakan, jadi ilustrasi hanya diganti kalau belum ada foto
        if (kartu.dataset.foto === '1' || form.elements.foto.files.length) return;
        const nama = isi('nama_makanan').toLowerCase();
        const kategori = form.querySelector('[name=kategori_id]:checked');
        const cocok = pola.find(([, p]) => new RegExp(p).test(nama));
        gambar.src = kartu.dataset.gambar.replace('JENIS', cocok ? cocok[0] : (kategori ? kategori.dataset.gambar : 'nasi'));
    };
    form.addEventListener('input', perbarui);
    setupImagePreview('foto', 'gambarPratinjau');
}

// Halaman verifikasi: isi kode dari daftar, tanpa langsung mengirim
function siapkanIsiKode() {
    document.querySelectorAll('[data-kode]').forEach((tombol) => tombol.addEventListener('click', () => {
        const input = document.getElementById('kode_pesanan');
        input.value = tombol.dataset.kode;
        input.focus();
    }));
}

// Form kategori: slug ditampilkan sambil nama diketik
function siapkanSlug() {
    const slug = document.getElementById('slug');
    const nama = document.getElementById('nama_kategori');
    const teks = document.getElementById('teksSlug');
    if (!slug || slug.dataset.tetap === '1') return;
    nama.addEventListener('input', () => {
        slug.value = nama.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        teks.textContent = slug.value || 'dibuat otomatis';
    });
}

document.addEventListener('DOMContentLoaded', function () {
    siapkanMenu();
    siapkanSaringJam();
    siapkanKonfirmasi();
    siapkanLihatSandi();
    siapkanAkunUji();
    siapkanCekSandi();
    siapkanPeran();
    siapkanJumlah();
    siapkanBintang();
    siapkanPratinjau();
    siapkanIsiKode();
    siapkanSlug();
    setupImagePreview('foto', 'preview-avatar');

    const labelSdg = document.getElementById('labelSdg');
    siapkanPilihSatu([...document.querySelectorAll('[data-sdg]')], 'aria-pressed', (t) => { labelSdg.textContent = t.dataset.sdg; });
    siapkanPilihSatu([...document.querySelectorAll('.potret')], 'aria-expanded');

    // Select yang langsung mengirim form saat diganti
    document.querySelectorAll('select[data-kirim]').forEach((select) => {
        select.addEventListener('change', () => select.form.submit());
    });

    const badge = document.getElementById('notifikasi-badge');
    if (badge) {
        setInterval(() => refreshBadge(badge), 60000);
    }
});
