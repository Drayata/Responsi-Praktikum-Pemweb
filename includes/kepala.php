<?php
// includes/kepala.php
// Bagian awal semua halaman: session, data header, flash message, dan <head>.
// Dimuat oleh header.php dan header_dashboard.php.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/notifikasi.php';
require_once __DIR__ . '/tampilan.php';

$page_title = isset($page_title) ? $page_title . ' | BagiPangan' : 'BagiPangan | Berbagi makanan surplus';
$menu_aktif = $menu_aktif ?? '';
$user = current_user();
$jumlah_notif = $user ? count_unread_notifikasi($pdo, $user['id']) : 0;

// Pesan dari halaman ini ($error) atau titipan halaman sebelumnya (flash)
$pesan_gagal = ($error ?? '') ?: ($_SESSION['flash_error'] ?? '');
$pesan_sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

// Lonceng dicetak sekali di navbar publik dan dua kali di dashboard (desktop dan HP).
// Hanya yang pertama memakai id, karena id tidak boleh kembar.
$cetak_lonceng = function (string $kelas = '', bool $utama = true) use ($jumlah_notif) { ?>
    <a href="<?= base_url('notifikasi/index.php') ?>" class="lonceng <?= $kelas ?>" aria-label="Notifikasi<?= $jumlah_notif > 0 ? ", $jumlah_notif belum dibaca" : '' ?>">
        <?= ikon('lonceng', 23) ?>
        <span <?= $utama ? 'id="notifikasi-badge"' : '' ?> class="lonceng-angka" data-url="<?= base_url('notifikasi/refresh.php') ?>" <?= $jumlah_notif > 0 ? '' : 'hidden' ?>><?= $jumlah_notif ?></span>
    </a>
<?php };

$cetak_pesan = function () use ($pesan_gagal, $pesan_sukses) {
    if ($pesan_gagal !== '') { ?>
        <p class="pesan pesan-gagal" role="alert"><?= htmlspecialchars($pesan_gagal) ?></p>
    <?php }
    if ($pesan_sukses !== '') { ?>
        <p class="pesan pesan-sukses" role="status"><?= htmlspecialchars($pesan_sukses) ?></p>
    <?php }
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= aset('img/makanan-nasi.svg') ?>">
    <link rel="preload" href="<?= base_url('assets/fonts/anton.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= base_url('assets/fonts/plus-jakarta-sans.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= aset('css/style.css') ?>">
    <noscript><style>.menu-hp { display: block; } .tombol-menu { display: none !important; }</style></noscript>
</head>
<body>
