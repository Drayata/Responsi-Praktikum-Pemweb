<?php
// includes/form_donasi.php
// Form donasi dan kartu pratinjau, dipakai oleh donasi/tambah.php dan donasi/edit.php.
// Halaman pemanggil mengisi:
//   $isian         nilai form (nama_makanan, kategori_id, batas_waktu, alamat_ambil, deskripsi, porsi...)
//   $kategori_list daftar kategori
//   $mode_ubah     true di halaman ubah: ada porsi awal, porsi tersisa, dan status
//   $foto_lama     URL foto yang sudah tersimpan, atau null
//   $nama_penyedia nama yang tampil di pratinjau
$field_porsi = $mode_ubah ? 'porsi_tersisa' : 'porsi';
$slug_isian = '';
foreach ($kategori_list as $kat) {
    if ($kat['id'] == $isian['kategori_id']) {
        $slug_isian = $kat['slug'];
    }
}
$waktu_isian = $isian['batas_waktu'] !== '' ? date('Y-m-d\TH:i', strtotime($isian['batas_waktu'])) : '';
?>
<div class="donasi-susun">
    <form id="formDonasi" method="POST" action="<?= $mode_ubah ? 'edit.php?id=' . $id : 'tambah.php' ?>" enctype="multipart/form-data" class="kartu kisi-form">
        <div class="kolom selebar">
            <label for="nama_makanan">Nama makanan</label>
            <input type="text" id="nama_makanan" name="nama_makanan" class="masukan" maxlength="150" placeholder="Misalnya nasi kotak ayam bakar" value="<?= htmlspecialchars($isian['nama_makanan']) ?>" required>
        </div>
        <fieldset class="selebar">
            <legend class="label-form">Kategori</legend>
            <div class="chip-baris">
                <?php foreach ($kategori_list as $kat): ?>
                    <label class="btn-kecil pilihan">
                        <input type="radio" name="kategori_id" value="<?= $kat['id'] ?>" data-gambar="<?= ILUSTRASI_KATEGORI[$kat['slug']] ?? 'nasi' ?>" <?= $isian['kategori_id'] == $kat['id'] ? 'checked' : '' ?> required>
                        <?= htmlspecialchars($kat['nama_kategori']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="kolom">
            <label for="<?= $field_porsi ?>"><?= $mode_ubah ? 'Porsi tersisa' : 'Jumlah porsi' ?></label>
            <input type="number" id="<?= $field_porsi ?>" name="<?= $field_porsi ?>" class="masukan" min="<?= $mode_ubah ? 0 : 1 ?>" max="500" value="<?= htmlspecialchars($isian[$field_porsi]) ?>" required>
        </div>
        <div class="kolom">
            <label for="batas_waktu">Ambil sebelum</label>
            <input type="datetime-local" id="batas_waktu" name="batas_waktu" class="masukan" value="<?= $waktu_isian ?>" required>
        </div>
        <?php if ($mode_ubah): ?>
            <div class="kolom">
                <label for="porsi_awal">Porsi awal</label>
                <input type="number" id="porsi_awal" name="porsi_awal" class="masukan" min="1" max="500" value="<?= htmlspecialchars($isian['porsi_awal']) ?>" required>
            </div>
            <div class="kolom">
                <label for="status">Status</label>
                <select id="status" name="status" class="masukan" required>
                    <?php foreach (STATUS_DONASI as $nilai => $label): ?>
                        <option value="<?= $nilai ?>" <?= $isian['status'] === $nilai ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="kolom selebar">
            <label for="alamat_ambil">Alamat pengambilan</label>
            <textarea id="alamat_ambil" name="alamat_ambil" class="masukan" rows="2" required><?= htmlspecialchars($isian['alamat_ambil']) ?></textarea>
        </div>
        <div class="kolom selebar">
            <label for="deskripsi">Kondisi makanan (opsional)</label>
            <textarea id="deskripsi" name="deskripsi" class="masukan" rows="3" placeholder="Misalnya: masih hangat, sambal dipisah, bawa wadah sendiri"><?= htmlspecialchars($isian['deskripsi'] ?? '') ?></textarea>
        </div>
        <div class="kolom selebar">
            <label for="foto"><?= $foto_lama ? 'Ganti foto (opsional)' : 'Foto (opsional)' ?></label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" data-maks="3" aria-describedby="petunjukFoto">
            <p id="petunjukFoto" class="petunjuk">JPG, PNG, atau WEBP, maksimal 3 MB. Tanpa foto, ilustrasi kategori yang tampil.</p>
        </div>
        <div class="selebar baris-tombol">
            <button type="submit" class="btn btn-oranye"><?= $mode_ubah ? 'Simpan perubahan' : 'Bagikan makanan' ?></button>
            <a href="riwayat.php" class="btn btn-garis">Batal</a>
        </div>
    </form>

    <!-- script.js memperbarui kartu ini sambil form diisi -->
    <aside id="pratinjau" class="pratinjau" aria-label="Pratinjau"
           data-penyedia="<?= htmlspecialchars($nama_penyedia) ?>"
           data-porsi="<?= $field_porsi ?>"
           data-foto="<?= $foto_lama ? 1 : 0 ?>"
           data-gambar="<?= base_url('assets/img/makanan-JENIS.svg') ?>"
           data-pola="<?= htmlspecialchars(json_encode(POLA_ILUSTRASI)) ?>">
        <p>Yang dilihat penerima</p>
        <article class="kartu makanan">
            <div class="gambar"><img id="gambarPratinjau" src="<?= htmlspecialchars($foto_lama ?? ilustrasi_makanan($isian['nama_makanan'], $slug_isian)) ?>" alt=""></div>
            <div class="makanan-isi">
                <div class="makanan-kepala">
                    <h2 data-isi="nama"><?= htmlspecialchars($isian['nama_makanan'] ?: 'Nama makanan') ?></h2>
                    <div class="batas"><small>Ambil sebelum</small> <strong class="anton" data-isi="batas"><?= $waktu_isian ? batas_ambil($waktu_isian) : '--.--' ?></strong></div>
                </div>
                <p data-isi="alamat"><?= htmlspecialchars($nama_penyedia . ($isian['alamat_ambil'] !== '' ? ', ' . $isian['alamat_ambil'] : '')) ?></p>
                <p class="kondisi" data-isi="kondisi"><?= htmlspecialchars($isian['deskripsi'] ?? '') ?></p>
                <div><strong data-isi="porsi"><?= (int)$isian[$field_porsi] ?> porsi</strong> tersisa</div>
            </div>
        </article>
    </aside>
</div>
