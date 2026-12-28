<?php
// donasi/tambah.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_role(['penyedia', 'admin'], base_url('index.php'));

$user_id = $_SESSION['user_id'];
$error = '';

// Ambil daftar kategori
$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY id ASC")->fetchAll();

// Ambil default alamat dari profil user
$st_user = $pdo->prepare("SELECT alamat FROM users WHERE id = ?");
$st_user->execute([$user_id]);
$user_data = $st_user->fetch();
$alamat_default = $user_data['alamat'] ?? '';

$nama_makanan = '';
$kategori_id = $kategori_list[0]['id'] ?? ''; // kategori pertama terpilih sejak awal
$porsi = '';
$batas_waktu = '';
$alamat_ambil = $alamat_default;
$deskripsi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_makanan = trim($_POST['nama_makanan'] ?? '');
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    $porsi = (int)($_POST['porsi'] ?? 0);
    $batas_waktu = trim($_POST['batas_waktu'] ?? '');
    $alamat_ambil = trim($_POST['alamat_ambil'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (empty($nama_makanan) || $kategori_id <= 0 || $porsi <= 0 || empty($batas_waktu) || empty($alamat_ambil)) {
        $error = 'Mohon lengkapi semua kolom yang wajib diisi!';
    } elseif (strtotime($batas_waktu) <= time()) {
        $error = 'Batas waktu pengambilan harus di waktu yang akan datang!';
    } else {
        $foto_name = null;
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
            } elseif ($file_size > 3 * 1024 * 1024) {
                $error = 'Ukuran file foto maksimal 3 MB!';
            } else {
                $new_filename = 'food_' . $user_id . '_' . time() . '.' . $ext;
                $target_dir = upload_path('makanan');
                if (move_uploaded_file($file_tmp, $target_dir . $new_filename)) {
                    $foto_name = $new_filename;
                } else {
                    $error = 'Gagal menyimpan foto makanan!';
                }
            }
        }

        if (empty($error)) {
            $insert = $pdo->prepare("INSERT INTO donasi (user_id, kategori_id, nama_makanan, deskripsi, porsi_awal, porsi_tersisa, batas_waktu, alamat_ambil, foto, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'tersedia')");
            if ($insert->execute([$user_id, $kategori_id, $nama_makanan, $deskripsi, $porsi, $porsi, $batas_waktu, $alamat_ambil, $foto_name])) {
                $_SESSION['flash_success'] = 'Donasi makanan berhasil dipublikasikan!';
                header("Location: riwayat.php");
                exit;
            } else {
                $error = 'Gagal menyimpan data donasi makanan ke database!';
            }
        }
    }
}

$isian = compact('nama_makanan', 'kategori_id', 'porsi', 'batas_waktu', 'alamat_ambil', 'deskripsi');
$mode_ubah = false;
$foto_lama = null;
$nama_penyedia = $_SESSION['user_nama'];

$page_title = 'Bagikan Makanan';
$menu_aktif = 'donasi';
$judul = ['Bagikan', 'makanan'];
require_once __DIR__ . '/../includes/header_dashboard.php';
require __DIR__ . '/../includes/form_donasi.php';
require_once __DIR__ . '/../includes/footer_dashboard.php';
