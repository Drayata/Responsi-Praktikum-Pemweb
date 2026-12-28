<?php
// donasi/edit.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_role(['penyedia', 'admin'], base_url('index.php'));

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: riwayat.php");
    exit;
}

// Cek hak akses ke donasi
if ($user_role === 'admin') {
    $stmt = $pdo->prepare("SELECT * FROM donasi WHERE id = ?");
    $stmt->execute([$id]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM donasi WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
}

$donasi = $stmt->fetch();
if (!$donasi) {
    $_SESSION['flash_error'] = 'Donasi tidak ditemukan atau kamu tidak memiliki akses!';
    header("Location: riwayat.php");
    exit;
}

$kategori_list = $pdo->query("SELECT * FROM kategori ORDER BY id ASC")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_makanan = trim($_POST['nama_makanan'] ?? '');
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    $porsi_awal = (int)($_POST['porsi_awal'] ?? 0);
    $porsi_tersisa = (int)($_POST['porsi_tersisa'] ?? 0);
    $batas_waktu = trim($_POST['batas_waktu'] ?? '');
    $alamat_ambil = trim($_POST['alamat_ambil'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $status = $_POST['status'] ?? 'tersedia';

    if (empty($nama_makanan) || $kategori_id <= 0 || $porsi_tersisa < 0 || empty($batas_waktu) || empty($alamat_ambil)) {
        $error = 'Semua kolom yang ditandai bintang wajib diisi!';
    } elseif (!in_array($status, ['tersedia', 'habis', 'kedaluwarsa', 'dibatalkan'])) {
        $error = 'Status donasi tidak valid!';
    } elseif ($porsi_awal < 1 || $porsi_tersisa > $porsi_awal) {
        $error = 'Porsi tersisa tidak boleh melebihi porsi awal!';
    } elseif ($status === 'tersedia' && strtotime($batas_waktu) <= time()) {
        $error = 'Batas waktu harus di waktu yang akan datang jika status masih tersedia!';
    } else {
        // Porsi 0 berarti habis
        if ($status === 'tersedia' && $porsi_tersisa === 0) {
            $status = 'habis';
        }

        $foto_name = $donasi['foto'];

        // Cek upload foto baru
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
                $new_filename = 'food_' . $donasi['user_id'] . '_' . time() . '.' . $ext;
                $target_dir = upload_path('makanan');
                if (move_uploaded_file($file_tmp, $target_dir . $new_filename)) {
                    if (!empty($foto_name) && file_exists($target_dir . $foto_name)) {
                        @unlink($target_dir . $foto_name);
                    }
                    $foto_name = $new_filename;
                } else {
                    $error = 'Gagal menyimpan foto baru!';
                }
            }
        }

        if (empty($error)) {
            $update = $pdo->prepare("UPDATE donasi SET nama_makanan = ?, kategori_id = ?, porsi_awal = ?, porsi_tersisa = ?, batas_waktu = ?, alamat_ambil = ?, deskripsi = ?, foto = ?, status = ? WHERE id = ?");
            if ($update->execute([$nama_makanan, $kategori_id, $porsi_awal, $porsi_tersisa, $batas_waktu, $alamat_ambil, $deskripsi, $foto_name, $status, $id])) {
                $_SESSION['flash_success'] = 'Data donasi makanan berhasil diperbarui!';
                header("Location: riwayat.php");
                exit;
            } else {
                $error = 'Gagal memperbarui data donasi!';
            }
        }
    }

    // Jika ada error, tampilkan lagi isian terakhir di form
    $donasi = array_merge($donasi, [
        'nama_makanan'  => $nama_makanan,
        'kategori_id'   => $kategori_id,
        'porsi_awal'    => $porsi_awal,
        'porsi_tersisa' => $porsi_tersisa,
        'batas_waktu'   => $batas_waktu,
        'alamat_ambil'  => $alamat_ambil,
        'deskripsi'     => $deskripsi,
        'status'        => $status,
    ]);
}

$isian = $donasi;
$mode_ubah = true;
$foto_lama = foto_unggahan($donasi['foto'], 'makanan');

// Admin bisa mengubah donasi orang lain, jadi namanya diambil dari pemilik donasi
$stmt = $pdo->prepare("SELECT nama FROM users WHERE id = ?");
$stmt->execute([$donasi['user_id']]);
$nama_penyedia = $stmt->fetchColumn();

$page_title = 'Ubah Donasi';
$menu_aktif = 'donasi';
$judul = ['Ubah', 'donasi'];
require_once __DIR__ . '/../includes/header_dashboard.php';
require __DIR__ . '/../includes/form_donasi.php';
require_once __DIR__ . '/../includes/footer_dashboard.php';
