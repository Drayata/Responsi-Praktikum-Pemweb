<?php
// includes/header.php
// Layout publik: tamu, penerima, serta beranda dan dampak untuk semua role
require __DIR__ . '/kepala.php';

// Menu utama. Fitur dashboard sengaja tidak muncul di sini.
$menu = ['makanan' => ['Makanan', 'index.php#makanan']];
if ($user && $user['role'] === 'penerima') {
    $menu['pesanan'] = ['Pesanan saya', 'pesanan/riwayat.php'];
}
$menu['dampak'] = ['Dampak', 'dampak/index.php'];
$dashboard = punya_dashboard($user);
?>
<div class="halaman">
<header class="nav-publik">
    <div class="wadah nav-baris">
        <a href="<?= base_url('index.php') ?>" class="logo">BagiPangan</a>
        <nav class="nav-utama" aria-label="Navigasi utama">
            <?php foreach ($menu as $kunci => [$teks, $tujuan]): ?>
                <a href="<?= base_url($tujuan) ?>"<?= aktif($menu_aktif === $kunci) ?>><?= $teks ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="nav-akun">
            <?php if (!$user): ?>
                <a href="<?= base_url('auth/login.php') ?>" class="tautan-akun hanya-desktop">Masuk</a>
                <a href="<?= base_url('auth/register.php') ?>" class="btn btn-garis btn-nav hanya-desktop">Daftar</a>
            <?php elseif ($dashboard): ?>
                <a href="<?= url_dashboard($user) ?>" class="btn btn-hitam btn-nav hanya-desktop">Dashboard</a>
            <?php else: ?>
                <?php $cetak_lonceng(); ?>
                <a href="<?= base_url('profil/index.php') ?>" class="btn-kecil btn-garis nama-akun hanya-desktop" aria-label="Profil <?= htmlspecialchars($user['nama']) ?>"><span><?= htmlspecialchars(strtok($user['nama'], ' ')) ?></span></a>
                <a href="<?= base_url('auth/logout.php') ?>" class="tautan-akun hanya-desktop">Keluar</a>
            <?php endif; ?>
            <button type="button" id="navToggle" class="tombol-menu" aria-label="Menu" aria-expanded="false" aria-controls="mobileMenu">
                <svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" fill="none" aria-hidden="true"><path class="ikon-buka" d="M4 8h16M4 16h16"></path><path class="ikon-tutup" d="M6 6l12 12M18 6L6 18"></path></svg>
            </button>
        </div>
    </div>
    <nav id="mobileMenu" class="wadah menu-hp" aria-label="Menu">
        <?php foreach ($menu as $kunci => [$teks, $tujuan]): ?>
            <a href="<?= base_url($tujuan) ?>"<?= aktif($menu_aktif === $kunci) ?>><?= $teks ?></a>
        <?php endforeach; ?>
        <?php if (!$user): ?>
            <a href="<?= base_url('auth/login.php') ?>">Masuk</a>
            <a href="<?= base_url('auth/register.php') ?>">Daftar</a>
        <?php else: ?>
            <?php if ($dashboard): ?>
                <a href="<?= url_dashboard($user) ?>">Dashboard</a>
            <?php else: ?>
                <a href="<?= base_url('profil/index.php') ?>">Profil</a>
            <?php endif; ?>
            <a href="<?= base_url('auth/logout.php') ?>">Keluar</a>
        <?php endif; ?>
    </nav>
</header>

<?php if ($pesan_gagal !== '' || $pesan_sukses !== ''): ?>
    <div class="wadah wadah-pesan"><?php $cetak_pesan(); ?></div>
<?php endif; ?>

<main>
<?php if (!empty($judul)): ?>
    <div class="wadah judul-halaman">
        <h1><?= judul($judul) ?></h1>
        <?php if (!empty($subjudul)): ?><p><?= htmlspecialchars($subjudul) ?></p><?php endif; ?>
    </div>
<?php endif; ?>
