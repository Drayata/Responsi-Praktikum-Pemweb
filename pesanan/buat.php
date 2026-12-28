<?php
// pesanan/buat.php - Membuat pesanan makanan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/notifikasi.php';
require_once __DIR__ . '/../includes/tampilan.php';

$page_title = 'Buat Pesanan';
$menu_aktif = 'makanan';

// Hanya penerima yang boleh memesan.
// Tamu diarahkan ke login, penyedia/admin ke halaman kelola donasi.
require_role('penerima', base_url('donasi/riwayat.php'));
$user = current_user();

// Setelah pesanan dibuat, halaman dimuat ulang dengan ?berhasil=KODE untuk menampilkan kodenya
if (isset($_GET['berhasil'])) {
    $stmt = $pdo->prepare("
        SELECT p.*, d.nama_makanan, d.batas_waktu, d.alamat_ambil, u.nama AS nama_penyedia
        FROM pesanan p
        JOIN donasi d ON p.donasi_id = d.id
        JOIN users u ON d.user_id = u.id
        WHERE p.kode_pesanan = ? AND p.user_id = ? AND p.status = 'menunggu'
    ");
    $stmt->execute([$_GET['berhasil'], $user['id']]);
    $pesanan = $stmt->fetch();

    if (!$pesanan) {
        header('Location: ' . base_url('pesanan/riwayat.php'));
        exit;
    }

    $page_title = 'Pesanan Berhasil';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <div class="wadah isi">
        <section class="panel-hasil latar-oranye">
            <h1 class="judul-kecil">Pesanan berhasil dibuat</h1>
            <p>Tunjukkan kode ini saat mengambil makanan.</p>
            <div class="kode anton"><?= htmlspecialchars($pesanan['kode_pesanan']) ?></div>
            <p class="rincian">
                <strong><?= $pesanan['jumlah_porsi'] ?> porsi <?= htmlspecialchars($pesanan['nama_makanan']) ?></strong> di <?= htmlspecialchars($pesanan['nama_penyedia'] . ', ' . $pesanan['alamat_ambil']) ?>.<br>
                Ambil sebelum <strong><?= batas_ambil($pesanan['batas_waktu']) ?></strong>.
            </p>
            <div class="baris-tombol">
                <a href="<?= base_url('pesanan/riwayat.php') ?>" class="btn btn-hitam">Lihat pesanan saya</a>
                <a href="<?= base_url('index.php#makanan') ?>" class="btn btn-garis">Cari makanan lain</a>
            </div>
        </section>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$donasi_id = $_GET['id'] ?? 0;
$donasi = null;
$porsi_tersisa = 0;

// Validasi donasi + rating ulasan
if ($donasi_id > 0) {
    $stmt = $pdo->prepare("
        SELECT d.*, k.nama_kategori, k.slug, u.nama AS nama_penyedia, u.alamat AS alamat_penyedia,
               COALESCE(ROUND(AVG(ul.rating), 1), 0) AS avg_rating,
               COUNT(ul.id) AS review_count
        FROM donasi d
        JOIN kategori k ON d.kategori_id = k.id
        JOIN users u ON d.user_id = u.id
        LEFT JOIN pesanan p ON p.donasi_id = d.id AND p.status = 'selesai'
        LEFT JOIN ulasan ul ON ul.pesanan_id = p.id
        WHERE d.id = ? AND d.status = 'tersedia' AND d.batas_waktu > NOW()
        GROUP BY d.id, k.nama_kategori, k.slug, u.nama, u.alamat
    ");
    $stmt->execute([$donasi_id]);
    $donasi = $stmt->fetch();

    if ($donasi) {
        $porsi_tersisa = (int)$donasi['porsi_tersisa'];
    }
}

if ($donasi) {
    // Cek sisa porsi cukup
    if ($porsi_tersisa < 1) {
        $_SESSION['flash_error'] = 'Maaf, porsi makanan ini sudah habis atau kedaluwarsa.';
        header('Location: ' . base_url('index.php'));
        exit;
    }

    // Proses form submit
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $jumlah_porsi = max(1, min((int)($_POST['jumlah_porsi'] ?? 1), $porsi_tersisa));
        $catatan = trim($_POST['catatan'] ?? '');

        try {
            // Generate kode pesanan unik
            // shortcut: hanya 9000 kode, tambah digitnya kalau pesanan sudah ribuan
            $cek_kode = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE kode_pesanan = ?");
            for ($i = 0; $i < 50; $i++) {
                $kode_pesanan = 'BP-' . random_int(1000, 9999);
                $cek_kode->execute([$kode_pesanan]);
                if ((int)$cek_kode->fetchColumn() === 0) {
                    break;
                }
            }

            // Transaksi: stok berkurang DAN pesanan tersimpan, atau batal dua-duanya
            $pdo->beginTransaction();

            // Kurangi porsi, hanya jika stok saat ini masih cukup
            $stmt = $pdo->prepare("
                UPDATE donasi SET porsi_tersisa = porsi_tersisa - ?
                WHERE id = ? AND status = 'tersedia' AND porsi_tersisa >= ?
            ");
            $stmt->execute([$jumlah_porsi, $donasi_id, $jumlah_porsi]);

            // Tidak ada baris berubah = porsi keburu dipesan orang lain
            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Maaf, porsi makanan ini baru saja dipesan orang lain.';
                header('Location: ' . base_url('pesanan/riwayat.php'));
                exit;
            }

            // Tandai habis jika porsinya sudah 0
            $stmt = $pdo->prepare("UPDATE donasi SET status = 'habis' WHERE id = ? AND porsi_tersisa = 0");
            $stmt->execute([$donasi_id]);

            // Insert pesanan
            $stmt = $pdo->prepare("
                INSERT INTO pesanan (kode_pesanan, user_id, donasi_id, jumlah_porsi, catatan, status)
                VALUES (?, ?, ?, ?, ?, 'menunggu')
            ");
            $stmt->execute([$kode_pesanan, $user['id'], $donasi_id, $jumlah_porsi, $catatan]);

            $pdo->commit();

            // Notifikasi ke penyedia
            $penyedia_id = $donasi['user_id'] ?? 0;
            if ($penyedia_id) {
                kirim_notifikasi($pdo, $penyedia_id,
                    'Pesanan baru: ' . $donasi['nama_makanan'],
                    $user['nama'] . ' memesan ' . $jumlah_porsi . ' porsi.',
                    base_url('pesanan/verifikasi.php')
                );
            }

            // Redirect supaya form tidak terkirim dua kali. Kodenya ditampilkan di atas.
            header('Location: ' . base_url('pesanan/buat.php?berhasil=' . $kode_pesanan));
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['flash_error'] = 'Gagal membuat pesanan. Silakan coba lagi.';
        }
    }
} else {
    $_SESSION['flash_error'] = 'Makanan tidak tersedia atau tidak valid.';
    header('Location: ' . base_url('index.php'));
    exit;
}

require_once __DIR__ . '/../includes/header.php';

// Isian terakhir tetap ada kalau penyimpanan gagal
$jumlah_isian = max(1, min((int)($_POST['jumlah_porsi'] ?? 1), $porsi_tersisa));
?>

<div class="wadah isi">
    <div class="kembali"><a href="<?= base_url('index.php#makanan') ?>" class="btn-kecil btn-garis">Kembali ke daftar makanan</a></div>
    <div class="dua-sisi">
        <div class="gambar">
            <img src="<?= htmlspecialchars(gambar_makanan($donasi['foto'], $donasi['nama_makanan'], $donasi['slug'])) ?>" alt="">
        </div>
        <section class="kartu pesan-makanan">
            <h1><?= htmlspecialchars($donasi['nama_makanan']) ?></h1>
            <p><?= htmlspecialchars($donasi['nama_penyedia']) ?> <span class="redup">di <?= htmlspecialchars($donasi['alamat_ambil']) ?></span></p>
            <?php if ($donasi['review_count'] > 0): ?>
                <p><strong><?= angka($donasi['avg_rating']) ?> dari 5</strong> <span class="redup">menurut <?= $donasi['review_count'] ?> ulasan</span></p>
            <?php else: ?>
                <p class="redup">Belum ada ulasan untuk makanan ini.</p>
            <?php endif; ?>
            <?php if (!empty($donasi['deskripsi'])): ?>
                <p class="kondisi"><?= nl2br(htmlspecialchars($donasi['deskripsi'])) ?></p>
            <?php endif; ?>

            <div class="fakta">
                <div>Ambil sebelum <div class="anton batas-besar"><?= batas_ambil($donasi['batas_waktu']) ?></div></div>
                <div>Porsi tersisa <div class="anton"><?= $porsi_tersisa ?></div></div>
            </div>

            <form method="POST">
                <div class="jumlah">
                    <label for="jumlah_porsi">Jumlah porsi</label>
                    <div>
                        <button type="button" data-langkah="-1" aria-label="Kurangi porsi" hidden>−</button>
                        <input type="number" id="jumlah_porsi" name="jumlah_porsi" min="1" max="<?= $porsi_tersisa ?>" value="<?= $jumlah_isian ?>" inputmode="numeric" required>
                        <button type="button" data-langkah="1" aria-label="Tambah porsi" hidden>+</button>
                    </div>
                </div>
                <div class="kolom">
                    <label for="catatan">Catatan untuk penyedia (opsional)</label>
                    <textarea id="catatan" name="catatan" class="masukan" rows="2" placeholder="Misalnya: saya bawa wadah sendiri"><?= htmlspecialchars($_POST['catatan'] ?? '') ?></textarea>
                </div>
                <button type="submit" id="kirimPesanan" class="btn btn-oranye btn-penuh">Pesan makanan</button>
            </form>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
