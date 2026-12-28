<?php
// pesanan/riwayat.php - Riwayat pesanan penerima
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/notifikasi.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_login();
require_role('penerima');

$page_title = 'Pesanan Saya';
$menu_aktif = 'pesanan';
$judul = ['Pesanan', 'saya'];
$subjudul = 'Tunjukkan kodenya ke penyedia sebelum batas waktu.';
$user = current_user();

// Proses batalkan pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batalkan_id'])) {
    $pesanan_id = (int)$_POST['batalkan_id'];

    // Ambil info pesanan untuk restore porsi dan notifikasi
    $stmt = $pdo->prepare("SELECT p.*, d.nama_makanan, d.user_id AS penyedia_id, d.porsi_tersisa FROM pesanan p JOIN donasi d ON p.donasi_id = d.id WHERE p.id = ? AND p.user_id = ?");
    $stmt->execute([$pesanan_id, $user['id']]);
    $pesanan = $stmt->fetch();

    if ($pesanan && $pesanan['status'] === 'menunggu') {
        try {
            // Transaksi: status berubah DAN porsi kembali, atau batal dua-duanya
            $pdo->beginTransaction();

            // Batalkan pesanan, hanya jika masih menunggu
            $stmt = $pdo->prepare("UPDATE pesanan SET status = 'dibatalkan' WHERE id = ? AND status = 'menunggu'");
            $stmt->execute([$pesanan_id]);

            // Tidak ada baris berubah = pesanan sudah dibatalkan atau diverifikasi
            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Pesanan tidak bisa dibatalkan.';
                header('Location: ' . base_url('pesanan/riwayat.php'));
                exit;
            }

            // Donasi yang habis karena porsinya 0 dibuka lagi
            $stmt = $pdo->prepare("UPDATE donasi SET status = 'tersedia' WHERE id = ? AND status = 'habis' AND porsi_tersisa = 0");
            $stmt->execute([$pesanan['donasi_id']]);

            // Kembalikan porsi ke donasi
            $stmt = $pdo->prepare("UPDATE donasi SET porsi_tersisa = porsi_tersisa + ? WHERE id = ?");
            $stmt->execute([$pesanan['jumlah_porsi'], $pesanan['donasi_id']]);

            $pdo->commit();

            // Notifikasi ke penyedia
            if (!empty($pesanan['penyedia_id'])) {
                kirim_notifikasi($pdo, $pesanan['penyedia_id'],
                    'Pesanan dibatalkan',
                    $user['nama'] . ' membatalkan ' . $pesanan['jumlah_porsi'] . ' porsi ' . $pesanan['nama_makanan'] . '.',
                    base_url('pesanan/verifikasi.php')
                );
            }

            $_SESSION['flash_success'] = 'Pesanan berhasil dibatalkan. Porsi dikembalikan ke donasi.';
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['flash_error'] = 'Gagal membatalkan pesanan.';
        }
    } else {
        $_SESSION['flash_error'] = 'Pesanan tidak bisa dibatalkan.';
    }
    header('Location: ' . base_url('pesanan/riwayat.php'));
    exit;
}

// Ambil semua pesanan + rating yang pernah diberikan (NULL jika belum diulas)
$stmt = $pdo->prepare("
    SELECT p.*, d.nama_makanan, d.foto, d.batas_waktu, d.alamat_ambil, k.slug, u.nama AS nama_penyedia,
           (SELECT rating FROM ulasan WHERE pesanan_id = p.id LIMIT 1) AS rating
    FROM pesanan p
    JOIN donasi d ON p.donasi_id = d.id
    JOIN kategori k ON d.kategori_id = k.id
    JOIN users u ON d.user_id = u.id
    WHERE p.user_id = ?
    ORDER BY p.waktu_pesan DESC
");
$stmt->execute([$user['id']]);
$semua = $stmt->fetchAll();

$aktif = array_filter($semua, fn($p) => $p['status'] === 'menunggu');
$riwayat = array_filter($semua, fn($p) => $p['status'] !== 'menunggu');
$label_status = ['selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan', 'kedaluwarsa' => 'Kedaluwarsa'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="wadah isi">
    <?php if (empty($aktif)): ?>
        <div class="kartu kosong">
            <h2>Tidak ada pesanan aktif</h2>
            <p>Lihat makanan yang masih bisa diambil sekarang.</p>
            <a href="<?= base_url('index.php#makanan') ?>" class="btn btn-oranye">Cari makanan</a>
        </div>
    <?php else: ?>
        <div class="kisi-pesanan">
            <?php foreach ($aktif as $p): ?>
                <article class="kartu pesanan">
                    <div class="pesanan-kode">Kode pengambilan<div class="anton"><?= htmlspecialchars($p['kode_pesanan']) ?></div></div>
                    <div class="pesanan-isi">
                        <div class="makanan-kepala">
                            <h2><?= htmlspecialchars($p['nama_makanan']) ?></h2>
                            <div class="batas"><small>Ambil sebelum</small> <strong class="anton"><?= batas_ambil($p['batas_waktu']) ?></strong></div>
                        </div>
                        <p><strong><?= $p['jumlah_porsi'] ?> porsi</strong> dari <?= htmlspecialchars($p['nama_penyedia']) ?><br><span class="redup"><?= htmlspecialchars($p['alamat_ambil']) ?></span></p>
                        <form method="POST" action="riwayat.php" data-konfirmasi="Batalkan? Porsinya dikembalikan ke penyedia." data-ya="Ya, batalkan" data-tidak="Tidak jadi">
                            <input type="hidden" name="batalkan_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn-kecil btn-garis">Batalkan pesanan</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($riwayat)): ?>
        <h2 class="judul-riwayat">Riwayat</h2>
        <div class="kartu daftar-riwayat">
            <?php foreach ($riwayat as $p): ?>
                <article class="riwayat">
                    <div class="gambar"><img src="<?= htmlspecialchars(gambar_makanan($p['foto'], $p['nama_makanan'], $p['slug'])) ?>" alt="" loading="lazy"></div>
                    <div>
                        <h3><?= htmlspecialchars($p['nama_makanan']) ?></h3>
                        <?= $p['jumlah_porsi'] ?> porsi dari <?= htmlspecialchars($p['nama_penyedia']) ?>, <?= tanggal_pendek($p['waktu_ambil'] ?? $p['waktu_pesan']) ?>
                    </div>
                    <div class="riwayat-status <?= $p['status'] ?>"><?= $label_status[$p['status']] ?></div>
                    <div class="riwayat-aksi">
                        <?php if ($p['rating'] !== null): ?>
                            Rating kamu <?= $p['rating'] ?>
                        <?php elseif ($p['status'] === 'selesai'): ?>
                            <a href="<?= base_url('ulasan/tambah.php?pesanan_id=' . $p['id']) ?>" class="btn-kecil btn-hitam" aria-label="Beri ulasan <?= htmlspecialchars($p['nama_makanan']) ?>">Beri ulasan</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
