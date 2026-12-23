<?php
/** B7 — Form tambah/ubah lapangan (REQ-6.1, REQ-6.2). Validasi sama pada sisi simpan. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$lapangan = null;

if ($id > 0) {
    $st = db()->prepare('SELECT * FROM lapangans WHERE id = ? AND deleted_at IS NULL');
    $st->execute([$id]);
    $lapangan = $st->fetch();
    if (!$lapangan) {
        abort_page(404, 'Lapangan tidak ditemukan', 'Lapangan yang diubah tidak ada atau sudah dihapus.');
    }
}

$judulHalaman = $lapangan ? 'Ubah Lapangan' : 'Tambah Lapangan';
$aktif = 'lapangan';
require __DIR__ . '/../includes/partials/head-admin.php';
?>

<div class="kepala-halaman">
  <a class="tautan-kembali" href="<?= url('admin/lapangan.php') ?>">← Kelola lapangan</a>
  <h1><?= $lapangan ? 'Ubah Lapangan' : 'Tambah Lapangan' ?></h1>
  <?php if ($lapangan): ?>
    <p class="subjudul">
      Mengubah jam operasional hanya mempengaruhi slot masa depan yang masih tersedia; slot yang sudah terpesan tidak disentuh.
    </p>
  <?php else: ?>
    <p class="subjudul">Setelah disimpan, slot per 1 jam langsung dibangkitkan sampai H+<?= (int) config('app.hari_ke_depan') ?>.</p>
  <?php endif; ?>
</div>

<div class="kartu kartu-form-lebar">
  <form method="post" action="<?= url('admin/lapangan-simpan.php') ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($lapangan['id'] ?? 0) ?>">

    <div class="baris-medan">
      <div class="medan">
        <label for="nama">Nama lapangan <span class="wajib">wajib</span></label>
        <input type="text" id="nama" name="nama" value="<?= old('nama', $lapangan['nama'] ?? '') ?>" maxlength="100" required>
      </div>
      <div class="medan">
        <label for="harga_sewa">Harga sewa per jam (Rp) <span class="wajib">wajib</span></label>
        <input type="number" id="harga_sewa" name="harga_sewa" min="10000" max="2000000" step="1000"
               value="<?= old('harga_sewa', $lapangan['harga_sewa'] ?? '') ?>" required>
        <p class="bantuan">Minimal Rp10.000, maksimal Rp2.000.000.</p>
      </div>
    </div>

    <div class="medan">
      <label for="lokasi">Lokasi / alamat <span class="wajib">wajib</span></label>
      <input type="text" id="lokasi" name="lokasi" value="<?= old('lokasi', $lapangan['lokasi'] ?? '') ?>" maxlength="200" required>
    </div>

    <div class="medan">
      <label for="fasilitas">Fasilitas (satu per baris)</label>
      <textarea id="fasilitas" name="fasilitas" rows="4" maxlength="1000"
                placeholder="Kamar mandi&#10;Parkir&#10;Kantin"><?= old('fasilitas', $lapangan['fasilitas'] ?? '') ?></textarea>
    </div>

    <div class="baris-medan">
      <div class="medan">
        <label for="jam_buka">Jam buka <span class="wajib">wajib</span></label>
        <input type="time" id="jam_buka" name="jam_buka" value="<?= old('jam_buka', substr($lapangan['jam_buka'] ?? '08:00:00', 0, 5)) ?>" required>
      </div>
      <div class="medan">
        <label for="jam_tutup">Jam tutup <span class="wajib">wajib</span></label>
        <input type="time" id="jam_tutup" name="jam_tutup" value="<?= old('jam_tutup', substr($lapangan['jam_tutup'] ?? '23:00:00', 0, 5)) ?>" required>
        <p class="bantuan">Harus setelah jam buka, pada hari yang sama.</p>
      </div>
    </div>

    <div class="medan">
      <label for="foto">Foto lapangan (JPG/PNG/WebP, maks 3 MB)</label>
      <?php if (!empty($lapangan['foto'])): ?>
        <div class="pratinjau-ada">
          <img src="<?= url($lapangan['foto']) ?>" alt="Foto saat ini">
          <small>Foto saat ini — pilih berkas baru bila ingin mengganti.</small>
        </div>
      <?php endif; ?>
      <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
      <img class="pratinjau-bukti" data-preview-of="foto" alt="Pratinjau foto" hidden>
    </div>

    <div class="baris-tombol">
      <button class="tombol tombol-utama" type="submit"><?= $lapangan ? 'Simpan Perubahan' : 'Simpan & Bangkitkan Slot' ?></button>
      <a class="tombol tombol-hantu" href="<?= url('admin/lapangan.php') ?>">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/partials/foot.php'; ?>
