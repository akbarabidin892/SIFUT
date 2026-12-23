<?php
/**
 * B6 langkah 1 — Riwayat pemesanan milik sendiri (REQ-5.1).
 * Status memakai status_tampil: terkonfirmasi yang waktunya sudah lewat berlabel "Selesai".
 */
require_once __DIR__ . '/includes/auth.php';
require_role('penyewa');

$user = auth_user();

$hasil = paginate(
    'SELECT COUNT(*) FROM bookings WHERE user_id = ?',
    [(int) $user['id']],
    'SELECT b.*, j.tanggal, j.jam_mulai, j.jam_selesai,
            l.nama AS lapangan_nama, l.lokasi
     FROM bookings b
     JOIN jadwals j   ON j.id = b.jadwal_id
     JOIN lapangans l ON l.id = j.lapangan_id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC, b.id DESC',
    [(int) $user['id']],
    10
);

$judulHalaman = 'Riwayat Pemesanan';
$aktif = 'riwayat';
require __DIR__ . '/includes/partials/head.php';
?>

<div class="kepala-halaman">
  <div>
    <h1>Riwayat Pemesanan</h1>
    <p class="subjudul">Semua pesananmu, terbaru di atas.</p>
  </div>
</div>

<?php if (!$hasil['rows']): ?>
  <div class="kotak-kosong">
    <p class="ikon-kosong">📋</p>
    <p><strong>Belum ada pesanan.</strong></p>
    <a class="tombol tombol-utama" href="<?= url('lapangan.php') ?>">Pesan lapangan pertamamu</a>
  </div>
<?php else: ?>
  <div class="daftar-riwayat">
    <?php foreach ($hasil['rows'] as $b): $tampil = status_tampil($b, $b); ?>
      <a class="baris-riwayat" href="<?= url('riwayat-detail.php?id=' . (int) $b['id']) ?>">
        <div class="ringkas-slot">
          <strong><?= tgl_id($b['tanggal']) ?></strong>
          <span><?= jam_id($b['jam_mulai']) ?>–<?= jam_id($b['jam_selesai']) ?> WIB</span>
        </div>
        <div class="ringkas-lapangan">
          <strong><?= e($b['lapangan_nama']) ?></strong>
          <span><?= e($b['lokasi']) ?></span>
        </div>
        <div class="ringkas-kode">
          <span class="kode"><?= kode_booking((int) $b['id']) ?></span>
          <span><?= rupiah((int) $b['total_biaya']) ?></span>
        </div>
        <?= badge_status($tampil) ?>
        <span class="ringkas-aksi">Detail →</span>
      </a>
    <?php endforeach; ?>
  </div>
  <?= tautan_paginasi($hasil['halaman'], $hasil['total_halaman']) ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/partials/foot.php'; ?>
