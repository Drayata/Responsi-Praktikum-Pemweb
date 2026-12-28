<?php
// includes/tampilan.php
// Helper tampilan: ilustrasi, badge status, format waktu, ikon, dan pemilih layout

// ---------- Aset ----------

// URL aset dengan nomor versi, supaya browser tidak memakai file lama
function aset(string $path): string
{
    $berkas = __DIR__ . '/../assets/' . $path;
    return base_url('assets/' . $path) . '?v=' . (is_file($berkas) ? filemtime($berkas) : 0);
}

// Kata kunci nama makanan untuk tiap ilustrasi. Dipakai juga oleh pratinjau di script.js.
const POLA_ILUSTRASI = [
    'soto'  => '\b(soto|mie|mi|bakso|sup|sop|rawon)\b',
    'kue'   => '\b(kue|lapis|klepon|jajanan)\b',
    'sayur' => '\b(sayur|sayuran|bayam|wortel|kangkung|sawi)\b',
    'roti'  => '\b(roti|donat|bolu|pastry)\b',
    'buah'  => '\b(buah|pisang|apel|jeruk|semangka|melon)\b',
];
const ILUSTRASI_KATEGORI = ['makanan-berat' => 'nasi', 'roti-kue' => 'roti', 'buah-sayur' => 'buah'];

function ilustrasi_makanan(string $nama, string $slug = ''): string
{
    $berkas = ILUSTRASI_KATEGORI[$slug] ?? 'nasi';
    foreach (POLA_ILUSTRASI as $jenis => $pola) {
        if (preg_match("/$pola/", strtolower($nama))) {
            $berkas = $jenis;
            break;
        }
    }
    return base_url('assets/img/makanan-' . $berkas . '.svg');
}

// Foto unggahan, atau null jika tidak ada atau filenya hilang
function foto_unggahan(?string $foto, string $jenis): ?string
{
    return !empty($foto) && is_file(upload_path($jenis) . $foto) ? upload_url($foto, $jenis) : null;
}

// Foto unggahan diutamakan, ilustrasi sebagai pengganti
function gambar_makanan(?string $foto, string $nama, string $slug = ''): string
{
    return foto_unggahan($foto, 'makanan') ?? ilustrasi_makanan($nama, $slug);
}

// Ikon garis 24x24
function ikon(string $nama, int $ukuran = 22): string
{
    $jalur = [
        'lonceng'    => 'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0',
        'donasi'     => 'M12 3l8 4.5v9L12 21l-8-4.5v-9zM4 7.5l8 4.5 8-4.5M12 12v9',
        'verifikasi' => 'M4 5h16v14H4zM8.5 12l2.5 2.5 4.5-5',
        'ringkasan'  => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
        'pengguna'   => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.3a3.5 3.5 0 0 1 0 6.4M18 14.5c2.2.8 3.5 2.8 3.5 5.5',
        'kategori'   => 'M4 4h8l8.5 8.5-8 8L4 12zM8 8h.01',
    ][$nama];
    return '<svg width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $jalur . '"></path></svg>';
}

// ---------- Status donasi ----------

const STATUS_DONASI = [
    'tersedia'    => 'Tersedia',
    'habis'       => 'Habis',
    'kedaluwarsa' => 'Kedaluwarsa',
    'dibatalkan'  => 'Dibatalkan',
];

// Donasi "tersedia" yang batas waktunya sudah lewat dianggap kedaluwarsa
function status_donasi(array $donasi): string
{
    $lewat = strtotime($donasi['batas_waktu']) <= time();
    return $donasi['status'] === 'tersedia' && $lewat ? 'kedaluwarsa' : $donasi['status'];
}

// Syarat SQL yang sejalan dengan status_donasi(). Tabel donasi harus beralias d.
function syarat_status(string $status): string
{
    return [
        'tersedia'    => "(d.status = 'tersedia' AND d.batas_waktu > NOW())",
        'habis'       => "d.status = 'habis'",
        'kedaluwarsa' => "(d.status = 'kedaluwarsa' OR (d.status = 'tersedia' AND d.batas_waktu <= NOW()))",
        'dibatalkan'  => "d.status = 'dibatalkan'",
    ][$status] ?? '1=1';
}

function badge_status(string $status): string
{
    return '<span class="badge badge-' . $status . '">' . (STATUS_DONASI[$status] ?? htmlspecialchars($status)) . '</span>';
}

// ---------- Angka dan waktu ----------

const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BULAN_PENDEK = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

// 1234.5 menjadi "1.234,5", dan 217.0 menjadi "217"
function angka(float $nilai): string
{
    return preg_replace('/,0$/', '', number_format($nilai, 1, ',', '.'));
}

// "29 Desember 2026"
function tanggal_panjang(string $waktu): string
{
    $t = strtotime($waktu);
    return date('j', $t) . ' ' . BULAN[(int)date('n', $t)] . ' ' . date('Y', $t);
}

// "29 Des"
function tanggal_pendek(string $waktu): string
{
    $t = strtotime($waktu);
    return date('j', $t) . ' ' . BULAN_PENDEK[(int)date('n', $t)];
}

// "Hari ini", "Besok", atau "2 Jan"
function hari_relatif(string $waktu): string
{
    $tanggal = date('Y-m-d', strtotime($waktu));
    if ($tanggal === date('Y-m-d')) {
        return 'Hari ini';
    }
    return $tanggal === date('Y-m-d', strtotime('tomorrow')) ? 'Besok' : tanggal_pendek($waktu);
}

// "20.00"
function jam(string $waktu): string
{
    return date('H.i', strtotime($waktu));
}

// "20.00" untuk hari ini, "Besok 08.00" atau "2 Jan 08.00" untuk hari lain
function batas_ambil(string $waktu): string
{
    $hari = hari_relatif($waktu);
    return ($hari === 'Hari ini' ? '' : $hari . ' ') . jam($waktu);
}

// 089876543210 menjadi 0898-7654-3210
function format_hp(string $nomor): string
{
    return ctype_digit($nomor) ? implode('-', str_split($nomor, 4)) : $nomor;
}

// ---------- Pengguna ----------

// Foto profil, atau huruf awal nama. Bukan potret ilustrasi, supaya tidak menampilkan wajah orang lain.
function avatar(?string $foto, string $nama): string
{
    $url = foto_unggahan($foto, 'avatars');
    return $url
        ? '<img src="' . htmlspecialchars($url) . '" alt="">'
        : '<span class="inisial" aria-hidden="true">' . htmlspecialchars(mb_strtoupper(mb_substr($nama, 0, 1))) . '</span>';
}

function punya_dashboard(?array $user): bool
{
    return $user !== null && in_array($user['role'], ['penyedia', 'admin'], true);
}

// Halaman awal dashboard menurut role
function url_dashboard(array $user): string
{
    return base_url($user['role'] === 'admin' ? 'admin/index.php' : 'donasi/riwayat.php');
}

// Jumlah pesanan yang menunggu diambil dari donasi milik penyedia
function jumlah_menunggu(PDO $pdo, int $user_id): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan p JOIN donasi d ON p.donasi_id = d.id WHERE d.user_id = ? AND p.status = 'menunggu'");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}

// ---------- Layout ----------

// Path header dan footer untuk halaman yang dipakai semua role.
// Panggil lewat require di halaman, supaya variabel halaman terbaca.
function path_header(): string
{
    return __DIR__ . (punya_dashboard(current_user()) ? '/header_dashboard.php' : '/header.php');
}

function path_footer(): string
{
    return __DIR__ . (punya_dashboard(current_user()) ? '/footer_dashboard.php' : '/footer.php');
}

// Judul halaman dua warna, misalnya ['Pesanan', 'saya']
function judul(array $judul): string
{
    return htmlspecialchars($judul[0]) . (isset($judul[1]) ? ' <span class="aksen">' . htmlspecialchars($judul[1]) . '</span>' : '');
}

// Query string dari parameter yang terisi saja, misalnya "?role=admin&search=budi"
function kueri(array $parameter): string
{
    $isi = http_build_query(array_filter($parameter, fn($nilai) => $nilai !== ''));
    return $isi === '' ? '' : '?' . $isi;
}

// Atribut penanda tautan aktif
function aktif(bool $ya): string
{
    return $ya ? ' aria-current="page"' : '';
}
