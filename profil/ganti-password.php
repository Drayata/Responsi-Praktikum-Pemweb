<?php
// profil/ganti-password.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_login();

$user_id = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_pass = $_POST['current_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
        $error = 'Semua kolom wajib diisi!';
    } elseif (strlen($new_pass) < 6) {
        $error = 'Kata sandi baru minimal harus 6 karakter!';
    } elseif ($new_pass !== $confirm_pass) {
        $error = 'Konfirmasi kata sandi baru tidak cocok!';
    } else {
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if ($user && password_verify($current_pass, $user['password'])) {
            $new_hashed = password_hash($new_pass, PASSWORD_BCRYPT);
            $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($update->execute([$new_hashed, $user_id])) {
                $_SESSION['flash_success'] = 'Kata sandi berhasil diperbarui!';
                header("Location: index.php");
                exit;
            } else {
                $error = 'Gagal memperbarui kata sandi di sistem.';
            }
        } else {
            $error = 'Kata sandi saat ini yang kamu masukkan salah!';
        }
    }
}

$page_title = 'Ganti Kata Sandi';
$judul = ['Ganti', 'kata sandi'];
require_once path_header();
?>

<div class="wadah isi">
    <form method="POST" action="ganti-password.php" class="kartu kartu-form sempit kisi-form">
        <div class="kolom">
            <label for="current_password">Kata sandi saat ini</label>
            <input type="password" id="current_password" name="current_password" class="masukan" autocomplete="current-password" required>
        </div>
        <div class="kolom">
            <label for="new_password">Kata sandi baru</label>
            <input type="password" id="new_password" name="new_password" class="masukan" minlength="6" autocomplete="new-password" aria-describedby="cekSandi" required>
        </div>
        <div class="kolom">
            <label for="confirm_password">Ulangi kata sandi baru</label>
            <input type="password" id="confirm_password" name="confirm_password" class="masukan" autocomplete="new-password" aria-describedby="cekSandi" required>
        </div>
        <p id="cekSandi" class="status-sandi" role="status" data-cek-sandi="new_password,confirm_password">Minimal 6 karakter.</p>
        <div class="baris-tombol">
            <button type="submit" class="btn btn-oranye">Perbarui kata sandi</button>
            <a href="index.php" class="btn btn-garis">Batal</a>
        </div>
    </form>
</div>

<?php require_once path_footer(); ?>
