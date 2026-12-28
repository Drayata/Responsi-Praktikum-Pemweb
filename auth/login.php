<?php
// auth/login.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Jika sudah login, redirect
if (is_logged_in()) {
    header("Location: " . base_url('index.php'));
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan kata sandi wajib diisi!';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Ganti ID session, supaya ID dari sebelum login tidak bisa dipakai orang lain
            session_regenerate_id(true);

            // Set session login
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_foto'] = $user['foto'];

            $_SESSION['flash_success'] = 'Selamat datang kembali, ' . $user['nama'] . '!';

            // Redirect berdasarkan role
            if ($user['role'] === 'penyedia') {
                header("Location: " . base_url('donasi/riwayat.php'));
            } elseif ($user['role'] === 'admin') {
                header("Location: " . base_url('admin/index.php'));
            } else {
                header("Location: " . base_url('index.php'));
            }
            exit;
        } else {
            $error = 'Email atau kata sandi yang kamu masukkan salah!';
        }
    }
}

$page_title = 'Masuk';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="wadah akun-susun">
    <section class="kartu akun-form">
        <h1>Masuk</h1>
        <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>

        <?php if ($cfg['app_env'] === 'development'): // jangan pernah tampil di hosting ?>
            <fieldset id="akunUji" hidden>
                <legend class="label-form">Akun uji coba</legend>
                <div class="chip-baris">
                    <button type="button" class="btn-kecil btn-garis" aria-pressed="false" data-email="budi@bagipangan.com">Penerima</button>
                    <button type="button" class="btn-kecil btn-garis" aria-pressed="false" data-email="katering@bagipangan.com">Penyedia</button>
                    <button type="button" class="btn-kecil btn-garis" aria-pressed="false" data-email="admin@bagipangan.com">Admin</button>
                </div>
            </fieldset>
        <?php endif; ?>

        <form method="POST" action="login.php" class="kisi-form">
            <div class="kolom">
                <label for="email">Alamat email</label>
                <input type="email" id="email" name="email" class="masukan" autocomplete="email" value="<?= htmlspecialchars($email) ?>" required>
            </div>
            <div class="kolom">
                <label for="password">Kata sandi</label>
                <div class="sandi">
                    <input type="password" id="password" name="password" class="masukan" autocomplete="current-password" required>
                    <button type="button" class="btn-kecil btn-polos" data-lihat-sandi="password" hidden>Tampilkan</button>
                </div>
            </div>
            <button type="submit" class="btn btn-oranye btn-penuh">Masuk ke akun</button>
        </form>
    </section>
    <div class="akun-gambar">
        <img src="<?= aset('img/makan-bersama.svg') ?>" alt="">
        <p class="anton">Makan malam<br>sudah menunggu</p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
