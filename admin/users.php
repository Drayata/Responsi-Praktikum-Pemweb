<?php
// admin/users.php - Kelola Pengguna
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_login();
require_role('admin');

$page_title = 'Kelola Pengguna | Panel Admin';
$menu_aktif = 'pengguna';
$judul = ['Kelola', 'pengguna'];

// Filter dibaca lebih dulu, supaya tetap terpasang setelah aksi di bawah
$daftar_role = ['penyedia' => 'Penyedia', 'penerima' => 'Penerima', 'admin' => 'Admin'];
$role_filter = $_GET['role'] ?? '';
if (!is_string($role_filter) || !isset($daftar_role[$role_filter])) {
    $role_filter = '';
}
$search = trim($_GET['search'] ?? '');
$url_ini = 'users.php' . kueri(['role' => $role_filter, 'search' => $search]);

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($action === 'delete' && $user_id > 0) {
        // Prevent deleting self
        $current_user = current_user();
        if ($user_id === $current_user['id']) {
            $_SESSION['flash_error'] = 'Tidak bisa menghapus akun sendiri.';
        } else {
            try {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
                $_SESSION['flash_success'] = 'Pengguna berhasil dihapus.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'Gagal menghapus pengguna.';
            }
        }
        header('Location: ' . base_url('admin/' . $url_ini));
        exit;
    }

    if ($action === 'toggle_role' && $user_id > 0) {
        $new_role = $_POST['new_role'] ?? '';
        $valid_roles = ['penyedia', 'penerima', 'admin'];
        if ($user_id === current_user()['id']) {
            $_SESSION['flash_error'] = 'Tidak bisa mengubah role akun sendiri.';
        } elseif (in_array($new_role, $valid_roles)) {
            try {
                $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$new_role, $user_id]);
                $_SESSION['flash_success'] = 'Role pengguna diperbarui.';
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = 'Gagal memperbarui role.';
            }
        }
        header('Location: ' . base_url('admin/' . $url_ini));
        exit;
    }
}

$where = ["1=1"];
$params = [];

if ($role_filter !== '') {
    $where[] = "role = ?";
    $params[] = $role_filter;
}

if ($search !== '') {
    $where[] = "(nama LIKE ? OR email LIKE ? OR no_hp LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

$where_sql = implode(' AND ', $where);

// Ambil data pengguna
$stmt = $pdo->prepare("SELECT * FROM users WHERE $where_sql ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();
$total_users = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

require_once __DIR__ . '/../includes/header_dashboard.php';
?>

<div class="alat">
    <div class="chip-baris" role="group" aria-label="Saring role">
        <a href="<?= htmlspecialchars('users.php' . kueri(['search' => $search])) ?>" class="btn-kecil btn-garis"<?= $role_filter === '' ? ' aria-current="true"' : '' ?>>Semua</a>
        <?php foreach ($daftar_role as $nilai => $label): ?>
            <a href="<?= htmlspecialchars('users.php' . kueri(['role' => $nilai, 'search' => $search])) ?>" class="btn-kecil btn-garis"<?= $role_filter === $nilai ? ' aria-current="true"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <form method="GET" action="users.php" class="alat-cari" role="search">
        <?php if ($role_filter !== ''): ?><input type="hidden" name="role" value="<?= $role_filter ?>"><?php endif; ?>
        <label for="search" class="sr">Cari pengguna</label>
        <input type="search" id="search" name="search" class="masukan masukan-cari" placeholder="Cari nama, email, atau nomor" value="<?= htmlspecialchars($search) ?>">
    </form>
</div>

<?php if (empty($users)): ?>
    <div class="kartu kosong">
        <h2>Tidak ada pengguna yang cocok</h2>
        <p>Coba kata pencarian atau role lain.</p>
        <a href="users.php" class="btn btn-garis">Tampilkan semua</a>
    </div>
<?php else: ?>
    <div class="kartu kartu-tabel" tabindex="0" role="region" aria-label="Tabel pengguna">
        <table class="tabel">
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Email</th>
                    <th scope="col">WhatsApp</th>
                    <th scope="col">Role</th>
                    <th scope="col" class="sel-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): $nama = htmlspecialchars($u['nama']); $akun_sendiri = $u['id'] === current_user()['id']; ?>
                    <tr>
                        <th scope="row"><strong><?= $nama ?></strong><span class="redup kecil">Bergabung <?= tanggal_pendek($u['created_at']) . ' ' . date('Y', strtotime($u['created_at'])) ?></span></th>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td class="nowrap"><?= htmlspecialchars(format_hp($u['no_hp'])) ?></td>
                        <td>
                            <form method="POST" action="<?= htmlspecialchars($url_ini) ?>">
                                <input type="hidden" name="action" value="toggle_role">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <select name="new_role" class="tabel-pilih" aria-label="Role <?= $nama ?>" data-kirim <?= $akun_sendiri ? 'disabled' : '' ?>>
                                    <?php foreach ($daftar_role as $nilai => $label): ?>
                                        <option value="<?= $nilai ?>" <?= $u['role'] === $nilai ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (!$akun_sendiri): ?><noscript><button type="submit" class="btn-kecil btn-garis">Simpan</button></noscript><?php endif; ?>
                            </form>
                        </td>
                        <td>
                            <?php if ($akun_sendiri): ?>
                                <span class="redup">Akun kamu</span>
                            <?php else: ?>
                                <form method="POST" action="<?= htmlspecialchars($url_ini) ?>" data-konfirmasi="" data-ya="Ya, hapus" data-tidak="Batal">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="btn-kecil btn-hapus" aria-label="Hapus <?= $nama ?>">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="catatan-tabel">Menampilkan <?= count($users) ?> dari <?= $total_users ?> pengguna. Menghapus pengguna juga menghapus donasi, pesanan, dan ulasannya.</p>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer_dashboard.php'; ?>
