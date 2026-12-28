<?php
// donasi/riwayat.php - Daftar donasi milik penyedia
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_role(['penyedia', 'admin'], base_url('index.php'));

$user_id = $_SESSION['user_id'];

// Admin mengelola semua donasi di panelnya sendiri.
// Flash message tidak hilang, karena baru dibaca saat header dimuat.
if ($_SESSION['user_role'] === 'admin') {
    header('Location: ' . base_url('admin/donasi.php'));
    exit;
}

// Hanya empat status yang sah, selain itu tampilkan semua
$status_filter = $_GET['status'] ?? '';
if (!is_string($status_filter) || !isset(STATUS_DONASI[$status_filter])) {
    $status_filter = '';
}

$stmt = $pdo->prepare("SELECT d.*, k.nama_kategori, k.slug
        FROM donasi d
        JOIN kategori k ON d.kategori_id = k.id
        WHERE d.user_id = ? AND " . syarat_status($status_filter) . "
        ORDER BY d.created_at DESC, d.id DESC");
$stmt->execute([$user_id]);
$donasi_list = $stmt->fetchAll();

// Tiga angka di atas tidak ikut tersaring
$stmt = $pdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(" . syarat_status('tersedia') . "), 0) AS aktif FROM donasi d WHERE d.user_id = ?");
$stmt->execute([$user_id]);
$jumlah = $stmt->fetch();
$jumlah_menunggu = jumlah_menunggu($pdo, $user_id);

$page_title = 'Donasi Saya';
$menu_aktif = 'donasi';
$judul = ['Donasi', 'saya'];
require_once __DIR__ . '/../includes/header_dashboard.php';
?>

<div class="kisi-angka">
    <section class="kartu kotak-angka latar-mustard">
        <h2 class="label-kartu">Menunggu diambil</h2>
        <div><span class="anton"><?= $jumlah_menunggu ?></span><a href="<?= base_url('pesanan/verifikasi.php') ?>" class="hanya-desktop">Verifikasi</a></div>
    </section>
    <section class="kartu kotak-angka">
        <h2 class="label-kartu">Donasi aktif</h2>
        <div><span class="anton"><?= $jumlah['aktif'] ?></span></div>
    </section>
    <section class="kartu kotak-angka">
        <h2 class="label-kartu">Total donasi</h2>
        <div><span class="anton"><?= $jumlah['total'] ?></span></div>
    </section>
</div>

<?php if ((int)$jumlah['total'] === 0): ?>
    <div class="kartu kosong">
        <h2>Belum ada donasi</h2>
        <p>Punya makanan lebih hari ini? Bagikan sebelum terbuang.</p>
        <a href="tambah.php" class="btn btn-oranye">Buat donasi pertama</a>
    </div>
<?php else: ?>
    <div class="alat">
        <div class="chip-baris" role="group" aria-label="Saring status">
            <a href="riwayat.php" class="btn-kecil btn-garis"<?= $status_filter === '' ? ' aria-current="true"' : '' ?>>Semua</a>
            <?php foreach (STATUS_DONASI as $nilai => $label): ?>
                <a href="riwayat.php?status=<?= $nilai ?>" class="btn-kecil btn-garis"<?= $status_filter === $nilai ? ' aria-current="true"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </div>
        <a href="tambah.php" class="btn btn-oranye">Tambah donasi</a>
    </div>

    <?php if (empty($donasi_list)): ?>
        <div class="kartu kosong">
            <h2>Tidak ada donasi berstatus <?= strtolower(STATUS_DONASI[$status_filter]) ?></h2>
            <p>Pilih status lain atau lihat semuanya.</p>
            <a href="riwayat.php" class="btn btn-garis">Tampilkan semua</a>
        </div>
    <?php else: ?>
        <div class="kartu kartu-tabel">
            <table class="tabel tabel-donasi">
                <thead>
                    <tr>
                        <th scope="col">Makanan</th>
                        <th scope="col">Porsi tersisa</th>
                        <th scope="col">Ambil sebelum</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="sel-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($donasi_list as $d): $nama = htmlspecialchars($d['nama_makanan']); ?>
                        <tr>
                            <th scope="row">
                                <div class="sel-makanan">
                                    <div class="gambar gambar-kecil"><img src="<?= htmlspecialchars(gambar_makanan($d['foto'], $d['nama_makanan'], $d['slug'])) ?>" alt="" loading="lazy"></div>
                                    <div><strong><?= $nama ?></strong><span class="redup kecil"><?= htmlspecialchars($d['nama_kategori']) ?></span></div>
                                </div>
                            </th>
                            <td>
                                <strong><?= $d['porsi_tersisa'] ?></strong> dari <?= $d['porsi_awal'] ?>
                                <div class="batang" aria-hidden="true"><span style="--isi: <?= round($d['porsi_tersisa'] / max($d['porsi_awal'], 1) * 100) ?>%"></span></div>
                            </td>
                            <td><small>Ambil sebelum</small><span class="jam"><?= jam($d['batas_waktu']) ?></span><span><?= hari_relatif($d['batas_waktu']) ?></span></td>
                            <td><?= badge_status(status_donasi($d)) ?></td>
                            <td>
                                <div class="aksi">
                                    <a href="edit.php?id=<?= $d['id'] ?>" class="btn-kecil btn-garis" aria-label="Ubah <?= $nama ?>">Ubah</a>
                                    <form method="POST" action="hapus.php" data-konfirmasi="" data-ya="Ya, hapus" data-tidak="Batal">
                                        <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                        <button type="submit" class="btn-kecil btn-hapus" aria-label="Hapus <?= $nama ?>">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="catatan-tabel">Menghapus donasi juga menghapus pesanan dan ulasannya.</p>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer_dashboard.php'; ?>
