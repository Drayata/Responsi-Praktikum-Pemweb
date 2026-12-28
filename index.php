<?php
// index.php - Halaman Utama Dinamis BagiPangan
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/tampilan.php';

$user = current_user();

// Ambil kategori dari database
$kategori_list = [];
try {
    $kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY id ASC")->fetchAll();
} catch (Exception $e) {
    // Fallback jika query error
}

// Search & Filter handling
$search = trim($_GET['search'] ?? '');
$kategori_filter = $_GET['kategori'] ?? '';

// Build query with search and filter
$where_conditions = ["d.status = 'tersedia'", "d.batas_waktu > NOW()"];
$params = [];

if ($search !== '') {
    $where_conditions[] = "(d.nama_makanan LIKE ? OR d.deskripsi LIKE ? OR u.nama LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if ($kategori_filter !== '') {
    $where_conditions[] = "k.nama_kategori = ?";
    $params[] = $kategori_filter;
}

$where_sql = implode(' AND ', $where_conditions);

// Ambil donasi aktif dari database + rating ulasan
$donasi_list = [];
$total_terselamatkan = 0;
$total_penyedia = 0;
$total_penerima = 0;
try {
    $sql = "SELECT d.*, k.nama_kategori, k.slug, u.nama AS nama_penyedia,
                   COALESCE(ROUND(AVG(ul.rating), 1), 0) AS avg_rating,
                   COUNT(ul.id) AS review_count
            FROM donasi d 
            JOIN kategori k ON d.kategori_id = k.id 
            JOIN users u ON d.user_id = u.id
            LEFT JOIN pesanan p ON p.donasi_id = d.id AND p.status = 'selesai'
            LEFT JOIN ulasan ul ON ul.pesanan_id = p.id
            WHERE $where_sql 
            GROUP BY d.id, k.nama_kategori, k.slug, u.nama
            ORDER BY d.batas_waktu ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $donasi_list = $stmt->fetchAll();
    
    // Hitung statistik riil dari database
    $total_terselamatkan = (int)$pdo->query("SELECT COALESCE(SUM(jumlah_porsi), 0) FROM pesanan WHERE status = 'selesai'")->fetchColumn();
    $total_penyedia = (int)$pdo->query("SELECT COUNT(DISTINCT user_id) FROM donasi")->fetchColumn();
    $total_penerima = (int)$pdo->query("SELECT COUNT(DISTINCT user_id) FROM pesanan WHERE status = 'selesai'")->fetchColumn();
} catch (Exception $e) {
    // Fallback jika database belum ada data
}

$role = $user['role'] ?? 'tamu';
$menyaring = $search !== '' || $kategori_filter !== '';

// Tombol kedua di hero, dipakai lagi di penutup
[$teks_ajakan, $url_ajakan] = [
    'tamu'     => ['Jadi penyedia', 'auth/register.php?role=penyedia'],
    'penerima' => ['Pesanan saya', 'pesanan/riwayat.php'],
    'penyedia' => ['Bagikan makanan', 'donasi/tambah.php'],
    'admin'    => ['Buka panel admin', 'admin/index.php'],
][$role];

// Cerita contoh, bukan data dari database: berkas, warna latar, nama, isi
$cerita_list = [
    ['orang-bu-tin', '#C8431A', 'Bu Tin, penjual soto', 'Sisa soto tiap malam kini sampai ke mahasiswa sekitar kampus, bukan ke tempat sampah.'],
    ['orang-rani', '#f2b134', 'Rani, mahasiswa', 'Dua kali seminggu ambil makan malam gratis di akhir bulan. Uangnya cukup untuk buku.'],
    ['orang-panti', '#6a8f3a', 'Panti Harapan', 'Roti dari toko sekitar rutin datang tiap sore dan dinikmati anak-anak panti.'],
    ['orang-toko-roti', '#7a3b1d', 'Toko Roti Kenanga', 'Roti yang tersisa hari ini ditandai di BagiPangan. Biasanya habis dalam satu jam.'],
    ['orang-pak-darmo', '#2f5a2c', 'Pak Darmo, penjual buah', 'Buah yang kurang cantik tetap enak. Sekarang tidak ada lagi yang dibuang.'],
    ['orang-rw05', '#FF6B3D', 'Komunitas RW 05', 'Warga membuka titik ambil di balai RW untuk makanan hasil donasi.'],
    ['orang-mbak-rina', '#d9902a', 'Dapur Mbak Rina', 'Kue basah dari pesanan yang batal tidak lagi mubazir.'],
];

$menu_aktif = 'makanan';
require_once __DIR__ . '/includes/header.php';
?>

<section class="wadah hero">
    <h1 class="sr">BagiPangan</h1>
    <div class="hero-susun">
        <img class="hero-bagi" src="<?= aset('img/huruf-bagi.svg') ?>" width="577" height="305" alt="">
        <div class="hero-teks">
            <p>Makanan layak makan dari kafe, katering, dan dapur rumah dibagikan ke orang yang membutuhkan, sebelum terbuang.</p>
            <div class="baris-tombol">
                <a class="btn btn-oranye" href="#makanan">Cari makanan</a>
                <a class="btn btn-garis" href="<?= base_url($url_ajakan) ?>"><?= $teks_ajakan ?></a>
            </div>
        </div>
        <img class="hero-pangan" src="<?= aset('img/huruf-pangan.svg') ?>" width="1021" height="305" alt="">
    </div>
</section>

<section id="makanan" class="wadah bagian">
    <div class="kepala-bagian">
        <h2>Makanan tersedia <span class="aksen">hari ini</span></h2>
        <p>Pilih jam kamu bisa datang. Yang tampil hanya makanan yang masih sempat diambil.</p>
    </div>

    <div class="kartu saring">
        <!-- Penggeser baru ditampilkan script.js, karena tanpa JavaScript tidak berfungsi -->
        <div id="kotakJam" class="saring-jam" hidden>
            <label for="jam">Saya bisa ambil jam <output id="jamTeks" class="anton" for="jam">Sekarang</output></label>
            <input type="range" id="jam" autocomplete="off">
            <div class="saring-ujung" aria-hidden="true"><span>Sekarang</span><span id="jamAkhir"></span></div>
        </div>
        <div>
            <form method="GET" action="index.php#makanan" role="search">
                <?php if ($kategori_filter !== ''): ?>
                    <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori_filter) ?>">
                <?php endif; ?>
                <label for="cari" class="sr">Cari makanan atau penyedia</label>
                <input type="search" id="cari" name="search" class="masukan masukan-cari" placeholder="Cari makanan atau penyedia" value="<?= htmlspecialchars($search) ?>">
            </form>
            <div class="chip-baris" role="group" aria-label="Kategori">
                <a href="<?= htmlspecialchars('index.php' . kueri(['search' => $search])) ?>#makanan" class="btn-kecil btn-garis"<?= $kategori_filter === '' ? ' aria-current="true"' : '' ?>>Semua</a>
                <?php foreach ($kategori_list as $kat): ?>
                    <a href="<?= htmlspecialchars('index.php' . kueri(['search' => $search, 'kategori' => $kat['nama_kategori']])) ?>#makanan" class="btn-kecil btn-garis"<?= $kategori_filter === $kat['nama_kategori'] ? ' aria-current="true"' : '' ?>><?= htmlspecialchars($kat['nama_kategori']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($donasi_list)): ?>
        <p id="hasilSaring" class="hasil-saring" role="status"><?= count($donasi_list) ?> makanan masih sempat diambil, dari yang paling cepat tutup</p>
        <div class="kisi-makanan">
            <?php foreach ($donasi_list as $d): ?>
                <article class="kartu makanan" data-batas="<?= strtotime($d['batas_waktu']) ?>">
                    <div class="gambar">
                        <img src="<?= htmlspecialchars(gambar_makanan($d['foto'], $d['nama_makanan'], $d['slug'])) ?>" alt="" loading="lazy">
                    </div>
                    <div class="makanan-isi">
                        <div class="makanan-kepala">
                            <h3><?= htmlspecialchars($d['nama_makanan']) ?></h3>
                            <div class="batas"><small>Ambil sebelum</small> <strong class="anton"><?= batas_ambil($d['batas_waktu']) ?></strong></div>
                        </div>
                        <p><?= htmlspecialchars($d['nama_penyedia'] . ', ' . $d['alamat_ambil']) ?></p>
                        <div class="makanan-kaki">
                            <div class="makanan-porsi">
                                <strong><?= $d['porsi_tersisa'] ?> porsi</strong> tersisa dari <?= $d['porsi_awal'] ?>
                                <div class="batang" aria-hidden="true"><span style="--isi: <?= round($d['porsi_tersisa'] / max($d['porsi_awal'], 1) * 100) ?>%"></span></div>
                            </div>
                            <?php if (!punya_dashboard($user)): ?>
                                <a href="<?= base_url($user ? 'pesanan/buat.php?id=' . $d['id'] : 'auth/login.php') ?>" class="btn-kecil btn-hitam" aria-label="Pesan <?= htmlspecialchars($d['nama_makanan']) ?>">Pesan</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div id="saringKosong" class="kartu kosong" hidden>
            <h3>Tidak ada makanan yang cocok</h3>
            <p>Coba jam yang lebih awal, kategori lain, atau hapus kata pencarian.</p>
            <button type="button" id="saringUlang" class="btn btn-oranye">Tampilkan semua</button>
        </div>
    <?php elseif ($menyaring): ?>
        <p class="hasil-saring" role="status">0 makanan masih sempat diambil, dari yang paling cepat tutup</p>
        <div class="kartu kosong">
            <h3>Tidak ada makanan yang cocok</h3>
            <p>Coba kategori lain atau hapus kata pencarian.</p>
            <a href="index.php#makanan" class="btn btn-oranye">Tampilkan semua</a>
        </div>
    <?php else: ?>
        <div class="kartu kosong kosong-hari-ini">
            <h3>Belum ada makanan hari ini</h3>
            <p>Donasi baru bisa muncul kapan saja. Coba cek lagi nanti, terutama menjelang malam.</p>
            <a href="<?= base_url($url_ajakan) ?>" class="btn btn-garis"><?= $teks_ajakan ?></a>
        </div>
    <?php endif; ?>
</section>

<section class="adegan" aria-label="Gerakan BagiPangan">
    <img src="<?= aset('img/makan-bersama.svg') ?>" alt="" loading="lazy">
    <div class="adegan-teks">
        <button type="button" aria-pressed="true" data-sdg="SDG 2: Tanpa kelaparan">Berbagi</button>
        <button type="button" aria-pressed="false" data-sdg="SDG 12: Konsumsi dan produksi bertanggung jawab">Bukan membuang</button>
        <button type="button" aria-pressed="false" data-sdg="SDG 13: Penanganan perubahan iklim">Selamatkan pangan</button>
        <p id="labelSdg" role="status">SDG 2: Tanpa kelaparan</p>
    </div>
</section>

<section id="dampak" class="wadah bagian bagian-atas">
    <div class="kepala-bagian">
        <h2>Dampak kita <span class="aksen">nyata</span></h2>
        <p>Setiap pesanan yang diambil di Purwokerto tercatat sebagai porsi yang terselamatkan.</p>
    </div>
    <div class="kisi-3">
        <article class="kartu statistik">
            <h3 class="label-kartu">Porsi terselamatkan</h3>
            <div>
                <div class="anton"><?= angka($total_terselamatkan) ?></div>
                <p>Bertambah setiap kali pesanan selesai diambil.</p>
            </div>
        </article>
        <article class="kartu statistik">
            <h3 class="label-kartu">Penyedia bergabung</h3>
            <div>
                <div class="anton"><?= angka($total_penyedia) ?></div>
                <p>Katering, toko roti, warung, dan dapur rumah.</p>
            </div>
        </article>
        <article class="kartu statistik">
            <h3 class="label-kartu">Penerima terlayani</h3>
            <div>
                <div class="anton"><?= angka($total_penerima) ?></div>
                <p>Mahasiswa, warga, dan panti yang mengambil makanan.</p>
            </div>
        </article>
    </div>
    <div class="tengah"><a href="<?= base_url('dampak/index.php') ?>" class="btn btn-garis">Lihat dampak lengkap</a></div>
</section>

<section id="cerita" class="wadah bagian">
    <div class="kepala-bagian">
        <h2>Cerita dari <span class="aksen">komunitas</span></h2>
        <p>Pilih satu orang untuk membaca ceritanya. Semua cerita ini contoh.</p>
    </div>
    <div class="cerita">
        <?php foreach ($cerita_list as $i => [$berkas, $latar, $nama, $isi]): ?>
            <button type="button" class="potret" style="--latar: <?= $latar ?>" aria-expanded="<?= $i === 1 ? 'true' : 'false' ?>">
                <img src="<?= aset("img/$berkas.svg") ?>" alt="" loading="lazy">
                <span class="potret-isi"><strong><?= $nama ?></strong><span><?= $isi ?></span></span>
            </button>
        <?php endforeach; ?>
    </div>
</section>

<section class="penutup">
    <div>
        <?php if (in_array($role, ['tamu', 'penyedia'], true)): ?>
            <h2>Ada makanan lebih di dapurmu?</h2>
            <p>Tulis nama makanannya, jumlah porsi, dan jam ambilnya. Penerima di sekitarmu bisa langsung memesan.</p>
        <?php else: ?>
            <h2>Terima kasih sudah ikut berbagi</h2>
            <p>Setiap porsi yang diambil berarti satu porsi tidak jadi sampah.</p>
        <?php endif; ?>
        <a href="<?= base_url($url_ajakan) ?>" class="btn btn-hitam"><?= $teks_ajakan ?></a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
