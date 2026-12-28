<?php
// admin/index.php - Dashboard Admin
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_login();
require_role('admin');

$page_title = 'Panel Admin';
$menu_aktif = 'ringkasan';
$judul = ['Ringkasan', 'hari ini'];
$subjudul = HARI[(int)date('w')] . ', ' . tanggal_panjang('now');

// Statistik untuk dashboard admin
try {
    $total_users = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_penyedia = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'penyedia'")->fetchColumn();
    $total_penerima = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'penerima'")->fetchColumn();
    $total_donasi = (int)$pdo->query("SELECT COUNT(*) FROM donasi")->fetchColumn();
    $donasi_aktif = (int)$pdo->query("SELECT COUNT(*) FROM donasi WHERE status = 'tersedia' AND batas_waktu > NOW()")->fetchColumn();
    $jumlah_status = $pdo->query("SELECT status, COUNT(*) FROM pesanan GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
    $total_ulasan = (int)$pdo->query("SELECT COUNT(*) FROM ulasan")->fetchColumn();
    $avg_rating = (float)$pdo->query("SELECT COALESCE(AVG(rating), 0) FROM ulasan")->fetchColumn();
} catch (Exception $e) {
    $total_users = $total_penyedia = $total_penerima = 0;
    $total_donasi = $donasi_aktif = 0;
    $jumlah_status = [];
    $total_ulasan = $avg_rating = 0;
}
$total_pesanan = array_sum($jumlah_status);

// Bagian bar status pesanan: jumlah, keterangan, warna
$bagian_status = [
    [$jumlah_status['selesai'] ?? 0, 'selesai', 'leaf'],
    [$jumlah_status['menunggu'] ?? 0, 'menunggu diambil', 'mustard'],
    [$jumlah_status['dibatalkan'] ?? 0, 'dibatalkan', 'rust'],
];
// Hanya ditampilkan kalau ada, supaya jumlahnya tetap pas
if (!empty($jumlah_status['kedaluwarsa'])) {
    $bagian_status[] = [$jumlah_status['kedaluwarsa'], 'kedaluwarsa', 'brown'];
}

require_once __DIR__ . '/../includes/header_dashboard.php';
?>

<div class="kisi-ringkasan">
    <a href="users.php" class="kartu kotak-ringkasan">
        <h2 class="label-kartu">Pengguna</h2>
        <div>
            <div class="anton"><?= angka($total_users) ?></div>
            <p><?= angka($total_penyedia) ?> penyedia, <?= angka($total_penerima) ?> penerima</p>
        </div>
    </a>
    <a href="donasi.php" class="kartu kotak-ringkasan latar-oranye">
        <h2 class="label-kartu">Donasi</h2>
        <div>
            <div class="anton"><?= angka($total_donasi) ?></div>
            <p><?= angka($donasi_aktif) ?> masih aktif</p>
        </div>
    </a>
    <article class="kartu kotak-ringkasan">
        <h2 class="label-kartu">Pesanan</h2>
        <div>
            <div class="anton"><?= angka($total_pesanan) ?></div>
            <p><?= angka($jumlah_status['selesai'] ?? 0) ?> selesai diambil</p>
        </div>
    </article>
    <article class="kartu kotak-ringkasan">
        <h2 class="label-kartu">Ulasan</h2>
        <div>
            <div class="anton"><?= angka($total_ulasan) ?></div>
            <p><?= $total_ulasan > 0 ? 'Rating ' . angka($avg_rating) . ' dari 5' : 'Belum ada rating' ?></p>
        </div>
    </article>
</div>

<section class="kartu panel status-pesanan">
    <h2>Status <?= angka($total_pesanan) ?> pesanan</h2>
    <div class="pita<?= $total_pesanan === 0 ? ' pita-kosong' : '' ?>" aria-hidden="true">
        <?php foreach ($bagian_status as [$jumlah, , $warna]): if ($jumlah > 0): ?>
            <span style="--n: <?= $jumlah ?>; --warna: var(--<?= $warna ?>)"></span>
        <?php endif; endforeach; ?>
    </div>
    <div class="legenda">
        <?php foreach ($bagian_status as [$jumlah, $keterangan, $warna]): ?>
            <span><i style="--warna: var(--<?= $warna ?>)" aria-hidden="true"></i><span><strong><?= angka($jumlah) ?></strong> <?= $keterangan ?></span></span>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer_dashboard.php'; ?>
