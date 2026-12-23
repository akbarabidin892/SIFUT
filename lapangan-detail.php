<?php
/**
 * B3 — Detail lapangan + slot pada satu tanggal (REQ-2.3).
 * Slot "kosong/terisi" dibaca dari database setiap halaman dibuka.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/service-booking.php';
require_role('penyewa');

$id = (int) ($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM lapangans WHERE id = ? AND deleted_at IS NULL');
$st->execute([$id]);
$lapangan = $st->fetch();

if (!$lapangan) {
    abort_page(404, 'Lapangan tidak ditemukan', 'Lapangan yang dimuat mungkin sudah dihapus pengelola.');
}

// validasi tanggal: hari ini sampai H+14 (B3)
$maksTanggal = date('Y-m-d', strtotime('+' . (int) config('app.hari_ke_depan') . ' day'));
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)
    || $tanggal < date('Y-m-d') || $tanggal > $maksTanggal) {
    $tanggal = date('Y-m-d');
}

$st = db()->prepare('SELECT * FROM jadwals WHERE lapangan_id = ? AND tanggal = ? ORDER BY jam_mulai');
$st->execute([$lapangan['id'], $tanggal]);
$slot = $st->fetchAll();

$fasilitas = array_filter(array_map('trim', explode("\n", (string) $lapangan['fasilitas'])));

$judulHalaman = $lapangan['nama'];
$aktif = 'lapangan';
require __DIR__ . '/includes/partials/head.php';
?>

<div class="kepala-detail">
  <a class="tautan-kembali" href="<?= url('lapangan.php') ?>">← Daftar lapangan</a>
  <div class="kartu kartu-detail">
    <div class="foto-detail">
      <img src="<?= url($lapangan['foto'] ?: 'assets/img/lapangan-0.svg') ?>" alt="Foto <?= e($lapangan['nama']) ?>">
    </div>
    <div class="isi-detail">
      <h1><?= e($lapangan['nama']) ?></h1>
      <p class="lokasi-lapangan">📍 <?= e($lapangan['lokasi']) ?></p>
      <p class="harga-besar"><?= rupiah((int) $lapangan['harga_sewa']) ?><small>/jam</small></p>
      <p class="jam-lapangan">🕒 Operasional <?= jam_id($lapangan['jam_buka']) ?>–<?= jam_id($lapangan['jam_tutup']) ?> WIB · slot per 1 jam</p>
      <?php if ($fasilitas): ?>
        <div class="deretan-fasilitas">
          <?php foreach ($fasilitas as $f): ?><span class="chip"><?= e($f) ?></span><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<section class="kartu">
  <div class="kepala-jadwal">
    <h2>Jadwal slot</h2>
    <form method="get" action="<?= url('lapangan-detail.php') ?>" class="pilih-tanggal">
      <input type="hidden" name="id" value="<?= (int) $lapangan['id'] ?>">
      <label for="tanggal">Tanggal</label>
      <input type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>"
             min="<?= date('Y-m-d') ?>" max="<?= $maksTanggal ?>">
      <button class="tombol tombol-hantu" type="submit">Tampilkan</button>
    </form>
  </div>

  <?php if (!$slot): ?>
    <div class="kotak-kosong kotak-kecil">
      <p><strong>Jadwal untuk tanggal ini belum dibangkitkan.</strong></p>
      <p class="catatan-kecil">Slot dibuat pengelola sampai H+<?= (int) config('app.hari_ke_depan') ?>. Coba tanggal lain.</p>
    </div>
  <?php else: ?>
    <p class="keterangan-slot">
      <span class="chip chip-hijau">Tersedia</span>
      <span class="chip chip-merah">Terpesan</span>
      <span class="chip chip-abu">Ditutup / lewat</span>
    </p>
    <div class="grid-slot">
      <?php foreach ($slot as $j):
          $lewat  = strtotime($j['tanggal'] . ' ' . $j['jam_mulai']) <= time();
          $bisa   = jadwal_bisa_dipesan($j);
      ?>
        <?php if ($bisa): ?>
          <a class="slot slot-bisa" href="<?= url('booking-ringkasan.php?jadwal_id=' . (int) $j['id']) ?>">
            <strong><?= jam_id($j['jam_mulai']) ?></strong>
            <span>s.d. <?= jam_id($j['jam_selesai']) ?></span>
            <em><?= rupiah((int) $lapangan['harga_sewa']) ?></em>
            <span class="tanda-slot">Pesan →</span>
          </a>
        <?php elseif ($j['status'] === 'terpesan'): ?>
          <div class="slot slot-terpesan"><strong><?= jam_id($j['jam_mulai']) ?></strong><span>s.d. <?= jam_id($j['jam_selesai']) ?></span><em>Terpesan</em></div>
        <?php elseif ($j['status'] === 'ditutup'): ?>
          <div class="slot slot-ditutup"><strong><?= jam_id($j['jam_mulai']) ?></strong><span>s.d. <?= jam_id($j['jam_selesai']) ?></span><em>Ditutup</em></div>
        <?php else: ?>
          <div class="slot slot-lewat"><strong><?= jam_id($j['jam_mulai']) ?></strong><span>s.d. <?= jam_id($j['jam_selesai']) ?></span><em>Sudah lewat</em></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/partials/foot.php'; ?>
