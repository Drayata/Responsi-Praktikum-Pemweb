<?php
// ulasan/tambah.php - Tambah ulasan & rating
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/notifikasi.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_login();
require_role('penerima');

$page_title = 'Beri Ulasan';
$menu_aktif = 'pesanan';
$user = current_user();

// Setelah ulasan tersimpan, halaman dimuat ulang dengan ?terkirim=PESANAN_ID
if (isset($_GET['terkirim'])) {
    $stmt = $pdo->prepare("
        SELECT ul.rating, u.nama AS nama_penyedia
        FROM ulasan ul
        JOIN donasi d ON ul.donasi_id = d.id
        JOIN users u ON d.user_id = u.id
        WHERE ul.pesanan_id = ? AND ul.user_id = ?
    ");
    $stmt->execute([$_GET['terkirim'], $user['id']]);
    $ulasan = $stmt->fetch();

    if (!$ulasan) {
        header('Location: ' . base_url('pesanan/riwayat.php'));
        exit;
    }

    $page_title = 'Ulasan Terkirim';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <div class="wadah isi">
        <section class="panel-hasil latar-mustard">
            <h1>Ulasan terkirim</h1>
            <p class="rincian">Kamu memberi <?= $ulasan['rating'] ?> bintang. <?= htmlspecialchars($ulasan['nama_penyedia']) ?> sudah menerima pemberitahuannya.</p>
            <a href="<?= base_url('pesanan/riwayat.php') ?>" class="btn btn-hitam">Kembali ke pesanan</a>
        </section>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$pesanan_id = $_GET['pesanan_id'] ?? 0;
$pesanan = null;

// Validasi pesanan
if ($pesanan_id > 0) {
    $stmt = $pdo->prepare("
        SELECT p.*, d.nama_makanan, d.foto, d.user_id AS penyedia_id, k.slug, u.nama AS nama_penyedia
        FROM pesanan p
        JOIN donasi d ON p.donasi_id = d.id
        JOIN kategori k ON d.kategori_id = k.id
        JOIN users u ON d.user_id = u.id
        WHERE p.id = ? AND p.user_id = ? AND p.status = 'selesai'
    ");
    $stmt->execute([$pesanan_id, $user['id']]);
    $pesanan = $stmt->fetch();
}

if (!$pesanan) {
    $_SESSION['flash_error'] = 'Pesanan tidak ditemukan, belum selesai, atau bukan milikmu.';
    header('Location: ' . base_url('pesanan/riwayat.php'));
    exit;
}

// Cek apakah sudah diulas
$stmt = $pdo->prepare("SELECT id FROM ulasan WHERE pesanan_id = ?");
$stmt->execute([$pesanan_id]);
$existing = $stmt->fetch();

if ($existing) {
    $_SESSION['flash_error'] = 'Kamu sudah memberikan ulasan untuk pesanan ini.';
    header('Location: ' . base_url('pesanan/riwayat.php'));
    exit;
}

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int)($_POST['rating'] ?? 0);
    $komentar = trim($_POST['komentar'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $_SESSION['flash_error'] = 'Pilih rating bintang (1-5).';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO ulasan (pesanan_id, user_id, donasi_id, rating, komentar)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$pesanan_id, $user['id'], $pesanan['donasi_id'], $rating, $komentar]);

            // Notifikasi ke penyedia
            if (!empty($pesanan['penyedia_id'])) {
                kirim_notifikasi($pdo, $pesanan['penyedia_id'],
                    'Ulasan baru',
                    $user['nama'] . ' memberi ' . $rating . ' bintang untuk ' . $pesanan['nama_makanan'] . '.',
                    base_url('donasi/riwayat.php')
                );
            }

            header('Location: ' . base_url('ulasan/tambah.php?terkirim=' . $pesanan['id']));
            exit;
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = 'Gagal menyimpan ulasan.';
        }
    }
}

$kata_rating = [1 => 'Sangat buruk', 'Buruk', 'Cukup', 'Baik', 'Sangat baik'];
$rating_isian = (int)($_POST['rating'] ?? 0);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="wadah isi">
    <div class="dua-sisi ulasan">
        <div class="gambar">
            <img src="<?= htmlspecialchars(gambar_makanan($pesanan['foto'], $pesanan['nama_makanan'], $pesanan['slug'])) ?>" alt="">
        </div>
        <section class="kartu">
            <h1>Bagaimana rasanya?</h1>
            <p><?= htmlspecialchars($pesanan['nama_makanan']) ?> dari <?= htmlspecialchars($pesanan['nama_penyedia']) ?><?php if ($pesanan['waktu_ambil']): ?>, diambil <?= date('j', strtotime($pesanan['waktu_ambil'])) . ' ' . BULAN[(int)date('n', strtotime($pesanan['waktu_ambil']))] ?> pukul <?= jam($pesanan['waktu_ambil']) ?><?php endif; ?>.</p>

            <form method="POST">
                <fieldset>
                    <legend class="sr">Rating</legend>
                    <div class="bintang">
                        <?php foreach ($kata_rating as $nilai => $kata): ?>
                            <label class="pilihan">
                                <input type="radio" name="rating" value="<?= $nilai ?>" data-kata="<?= $kata ?>" aria-label="<?= "$nilai bintang, $kata" ?>" <?= $rating_isian === $nilai ? 'checked' : '' ?> required>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.2l3 6.3 6.9.9-5.1 4.8 1.3 6.9L12 17.7l-6.1 3.4 1.3-6.9L2.1 9.4l6.9-.9z"></path></svg>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <p id="kataBintang" class="kata-bintang" role="status"><?= $kata_rating[$rating_isian] ?? 'Pilih 1 sampai 5 bintang.' ?></p>
                <div class="kolom">
                    <label for="komentar">Komentar (opsional)</label>
                    <textarea id="komentar" name="komentar" class="masukan" rows="4" placeholder="Rasa, kebersihan, atau pelayanan penyedia"><?= htmlspecialchars($_POST['komentar'] ?? '') ?></textarea>
                </div>
                <div class="baris-tombol">
                    <button type="submit" class="btn btn-oranye">Kirim ulasan</button>
                    <a href="<?= base_url('pesanan/riwayat.php') ?>" class="btn btn-garis">Batal</a>
                </div>
            </form>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
