<?php
// dampak/index.php - Dashboard Dampak SDGs
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/tampilan.php';

$page_title = 'Dampak';
$menu_aktif = 'dampak';
$judul = ['Dampak yang', 'terhitung'];
$subjudul = 'Angka ini dihitung dari pesanan yang sudah diambil.';

// Hitung statistik dampak
try {
    // Porsi Terselamatkan
    $porsi_terselamatkan = (int)$pdo->query("SELECT COALESCE(SUM(jumlah_porsi), 0) FROM pesanan WHERE status = 'selesai'")->fetchColumn();
    
    // Kilogram Sampah Pangan Dicegah (1 porsi = 0.35 kg)
    $kg_sampah_dicegah = round($porsi_terselamatkan * 0.35, 1);
    
    // Emisi CO2 Dicegah (1 kg sampah = 2.5 kg CO2e)
    $co2_dicegah = round($kg_sampah_dicegah * 2.5, 1);
    
    // Penyedia Terlibat
    $penyedia_terlibat = (int)$pdo->query("SELECT COUNT(DISTINCT user_id) FROM donasi")->fetchColumn();
    
    // Penerima Terbantu
    $penerima_terbantu = (int)$pdo->query("SELECT COUNT(DISTINCT user_id) FROM pesanan WHERE status = 'selesai'")->fetchColumn();
    
    // Total donasi makanan
    $total_donasi = (int)$pdo->query("SELECT COUNT(*) FROM donasi")->fetchColumn();
    
    // Donasi aktif
    $donasi_aktif = (int)$pdo->query("SELECT COUNT(*) FROM donasi WHERE status = 'tersedia' AND batas_waktu > NOW()")->fetchColumn();
    
    // Donasi habis
    $donasi_habis = (int)$pdo->query("SELECT COUNT(*) FROM donasi WHERE status = 'habis'")->fetchColumn();
    
    // Rating rata-rata
    $avg_rating = $pdo->query("SELECT COALESCE(AVG(rating), 0) FROM ulasan")->fetchColumn();
    $total_ulasan = (int)$pdo->query("SELECT COUNT(*) FROM ulasan")->fetchColumn();
    
    // Data untuk chart - Porsi per bulan (6 bulan terakhir)
    $chart_data = [];
    for ($i = 5; $i >= 0; $i--) {
        // Hitung dari tanggal 1, supaya tidak meloncat bulan saat tanggal 29-31
        $bulan = strtotime("first day of -$i months");
        $month_start = date('Y-m-01', $bulan);
        $month_end = date('Y-m-t 23:59:59', $bulan);
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah_porsi), 0) FROM pesanan WHERE status = 'selesai' AND waktu_ambil BETWEEN ? AND ?");
        $stmt->execute([$month_start, $month_end]);
        $value = (int)$stmt->fetchColumn();
        $chart_data[] = [
            'bulan' => (int)date('n', $bulan),
            'porsi' => $value
        ];
    }
    
    // Data kategori terpopuler
    $stmt = $pdo->query("
        SELECT k.nama_kategori, COUNT(p.id) as total_pesanan
        FROM pesanan p
        JOIN donasi d ON p.donasi_id = d.id
        JOIN kategori k ON d.kategori_id = k.id
        WHERE p.status = 'selesai'
        GROUP BY k.id, k.nama_kategori
        ORDER BY total_pesanan DESC
    ");
    $kategori_stats = $stmt->fetchAll();
    
} catch (Exception $e) {
    $porsi_terselamatkan = $kg_sampah_dicegah = $co2_dicegah = $penyedia_terlibat = $penerima_terbantu = 0;
    $total_donasi = $donasi_aktif = $donasi_habis = 0;
    $avg_rating = 0;
    $total_ulasan = 0;
    $chart_data = [];
    $kategori_stats = [];
}

// Tinggi batang dihitung terhadap bulan terbanyak, minimal 1 supaya tidak membagi dengan nol
$porsi_terbanyak = max([1, ...array_column($chart_data, 'porsi')]);
$pesanan_terbanyak = max([1, ...array_column($kategori_stats, 'total_pesanan')]);
$ringkasan_grafik = implode(', ', array_map(fn($d) => BULAN[$d['bulan']] . ' ' . $d['porsi'], $chart_data)) . ' porsi';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="wadah isi">
    <div class="kisi-3">
        <article class="kartu besaran latar-oranye">
            <h2 class="label-kartu">Porsi terselamatkan</h2>
            <div>
                <div class="anton"><?= angka($porsi_terselamatkan) ?></div>
                <p>Diambil penerima, bukan dibuang.</p>
            </div>
        </article>
        <article class="kartu besaran">
            <h2 class="label-kartu">Sampah pangan dicegah</h2>
            <div>
                <div class="anton"><?= angka($kg_sampah_dicegah) ?><small> kg</small></div>
                <p>Dengan asumsi 1 porsi = 0,35 kg.</p>
            </div>
        </article>
        <article class="kartu besaran">
            <h2 class="label-kartu">Emisi dicegah</h2>
            <div>
                <div class="anton"><?= angka($co2_dicegah) ?><small> kg CO₂e</small></div>
                <p>Dengan asumsi 1 kg sampah = 2,5 kg CO₂e.</p>
            </div>
        </article>
    </div>

    <div class="kisi-2">
        <section class="kartu panel">
            <h2>Porsi terselamatkan per bulan</h2>
            <div class="grafik" role="img" aria-label="<?= $ringkasan_grafik ?>">
                <?php foreach ($chart_data as $data): ?>
                    <!-- 74% menyisakan tempat untuk angka dan nama bulan -->
                    <div><span class="anton"><?= $data['porsi'] ?></span><i style="--isi: <?= round($data['porsi'] / $porsi_terbanyak * 74, 1) ?>%"></i><span><?= BULAN_PENDEK[$data['bulan']] ?></span></div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="kartu panel populer">
            <h2>Yang paling sering diambil</h2>
            <?php if (empty($kategori_stats)): ?>
                <p class="redup">Belum ada pesanan yang selesai diambil.</p>
            <?php endif; ?>
            <?php foreach ($kategori_stats as $kat): ?>
                <div class="populer-item">
                    <div class="populer-baris"><span><?= htmlspecialchars($kat['nama_kategori']) ?></span><span class="nowrap"><?= $kat['total_pesanan'] ?> pesanan</span></div>
                    <div class="batang" aria-hidden="true"><span style="--isi: <?= round($kat['total_pesanan'] / $pesanan_terbanyak * 100) ?>%"></span></div>
                </div>
            <?php endforeach; ?>
            <footer class="populer-kaki">
                <div>
                    <div class="anton"><?= $total_ulasan > 0 ? angka($avg_rating) : '-' ?> <small>dari 5</small></div>
                    rata-rata <?= angka($total_ulasan) ?> ulasan
                </div>
                <div>
                    <div class="anton"><?= angka($total_donasi) ?></div>
                    donasi dibuat, <?= angka($donasi_aktif) ?> masih aktif
                </div>
            </footer>
        </section>
    </div>

    <h2 class="judul-sdg">Sejalan dengan <span class="aksen">SDGs</span></h2>
    <div class="kisi-4">
        <article class="sdg sdg-2">
            <div class="anton">2</div>
            <div><h3>Tanpa kelaparan</h3><p><?= angka($porsi_terselamatkan) ?> porsi sampai ke orang yang membutuhkan.</p></div>
        </article>
        <article class="sdg sdg-12">
            <div class="anton">12</div>
            <div><h3>Konsumsi bertanggung jawab</h3><p><?= angka($kg_sampah_dicegah) ?> kg makanan tidak berakhir di TPA.</p></div>
        </article>
        <article class="sdg sdg-13">
            <div class="anton">13</div>
            <div><h3>Aksi iklim</h3><p>Sekitar <?= angka($co2_dicegah) ?> kg CO₂e tidak terlepas dari sampah makanan.</p></div>
        </article>
        <article class="sdg sdg-17">
            <div class="anton">17</div>
            <div><h3>Kemitraan</h3><p><?= angka($penyedia_terlibat) ?> penyedia dan <?= angka($penerima_terbantu) ?> penerima terhubung.</p></div>
        </article>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
