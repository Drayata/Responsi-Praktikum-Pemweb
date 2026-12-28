<?php
// pesanan/verifikasi.php - Verifikasi pengambilan oleh penyedia
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/notifikasi.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_login();
require_role(['penyedia', 'admin']);

$page_title = 'Verifikasi Pengambilan';
$menu_aktif = 'verifikasi';
$judul = ['Verifikasi', 'pengambilan'];
$subjudul = 'Minta penerima menunjukkan kodenya, lalu ketik di sini.';
$user = current_user();

$pesanan = null;
$kode = '';
$gagal = '';  // tampil di panel kode, bukan di atas halaman seperti $error
$success = '';

// Proses verifikasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = strtoupper(trim($_POST['kode_pesanan'] ?? ''));

    if ($kode) {
        // Cari pesanan berdasarkan kode
        $stmt = $pdo->prepare("
            SELECT p.*, d.nama_makanan, d.user_id AS penyedia_id, u.nama AS nama_penerima
            FROM pesanan p
            JOIN donasi d ON p.donasi_id = d.id
            JOIN users u ON p.user_id = u.id
            WHERE p.kode_pesanan = ? AND p.status = 'menunggu'
        ");
        $stmt->execute([$kode]);
        $pesanan = $stmt->fetch();

        if ($pesanan) {
            // Cek apakah user adalah pemilik donasi (kecuali admin)
            if ($user['role'] !== 'admin' && $pesanan['penyedia_id'] != $user['id']) {
                $gagal = 'Kode ini bukan untuk donasimu. Cek lagi angkanya.';
            } else {
                try {
                    // Update status pesanan, hanya jika belum dibatalkan penerima
                    $stmt = $pdo->prepare("UPDATE pesanan SET status = 'selesai', waktu_ambil = NOW() WHERE id = ? AND status = 'menunggu'");
                    $stmt->execute([$pesanan['id']]);

                    if ($stmt->rowCount() === 0) {
                        $gagal = 'Pesanan ini baru saja dibatalkan atau sudah selesai.';
                    } else {
                        // Notifikasi ke penerima untuk ulasan
                        kirim_notifikasi($pdo, $pesanan['user_id'],
                            $pesanan['nama_makanan'] . ' sudah diambil',
                            'Beri ulasan supaya penyedia tahu bagaimana rasanya.',
                            base_url('ulasan/tambah.php?pesanan_id=' . $pesanan['id'])
                        );

                        $success = $pesanan['kode_pesanan'] . ' cocok. ' . $pesanan['jumlah_porsi'] . ' porsi untuk ' . $pesanan['nama_penerima'] . ' selesai diambil.';
                        $kode = ''; // siap untuk kode berikutnya
                    }
                } catch (PDOException $e) {
                    $gagal = 'Gagal memverifikasi pengambilan.';
                }
            }
        } else {
            $gagal = 'Kode tidak ditemukan, sudah dipakai, atau dibatalkan. Cek lagi angkanya.';
        }
    } else {
        $gagal = 'Masukkan kode pesanan.';
    }
}

// Ambil daftar pesanan menunggu untuk donasi milik penyedia
$stmt = $pdo->prepare("
    SELECT p.*, d.nama_makanan, u.nama AS nama_penerima, u.no_hp AS hp_penerima
    FROM pesanan p
    JOIN donasi d ON p.donasi_id = d.id
    JOIN users u ON p.user_id = u.id
    WHERE d.user_id = ? AND p.status = 'menunggu'
    ORDER BY p.waktu_pesan ASC
");
$stmt->execute([$user['id']]);
$pesanan_menunggu = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header_dashboard.php';
?>

<form method="POST" action="verifikasi.php" class="papan-kode<?= $success ? ' cocok' : '' ?>">
    <label for="kode_pesanan" class="sr">Kode pengambilan</label>
    <input type="text" id="kode_pesanan" name="kode_pesanan" value="<?= htmlspecialchars($kode) ?>" placeholder="BP-0000" maxlength="7" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="hasilKode" required>
    <p id="hasilKode" role="<?= $gagal ? 'alert' : 'status' ?>"><?= htmlspecialchars($gagal ?: $success) ?></p>
    <button type="submit" class="btn btn-hitam">Verifikasi kode</button>
</form>

<h2 class="judul-menunggu">Menunggu diambil</h2>
<?php if (empty($pesanan_menunggu)): ?>
    <div class="kartu kosong">
        <h3>Semua pesanan sudah diambil</h3>
        <p>Pesanan baru akan muncul di sini.</p>
        <a href="<?= base_url('donasi/riwayat.php') ?>" class="btn btn-garis">Kelola donasi</a>
    </div>
<?php else: ?>
    <div class="kisi-menunggu">
        <?php foreach ($pesanan_menunggu as $p): ?>
            <article class="kartu menunggu">
                <div>
                    <h3><?= htmlspecialchars($p['nama_penerima']) ?></h3>
                    <strong><?= $p['jumlah_porsi'] ?> porsi</strong> <?= htmlspecialchars($p['nama_makanan']) ?><br>
                    <span class="redup">
                        Dipesan <?= hari_relatif($p['waktu_pesan']) === 'Hari ini' ? '' : tanggal_pendek($p['waktu_pesan']) . ' ' ?>pukul <?= jam($p['waktu_pesan']) ?><br>
                        WhatsApp <?= htmlspecialchars(format_hp($p['hp_penerima'])) ?>
                        <?php if (!empty($p['catatan'])): ?><br>Catatan: <?= htmlspecialchars($p['catatan']) ?><?php endif; ?>
                    </span>
                </div>
                <button type="button" class="btn-kecil btn-garis" data-kode="<?= htmlspecialchars($p['kode_pesanan']) ?>">Isi kode <?= htmlspecialchars($p['kode_pesanan']) ?></button>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer_dashboard.php'; ?>
