<?php
// admin/donasi.php - Moderasi Donasi
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_login();
require_role('admin');

$page_title = 'Moderasi Donasi | Panel Admin';
$menu_aktif = 'donasi';
$judul = ['Moderasi', 'donasi'];
$subjudul = 'Hapus donasi yang tidak layak atau melanggar aturan.';

// Filter dibaca lebih dulu, supaya tetap terpasang setelah aksi di bawah
$status_filter = $_GET['status'] ?? '';
if (!is_string($status_filter) || !isset(STATUS_DONASI[$status_filter])) {
    $status_filter = '';
}
$search = trim($_GET['search'] ?? '');
$url_ini = 'donasi.php' . kueri(['status' => $status_filter, 'search' => $search]);

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $donasi_id = (int)($_POST['donasi_id'] ?? 0);

    if ($action === 'delete' && $donasi_id > 0) {
        try {
            // Hapus file foto jika ada
            $stmt = $pdo->prepare("SELECT foto FROM donasi WHERE id = ?");
            $stmt->execute([$donasi_id]);
            $donasi = $stmt->fetch();
            
            if ($donasi && !empty($donasi['foto'])) {
                $filepath = upload_path('makanan') . $donasi['foto'];
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
            }

            // Hapus donasi (cascade akan hapus pesanan & ulasan terkait)
            $pdo->prepare("DELETE FROM donasi WHERE id = ?")->execute([$donasi_id]);
            $_SESSION['flash_success'] = 'Donasi berhasil dihapus.';
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = 'Gagal menghapus donasi.';
        }
        header('Location: ' . base_url('admin/' . $url_ini));
        exit;
    }

    if ($action === 'toggle_status' && $donasi_id > 0) {
        $new_status = $_POST['new_status'] ?? '';
        $valid_status = ['tersedia', 'habis', 'kedaluwarsa', 'dibatalkan'];
        if (in_array($new_status, $valid_status)) {
            try {
                $pdo->prepare("UPDATE donasi SET status = ? WHERE id = ?")->execute([$new_status, $donasi_id]);
                $_SESSION['flash_success'] = 'Status donasi diperbarui.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'Gagal memperbarui status.';
            }
        }
        header('Location: ' . base_url('admin/' . $url_ini));
        exit;
    }
}

$where = [syarat_status($status_filter)];
$params = [];

if ($search !== '') {
    $where[] = "(d.nama_makanan LIKE ? OR u.nama LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term]);
}

$where_sql = implode(' AND ', $where);

// Ambil data donasi
$stmt = $pdo->prepare("
    SELECT d.*, k.nama_kategori, k.slug, u.nama AS nama_penyedia
    FROM donasi d
    JOIN kategori k ON d.kategori_id = k.id
    JOIN users u ON d.user_id = u.id
    WHERE $where_sql
    ORDER BY d.created_at DESC
");
$stmt->execute($params);
$donasi_list = $stmt->fetchAll();
$total_donasi = (int)$pdo->query("SELECT COUNT(*) FROM donasi")->fetchColumn();

require_once __DIR__ . '/../includes/header_dashboard.php';
?>

<div class="alat">
    <div class="chip-baris" role="group" aria-label="Saring status">
        <a href="<?= htmlspecialchars('donasi.php' . kueri(['search' => $search])) ?>" class="btn-kecil btn-garis"<?= $status_filter === '' ? ' aria-current="true"' : '' ?>>Semua</a>
        <?php foreach (STATUS_DONASI as $nilai => $label): ?>
            <a href="<?= htmlspecialchars('donasi.php' . kueri(['status' => $nilai, 'search' => $search])) ?>" class="btn-kecil btn-garis"<?= $status_filter === $nilai ? ' aria-current="true"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <form method="GET" action="donasi.php" class="alat-cari" role="search">
        <?php if ($status_filter !== ''): ?><input type="hidden" name="status" value="<?= $status_filter ?>"><?php endif; ?>
        <label for="search" class="sr">Cari donasi</label>
        <input type="search" id="search" name="search" class="masukan masukan-cari" placeholder="Cari makanan atau penyedia" value="<?= htmlspecialchars($search) ?>">
    </form>
</div>

<?php if (empty($donasi_list)): ?>
    <div class="kartu kosong">
        <h2>Tidak ada donasi yang cocok</h2>
        <p>Coba kata pencarian atau status lain.</p>
        <a href="donasi.php" class="btn btn-garis">Tampilkan semua</a>
    </div>
<?php else: ?>
    <div class="kartu kartu-tabel" tabindex="0" role="region" aria-label="Tabel donasi">
        <table class="tabel">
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
                <?php foreach ($donasi_list as $d): $nama = htmlspecialchars($d['nama_makanan']); $status = status_donasi($d); ?>
                    <tr>
                        <th scope="row">
                            <div class="sel-makanan">
                                <div class="gambar gambar-kecil"><img src="<?= htmlspecialchars(gambar_makanan($d['foto'], $d['nama_makanan'], $d['slug'])) ?>" alt="" loading="lazy"></div>
                                <div><strong><?= $nama ?></strong><span class="redup kecil"><?= htmlspecialchars($d['nama_penyedia']) ?></span></div>
                            </div>
                        </th>
                        <td>
                            <strong><?= $d['porsi_tersisa'] ?></strong> dari <?= $d['porsi_awal'] ?>
                            <div class="batang" aria-hidden="true"><span style="--isi: <?= round($d['porsi_tersisa'] / max($d['porsi_awal'], 1) * 100) ?>%"></span></div>
                        </td>
                        <td><span class="jam"><?= jam($d['batas_waktu']) ?></span><span><?= hari_relatif($d['batas_waktu']) ?></span></td>
                        <td>
                            <form method="POST" action="<?= htmlspecialchars($url_ini) ?>">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="donasi_id" value="<?= $d['id'] ?>">
                                <select name="new_status" class="tabel-pilih" aria-label="Status <?= $nama ?>" data-kirim>
                                    <?php foreach (STATUS_DONASI as $nilai => $label): ?>
                                        <option value="<?= $nilai ?>" <?= $status === $nilai ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <noscript><button type="submit" class="btn-kecil btn-garis">Simpan</button></noscript>
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="<?= htmlspecialchars($url_ini) ?>" data-konfirmasi="" data-ya="Ya, hapus" data-tidak="Batal">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="donasi_id" value="<?= $d['id'] ?>">
                                <button type="submit" class="btn-kecil btn-hapus" aria-label="Hapus <?= $nama ?>">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="catatan-tabel">Menampilkan <?= count($donasi_list) ?> dari <?= $total_donasi ?> donasi. Menghapus donasi juga menghapus pesanan dan ulasannya. Donasi yang batas waktunya lewat selalu tampil sebagai kedaluwarsa.</p>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer_dashboard.php'; ?>
