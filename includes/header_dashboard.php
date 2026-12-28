<?php
// includes/header_dashboard.php
// Layout dashboard untuk penyedia dan admin.
// Halaman mengisi $judul (wajib), $subjudul, dan $menu_aktif sebelum memuat file ini.
require __DIR__ . '/kepala.php';

if ($user['role'] === 'admin') {
    $nama_panel = 'Panel admin';
    $menu = [
        'ringkasan' => ['Ringkasan', 'admin/index.php'],
        'pengguna'  => ['Pengguna', 'admin/users.php'],
        'donasi'    => ['Donasi', 'admin/donasi.php'],
        'kategori'  => ['Kategori', 'admin/kategori.php'],
    ];
    $menunggu = 0;
    $nama_akun = strtok($user['nama'], ' ');
} else {
    $nama_panel = 'Dashboard penyedia';
    $menu = [
        'donasi'     => ['Donasi saya', 'donasi/riwayat.php'],
        'verifikasi' => ['Verifikasi', 'pesanan/verifikasi.php'],
    ];
    $menunggu = jumlah_menunggu($pdo, $user['id']);
    $nama_akun = $user['nama'];
}
?>
<div class="ruang">
<div class="sisi">
    <aside class="papan">
        <div class="papan-atas">
            <a href="<?= url_dashboard($user) ?>" class="papan-logo">BagiPangan<span><?= $nama_panel ?></span></a>
            <?php $cetak_lonceng('hanya-hp', false); ?>
            <button type="button" id="navToggle" class="tombol-menu" aria-label="Menu akun" aria-expanded="false" aria-controls="mobileMenu">
                <svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" fill="none" aria-hidden="true"><path class="ikon-buka" d="M4 8h16M4 16h16"></path><path class="ikon-tutup" d="M6 6l12 12M18 6L6 18"></path></svg>
            </button>
        </div>
        <nav id="mobileMenu" class="menu-hp" aria-label="Menu akun">
            <a href="<?= base_url('profil/index.php') ?>">Profil</a>
            <a href="<?= base_url('index.php') ?>">Lihat situs</a>
            <a href="<?= base_url('auth/logout.php') ?>">Keluar</a>
        </nav>
        <nav class="papan-menu" aria-label="<?= $nama_panel ?>">
            <?php foreach ($menu as $kunci => [$teks, $tujuan]): ?>
                <a href="<?= base_url($tujuan) ?>"<?= aktif($menu_aktif === $kunci) ?>>
                    <?= ikon($kunci) ?>
                    <span><?= $teks ?></span>
                    <?php if ($kunci === 'verifikasi' && $menunggu > 0): ?>
                        <span class="papan-angka" aria-label="<?= $menunggu ?> menunggu diambil"><?= $menunggu ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <a href="<?= base_url('index.php') ?>" class="btn-kecil lihat-situs">Lihat situs</a>
    </aside>
</div>
<main class="isi-dashboard">
    <header class="kepala-isi">
        <div>
            <h1><?= judul($judul) ?></h1>
            <?php if (!empty($subjudul)): ?><p><?= htmlspecialchars($subjudul) ?></p><?php endif; ?>
        </div>
        <div class="nav-akun hanya-desktop">
            <?php $cetak_lonceng(); ?>
            <a href="<?= base_url('profil/index.php') ?>" class="btn-kecil btn-garis nama-akun" aria-label="Profil <?= htmlspecialchars($user['nama']) ?>"><span><?= htmlspecialchars($nama_akun) ?></span></a>
            <a href="<?= base_url('auth/logout.php') ?>" class="tautan-akun">Keluar</a>
        </div>
    </header>
    <?php $cetak_pesan(); ?>
