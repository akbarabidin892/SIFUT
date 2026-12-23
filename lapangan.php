<?php
/**
 * B3 — Daftar lapangan + cari & filter (REQ-2.1, REQ-2.2).
 * Filter lewat query string: ?lokasi=&harga_min=&harga_maks=&halaman=
 */
require_once __DIR__ . '/includes/auth.php';
require_role('penyewa');

$lokasi    = trim($_GET['lokasi'] ?? '');
$hargaMin  = $_GET['harga_min'] ?? '';
$hargaMaks = $_GET['harga_maks'] ?? '';
$filterAktif = false;

$sql  = 'FROM lapangans WHERE deleted_at IS NULL';
$par  = [];

if ($lokasi !== '') {
    $sql .= ' AND lokasi LIKE ?';
    $par[] = "%{$lokasi}%";
    $filterAktif = true;
}
if ($hargaMin !== '' && is_numeric($hargaMin)) {
    $sql .= ' AND harga_sewa >= ?';
    $par[] = (int) $hargaMin;
    $filterAktif = true;
}
if ($hargaMaks !== '' && is_numeric($hargaMaks)) {
    $sql .= ' AND harga_sewa <= ?';
    $par[] = (int) $hargaMaks;
    $filterAktif = true;
}

$hasil = paginate(
    "SELECT COUNT(*) {$sql}", $par,
    "SELECT * {$sql} ORDER BY harga_sewa ASC", $par,
    9
);

$judulHalaman = 'Daftar Lapangan';
$aktif = 'lapangan';
require __DIR__ . '/includes/partials/head.php';
?>

<div class="kepala-halaman">
  <div>
    <h1>Daftar Lapangan</h1>
    <p class="subjudul">Pilih lapangan, cek slot kosong, lalu pesan.</p>
  </div>
</div>

<section class="kartu kartu-filter">
  <form method="get" action="<?= url('lapangan.php') ?>" class="baris-filter">
    <div class="medan">
      <label for="lokasi">Lokasi</label>
      <input type="text" id="lokasi" name="lokasi" value="<?= e($lokasi) ?>" placeholder="mis. Bekasi">
    </div>
    <div class="medan">
      <label for="harga_min">Harga minimal</label>
      <input type="number" id="harga_min" name="harga_min" min="0" step="1000" value="<?= e($hargaMin) ?>" placeholder="0">
    </div>
    <div class="medan">
      <label for="harga_maks">Harga maksimal</label>
      <input type="number" id="harga_maks" name="harga_maks" min="0" step="1000" value="<?= e($hargaMaks) ?>" placeholder="2.000.000">
    </div>
    <div class="medan medan-aksi">
      <button class="tombol tombol-utama" type="submit">Cari</button>
      <?php if ($filterAktif): ?>
        <a class="tombol tombol-hantu" href="<?= url('lapangan.php') ?>">Hapus filter</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<?php if (!$hasil['rows']): ?>
  <div class="kotak-kosong">
    <p class="ikon-kosong">🏟</p>
    <p><strong>Belum ada lapangan di lokasi dan rentang harga ini.</strong></p>
    <a class="tombol tombol-hantu" href="<?= url('lapangan.php') ?>">Hapus filter</a>
  </div>
<?php else: ?>
  <p class="jumlah-hasil"><?= $hasil['total'] ?> lapangan ditemukan · diurutkan dari harga termurah</p>
  <div class="grid-lapangan">
    <?php foreach ($hasil['rows'] as $l): ?>
      <a class="kartu-lapangan" href="<?= url('lapangan-detail.php?id=' . (int) $l['id']) ?>">
        <div class="foto-lapangan">
          <img src="<?= url($l['foto'] ?: 'assets/img/lapangan-0.svg') ?>" alt="Foto <?= e($l['nama']) ?>" loading="lazy">
        </div>
        <div class="badan-lapangan">
          <h3><?= e($l['nama']) ?></h3>
          <p class="lokasi-lapangan">📍 <?= e($l['lokasi']) ?></p>
          <p class="jam-lapangan">🕒 <?= jam_id($l['jam_buka']) ?>–<?= jam_id($l['jam_tutup']) ?> · slot 1 jam sampai H+<?= (int) config('app.hari_ke_depan') ?></p>
        </div>
        <div class="kaki-lapangan">
          <span class="harga-lapangan"><?= rupiah((int) $l['harga_sewa']) ?><small>/jam</small></span>
          <span class="tombol tombol-kecil">Lihat jadwal →</span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  <?= tautan_paginasi($hasil['halaman'], $hasil['total_halaman']) ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/partials/foot.php'; ?>
