<?php
// profil/index.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_login();

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$profile = $stmt->fetch();

if (!$profile) {
    header("Location: " . base_url('auth/logout.php'));
    exit;
}

$dashboard = punya_dashboard($profile);

// Ringkasan pesanan untuk penerima
if (!$dashboard) {
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(p.status = 'menunggu'), 0) AS aktif,
               COALESCE(SUM(IF(p.status = 'selesai', p.jumlah_porsi, 0)), 0) AS diambil,
               COALESCE(SUM(p.status = 'selesai' AND ul.id IS NULL), 0) AS belum_diulas,
               MAX(IF(p.status = 'selesai' AND ul.id IS NULL, p.id, NULL)) AS id_belum_diulas
        FROM pesanan p
        LEFT JOIN ulasan ul ON ul.pesanan_id = p.id
        WHERE p.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $ringkas = $stmt->fetch();
}

$page_title = 'Profil Saya';
if ($dashboard) {
    $judul = ['Profil', 'saya']; // di layout publik, judulnya nama pengguna
}
require_once path_header();

$tag_nama = $dashboard ? 'h2' : 'h1';
$sebutan = ['penerima' => 'Penerima makanan', 'penyedia' => 'Penyedia makanan', 'admin' => 'Admin'][$profile['role']];
?>

<div class="wadah isi">
    <section class="kartu profil">
        <div class="profil-foto"><?= avatar($profile['foto'], $profile['nama']) ?></div>
        <div class="profil-isi">
            <div>
                <<?= $tag_nama ?>><?= htmlspecialchars($profile['nama']) ?></<?= $tag_nama ?>>
                <p><?= $sebutan ?>, bergabung sejak <?= tanggal_panjang($profile['created_at']) ?></p>
            </div>
            <dl class="data-diri">
                <div><dt>Email</dt><dd><?= htmlspecialchars($profile['email']) ?></dd></div>
                <div><dt>WhatsApp</dt><dd><?= htmlspecialchars(format_hp($profile['no_hp'])) ?></dd></div>
                <div class="selebar"><dt>Alamat</dt><dd><?= nl2br(htmlspecialchars($profile['alamat'])) ?></dd></div>
            </dl>
            <div class="baris-tombol">
                <a href="edit.php" class="btn btn-oranye">Ubah profil</a>
                <a href="ganti-password.php" class="btn btn-garis">Ganti kata sandi</a>
            </div>
        </div>
    </section>

    <?php if (!$dashboard): ?>
        <div class="kisi-3">
            <article class="kartu ringkas">
                <h2 class="label-kartu">Pesanan aktif</h2>
                <div><span class="anton"><?= $ringkas['aktif'] ?></span><?php if ($ringkas['aktif'] > 0): ?><a href="<?= base_url('pesanan/riwayat.php') ?>">Lihat kode</a><?php endif; ?></div>
            </article>
            <article class="kartu ringkas">
                <h2 class="label-kartu">Porsi sudah diambil</h2>
                <div><span class="anton"><?= $ringkas['diambil'] ?></span><a href="<?= base_url('pesanan/riwayat.php') ?>">Lihat riwayat</a></div>
            </article>
            <article class="kartu ringkas">
                <h2 class="label-kartu">Menunggu ulasan</h2>
                <div><span class="anton"><?= $ringkas['belum_diulas'] ?></span><?php if ($ringkas['belum_diulas'] > 0): ?><a href="<?= base_url('ulasan/tambah.php?pesanan_id=' . $ringkas['id_belum_diulas']) ?>">Beri ulasan</a><?php endif; ?></div>
            </article>
        </div>
    <?php endif; ?>
</div>

<?php require_once path_footer(); ?>
