<?php
// admin/kategori.php - Kelola Kategori
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_login();
require_role('admin');

$page_title = 'Kelola Kategori | Panel Admin';
$menu_aktif = 'kategori';
$judul = ['Kelola', 'kategori'];

// "Roti & kue" menjadi "roti-kue"
function buat_slug($nama) {
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($nama)), '-');
}

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nama = trim($_POST['nama_kategori'] ?? '');
        $slug = trim($_POST['slug'] ?? '') ?: buat_slug($nama); // tanpa JavaScript, slug kosong
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($nama && $slug) {
            try {
                $pdo->prepare("INSERT INTO kategori (nama_kategori, slug, deskripsi) VALUES (?, ?, ?)")
                    ->execute([$nama, $slug, $deskripsi]);
                $_SESSION['flash_success'] = 'Kategori berhasil ditambahkan.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'Gagal menambah kategori. Nama itu mungkin sudah dipakai.';
            }
        } else {
            $_SESSION['flash_error'] = 'Nama kategori wajib diisi dan memuat huruf atau angka.';
        }
        header('Location: ' . base_url('admin/kategori.php'));
        exit;
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        // Slug lama sengaja dipertahankan, karena ilustrasi makanan bergantung padanya
        if ($id > 0 && $nama) {
            try {
                $pdo->prepare("UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id = ?")
                    ->execute([$nama, $deskripsi, $id]);
                $_SESSION['flash_success'] = 'Kategori berhasil diperbarui.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'Gagal memperbarui kategori.';
            }
        }
        header('Location: ' . base_url('admin/kategori.php'));
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                // Cek apakah kategori digunakan di donasi
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM donasi WHERE kategori_id = ?");
                $stmt->execute([$id]);
                $count = (int)$stmt->fetchColumn();

                if ($count > 0) {
                    $_SESSION['flash_error'] = "Kategori tidak bisa dihapus karena masih digunakan oleh $count donasi.";
                } else {
                    $pdo->prepare("DELETE FROM kategori WHERE id = ?")->execute([$id]);
                    $_SESSION['flash_success'] = 'Kategori berhasil dihapus.';
                }
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'Gagal menghapus kategori.';
            }
        }
        header('Location: ' . base_url('admin/kategori.php'));
        exit;
    }
}

// Ambil semua kategori
$stmt = $pdo->query("SELECT k.*, (SELECT COUNT(*) FROM donasi d WHERE d.kategori_id = k.id) AS jumlah_donasi FROM kategori k ORDER BY k.id ASC");
$kategori_list = $stmt->fetchAll();

// Data untuk edit
$edit_kategori = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM kategori WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_kategori = $stmt->fetch();
}

require_once __DIR__ . '/../includes/header_dashboard.php';
?>

<div class="kategori-susun">
    <form method="POST" action="kategori.php" class="kartu kisi-form">
        <h2><?= $edit_kategori ? 'Ubah kategori' : 'Tambah kategori' ?></h2>
        <input type="hidden" name="action" value="<?= $edit_kategori ? 'update' : 'create' ?>">
        <?php if ($edit_kategori): ?><input type="hidden" name="id" value="<?= $edit_kategori['id'] ?>"><?php endif; ?>
        <input type="hidden" id="slug" name="slug" value="<?= htmlspecialchars($edit_kategori['slug'] ?? '') ?>" data-tetap="<?= $edit_kategori ? 1 : 0 ?>">
        <div class="kolom">
            <label for="nama_kategori">Nama kategori</label>
            <input type="text" id="nama_kategori" name="nama_kategori" class="masukan" maxlength="50" placeholder="Misalnya Minuman" value="<?= htmlspecialchars($edit_kategori['nama_kategori'] ?? '') ?>" required>
            <p class="petunjuk">Slug: <span id="teksSlug"><?= htmlspecialchars($edit_kategori['slug'] ?? 'dibuat otomatis') ?></span></p>
        </div>
        <div class="kolom">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" class="masukan" rows="3" maxlength="255" placeholder="Contoh makanan di kategori ini"><?= htmlspecialchars($edit_kategori['deskripsi'] ?? '') ?></textarea>
        </div>
        <div class="baris-tombol">
            <button type="submit" class="btn btn-oranye"><?= $edit_kategori ? 'Simpan perubahan' : 'Tambah kategori' ?></button>
            <?php if ($edit_kategori): ?><a href="kategori.php" class="btn btn-garis">Batal</a><?php endif; ?>
        </div>
    </form>

    <?php if (empty($kategori_list)): ?>
        <div class="kartu kartu-tabel kosong">
            <h2>Belum ada kategori</h2>
            <p>Tambahkan lewat form di samping.</p>
        </div>
    <?php else: ?>
        <div class="kartu kartu-tabel" tabindex="0" role="region" aria-label="Tabel kategori">
            <table class="tabel">
                <thead>
                    <tr>
                        <th scope="col">Kategori</th>
                        <th scope="col">Dipakai</th>
                        <th scope="col" class="sel-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kategori_list as $kat): $nama = htmlspecialchars($kat['nama_kategori']); ?>
                        <tr>
                            <th scope="row"><strong><?= $nama ?></strong><span class="redup kecil"><?= htmlspecialchars($kat['deskripsi'] ?? '') ?></span></th>
                            <td class="nowrap"><?= $kat['jumlah_donasi'] ?> donasi</td>
                            <td>
                                <div class="aksi">
                                    <a href="kategori.php?edit=<?= $kat['id'] ?>" class="btn-kecil btn-garis" aria-label="Ubah <?= $nama ?>">Ubah</a>
                                    <form method="POST" action="kategori.php" data-konfirmasi="" data-ya="Ya, hapus" data-tidak="Batal">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $kat['id'] ?>">
                                        <button type="submit" class="btn-kecil btn-hapus" aria-label="Hapus <?= $nama ?>">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer_dashboard.php'; ?>
