<?php
// notifikasi/index.php - Daftar notifikasi pengguna
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

require_login();
$page_title = 'Notifikasi';
$judul = ['Notifikasi'];
$user = current_user();

// Ambil notifikasi
$stmt = $pdo->prepare("
    SELECT n.*, d.nama_makanan, d.user_id AS penyedia_id
    FROM notifikasi n
    LEFT JOIN donasi d ON n.link LIKE CONCAT('%donasi_id=%', d.id, '%')
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 50
");
$stmt->execute([$user['id']]);
$notifikasi = $stmt->fetchAll();

// Tandai sudah dibaca SETELAH data diambil, agar yang baru masih bisa disorot di bawah
try {
    $pdo->prepare("UPDATE notifikasi SET is_read = 1 WHERE user_id = ? AND is_read = 0")
        ->execute([$user['id']]);
} catch (PDOException $e) {
    // Non-critical
}

require_once path_header();
?>

<div class="wadah isi">
    <?php if (empty($notifikasi)): ?>
        <div class="kartu kosong daftar-notif">
            <h2>Belum ada notifikasi</h2>
            <p>Kabar baru akan muncul di sini.</p>
            <div>
                <?php if (punya_dashboard($user)): ?>
                    <a href="<?= url_dashboard($user) ?>" class="btn btn-garis"><?= $user['role'] === 'admin' ? 'Kembali ke panel admin' : 'Kembali ke donasi saya' ?></a>
                <?php else: ?>
                    <a href="<?= base_url('index.php#makanan') ?>" class="btn btn-garis">Cari makanan</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="daftar-notif">
            <?php foreach ($notifikasi as $row): ?>
                <a href="<?= htmlspecialchars($row['link'] ?? '') ?>" class="notif<?= $row['is_read'] ? '' : ' baru' ?>">
                    <span>
                        <strong><?= htmlspecialchars($row['judul']) ?><?php if (!$row['is_read']): ?><span class="sr"> (baru)</span><?php endif; ?></strong>
                        <?= htmlspecialchars($row['pesan']) ?>
                    </span>
                    <time datetime="<?= date('c', strtotime($row['created_at'])) ?>"><?= hari_relatif($row['created_at']) . ', ' . jam($row['created_at']) ?></time>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once path_footer(); ?>
