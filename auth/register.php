<?php
// auth/register.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Jika sudah login, redirect
if (is_logged_in()) {
    header("Location: ../index.php");
    exit;
}

$error = '';
$nama = '';
$email = '';
$no_hp = '';
$alamat = '';
// Tombol "Jadi penyedia" di beranda membuka halaman ini dengan ?role=penyedia
$role = ($_GET['role'] ?? '') === 'penyedia' ? 'penyedia' : 'penerima';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $role = $_POST['role'] ?? 'penerima';
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // Validasi
    if (empty($nama) || empty($email) || empty($no_hp) || empty($alamat) || empty($password)) {
        $error = 'Semua kolom wajib diisi!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } elseif (!in_array($role, ['penerima', 'penyedia'])) {
        $error = 'Pilihan role tidak valid!';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal harus 6 karakter!';
    } elseif ($password !== $password_confirm) {
        $error = 'Konfirmasi kata sandi tidak cocok!';
    } else {
        // Cek duplikasi email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email sudah terdaftar, silakan gunakan email lain atau masuk.';
        } else {
            // Hash password
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $insert = $pdo->prepare("INSERT INTO users (nama, email, password, no_hp, alamat, role) VALUES (?, ?, ?, ?, ?, ?)");
            if ($insert->execute([$nama, $email, $hashed, $no_hp, $alamat, $role])) {
                $_SESSION['flash_success'] = 'Registrasi berhasil! Silakan masuk dengan akun barumu.';
                header("Location: login.php");
                exit;
            } else {
                $error = 'Terjadi kesalahan sistem saat menyimpan data.';
            }
        }
    }
}

// Pilihan peran: judul, keterangan, label nama, contoh nama
$peran_list = [
    'penerima' => ['Menerima makanan', 'Untuk warga, mahasiswa, panti, dan komunitas.', 'Nama lengkap', 'Misalnya Budi Santoso'],
    'penyedia' => ['Membagikan makanan', 'Untuk restoran, katering, toko roti, dan rumah tangga.', 'Nama usaha atau dapur', 'Misalnya Katering Sari Boga'],
];
$peran_terpilih = $peran_list[$role] ?? $peran_list['penerima'];

$page_title = 'Buat Akun';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="wadah akun-susun">
    <section class="kartu akun-form lebar">
        <h1>Buat akun</h1>
        <p>Sudah punya akun? <a href="login.php">Masuk di sini</a></p>

        <form method="POST" action="register.php">
            <fieldset>
                <legend class="label-form">Saya ingin</legend>
                <div class="peran">
                    <?php foreach ($peran_list as $nilai => [$judul_peran, $keterangan, $label, $contoh]): ?>
                        <label class="pilihan">
                            <input type="radio" name="role" value="<?= $nilai ?>" data-label="<?= $label ?>" data-contoh="<?= $contoh ?>" <?= $role === $nilai ? 'checked' : '' ?> required>
                            <span class="anton"><?= $judul_peran ?></span>
                            <span><?= $keterangan ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="kisi-daftar">
                <div class="kolom selebar">
                    <label for="nama" id="labelNama"><?= $peran_terpilih[2] ?></label>
                    <input type="text" id="nama" name="nama" class="masukan" maxlength="100" autocomplete="name" placeholder="<?= $peran_terpilih[3] ?>" value="<?= htmlspecialchars($nama) ?>" required>
                </div>
                <div class="kolom">
                    <label for="email">Alamat email</label>
                    <input type="email" id="email" name="email" class="masukan" maxlength="100" autocomplete="email" placeholder="nama@email.com" value="<?= htmlspecialchars($email) ?>" required>
                </div>
                <div class="kolom">
                    <label for="no_hp">Nomor WhatsApp</label>
                    <input type="tel" id="no_hp" name="no_hp" class="masukan" maxlength="20" autocomplete="tel" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($no_hp) ?>" required>
                </div>
                <div class="kolom selebar">
                    <label for="alamat">Alamat lengkap</label>
                    <textarea id="alamat" name="alamat" class="masukan" rows="2" autocomplete="street-address" placeholder="Nama jalan, nomor, dan patokan" required><?= htmlspecialchars($alamat) ?></textarea>
                </div>
                <div class="kolom">
                    <label for="password">Kata sandi</label>
                    <input type="password" id="password" name="password" class="masukan" minlength="6" autocomplete="new-password" aria-describedby="cekSandi" required>
                </div>
                <div class="kolom">
                    <label for="password_confirm">Ulangi kata sandi</label>
                    <input type="password" id="password_confirm" name="password_confirm" class="masukan" autocomplete="new-password" aria-describedby="cekSandi" required>
                </div>
                <p id="cekSandi" class="status-sandi selebar" role="status" data-cek-sandi="password,password_confirm">Kata sandi minimal 6 karakter.</p>
                <button type="submit" class="btn btn-oranye selebar">Daftar sekarang</button>
            </div>
        </form>
    </section>
    <div class="akun-gambar">
        <img src="<?= aset('img/makan-bersama.svg') ?>" alt="">
        <p class="anton">Dari dapur mereka<br>ke piringmu</p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
