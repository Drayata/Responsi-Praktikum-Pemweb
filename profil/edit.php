<?php
// profil/edit.php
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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if (empty($nama) || empty($no_hp) || empty($alamat)) {
        $error = 'Nama, nomor HP, dan alamat wajib diisi!';
    } else {
        $foto_name = $profile['foto'];

        // Cek jika ada upload avatar baru
        $kode_upload = $_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($kode_upload === UPLOAD_ERR_INI_SIZE) {
            $error = 'Ukuran file foto melebihi batas server!';
        } elseif ($kode_upload !== UPLOAD_ERR_OK && $kode_upload !== UPLOAD_ERR_NO_FILE) {
            $error = 'Foto gagal diunggah, silakan coba lagi!';
        } elseif ($kode_upload === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['foto']['tmp_name'];
            $file_name = $_FILES['foto']['name'];
            $file_size = $_FILES['foto']['size'];
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowed_ext) || !@getimagesize($file_tmp)) { // isinya juga harus gambar
                $error = 'Format file foto harus JPG, PNG, atau WEBP!';
            } elseif ($file_size > 2 * 1024 * 1024) {
                $error = 'Ukuran file foto maksimal 2 MB!';
            } else {
                $new_filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
                $target_dir = upload_path('avatars');
                if (move_uploaded_file($file_tmp, $target_dir . $new_filename)) {
                    // Hapus foto lama jika bukan default
                    if ($foto_name !== 'default-avatar.png' && file_exists($target_dir . $foto_name)) {
                        @unlink($target_dir . $foto_name);
                    }
                    $foto_name = $new_filename;
                } else {
                    $error = 'Gagal mengunggah foto avatar!';
                }
            }
        }

        if (empty($error)) {
            $update = $pdo->prepare("UPDATE users SET nama = ?, no_hp = ?, alamat = ?, foto = ? WHERE id = ?");
            if ($update->execute([$nama, $no_hp, $alamat, $foto_name, $user_id])) {
                $_SESSION['user_nama'] = $nama;
                $_SESSION['user_foto'] = $foto_name;
                $_SESSION['flash_success'] = 'Profil berhasil diperbarui!';
                header("Location: index.php");
                exit;
            } else {
                $error = 'Gagal menyimpan perubahan ke database!';
            }
        }
    }

    // Jika ada error, tampilkan lagi isian terakhir di form
    $profile = array_merge($profile, ['nama' => $nama, 'no_hp' => $no_hp, 'alamat' => $alamat]);
}

$page_title = 'Ubah Profil';
$judul = ['Ubah', 'profil'];
require_once path_header();

$foto_url = foto_unggahan($profile['foto'], 'avatars');
?>

<div class="wadah isi">
    <form method="POST" action="edit.php" enctype="multipart/form-data" class="kartu kartu-form kisi-form">
        <div class="selebar ganti-foto">
            <div class="foto-kecil">
                <!-- img ini dipakai pratinjau, jadi tetap ada walau belum punya foto -->
                <img id="preview-avatar" alt="Pratinjau foto profil" <?= $foto_url ? 'src="' . htmlspecialchars($foto_url) . '"' : 'hidden' ?>>
                <?= $foto_url ? '' : avatar(null, $profile['nama']) ?>
            </div>
            <div class="kolom">
                <label for="foto">Foto profil</label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" data-maks="2" aria-describedby="petunjukFoto">
                <p id="petunjukFoto" class="petunjuk">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
            </div>
        </div>
        <div class="kolom selebar">
            <label for="nama">Nama</label>
            <input type="text" id="nama" name="nama" class="masukan" maxlength="100" autocomplete="name" value="<?= htmlspecialchars($profile['nama']) ?>" required>
        </div>
        <div class="kolom">
            <label for="email">Email</label>
            <input type="email" id="email" class="masukan" value="<?= htmlspecialchars($profile['email']) ?>" aria-describedby="petunjukEmail" disabled>
            <p id="petunjukEmail" class="petunjuk">Email tidak bisa diubah.</p>
        </div>
        <div class="kolom">
            <label for="no_hp">Nomor WhatsApp</label>
            <input type="tel" id="no_hp" name="no_hp" class="masukan" maxlength="20" autocomplete="tel" value="<?= htmlspecialchars($profile['no_hp']) ?>" required>
        </div>
        <div class="kolom selebar">
            <label for="alamat">Alamat lengkap</label>
            <textarea id="alamat" name="alamat" class="masukan" rows="3" autocomplete="street-address" required><?= htmlspecialchars($profile['alamat']) ?></textarea>
        </div>
        <div class="selebar baris-tombol">
            <button type="submit" class="btn btn-oranye">Simpan perubahan</button>
            <a href="index.php" class="btn btn-garis">Kembali ke profil</a>
        </div>
    </form>
</div>

<?php require_once path_footer(); ?>
