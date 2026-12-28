<?php
// includes/auth_check.php
// Helper autentikasi dan otorisasi role native PHP

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'     => $_SESSION['user_id'] ?? null,
        'nama'   => $_SESSION['user_nama'] ?? 'Pengguna',
        'email'  => $_SESSION['user_email'] ?? '',
        'role'   => $_SESSION['user_role'] ?? 'penerima',
        'foto'   => $_SESSION['user_foto'] ?? 'default-avatar.png',
    ];
}

// Samakan data session dengan database, supaya perubahan role atau
// penghapusan akun oleh admin langsung berlaku tanpa menunggu logout
function sinkron_session() {
    global $pdo;
    if (!is_logged_in()) {
        return;
    }
    $stmt = $pdo->prepare("SELECT nama, role, foto FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $data = $stmt->fetch();

    if (!$data) {
        session_unset(); // akun sudah dihapus
        return;
    }
    $_SESSION['user_nama'] = $data['nama'];
    $_SESSION['user_role'] = $data['role'];
    $_SESSION['user_foto'] = $data['foto'];
}

// Gunakan base_url() untuk redirect yang konsisten di localhost dan hosting
function require_login($redirect_url = null) {
    sinkron_session();
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.';
        if ($redirect_url === null) {
            $redirect_url = base_url('auth/login.php');
        }
        header("Location: " . $redirect_url);
        exit;
    }
}

function require_role($allowed_roles = [], $redirect_url = null) {
    require_login();
    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    $role = $_SESSION['user_role'] ?? '';
    if (!in_array($role, $allowed_roles)) {
        $_SESSION['flash_error'] = 'Kamu tidak memiliki izin untuk mengakses halaman tersebut.';
        if ($redirect_url === null) {
            $redirect_url = base_url('index.php');
        }
        header("Location: " . $redirect_url);
        exit;
    }
}