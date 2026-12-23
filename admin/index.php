<?php
/** Dashboard admin: ringkasan pesanan, pendapatan bulan ini, antrean verifikasi. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/service-booking.php';
require_role('admin');

$hariIni = date('Y-m-d');

// kartu statistik
$menungguVerif  = (int) db()->query("SELECT COUNT(*) FROM bookings WHERE status = 'menunggu_verifikasi'")->fetchColumn();
$stHariIni = db()->prepare('SELECT COUNT(*) FROM bookings WHERE created_at >= ?');
$stHariIni->execute([date('Y-m-d') . ' 00:00:00']);
$pesananHariIni = (int) $stHariIni->fetchColumn();
$jumlahLapangan = (int) db()->query('SELECT COUNT(*) FROM lapangans WHERE deleted_at IS NULL')->fetchColumn();

$st = db()->prepare(
    "SELECT COALESCE(SUM(b.total_biaya), 0)
     FROM bookings b JOIN jadwals j ON j.id = b.jadwal_id
     WHERE b.status = 'terkonfirmasi' AND j.tanggal BETWEEN ? AND ?"
);
$st->execute([date('Y-m-01'), date('Y-m-t')]);
$pendapatanBulan = (int) $st->fetchColumn();

// pesanan terbaru
$terbaru = db()->query(
    'SELECT b.*, u.nama AS penyewa_nama, j.tanggal, j.jam_mulai, j.jam_selesai, l.nama AS lapangan_nama
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN jadwals j ON j.id = b.jadwal_id
     JOIN lapangans l ON l.id = j.lapangan_id
     ORDER BY b.created_at DESC, b.id DESC
     LIMIT 8'
)->fetchAll();

$judulHalaman = 'Dashboard Admin';
$aktif = 'beranda';
require __DIR__ . '/../includes/partials/head-admin.php';
?>

<div class="kepala-halaman">
  <div>
    <h1>Dashboard</h1>
    <p class="subjudul">Ringkasan operasional lapangan hari ini.</p>
  </div>
  <a class="tombol tombol-utama" href="<?= url('admin/lapangan-form.php') ?>">+ Tambah Lapangan</a>
</div>

<div class="grid-statistik">
  <a class="kartu-statistik" href="<?= url('admin/verifikasi.php') ?>">
    <span class="angka"><?= $menungguVerif ?></span>
    <span class="label">Menunggu verifikasi</span>
    <span class="catatan">antrean pembayaran perlu dicek</span>
  </a>
  <div class="kartu-statistik">
    <span class="angka"><?= $pesananHariIni ?></span>
    <span class="label">Pesanan hari ini</span>
    <span class="catatan">sejak jam 00.00 WIB</span>
  </div>
  <div class="kartu-statistik">
    <span class="angka"><?= rupiah($pendapatanBulan) ?></span>
    <span class="label">Pendapatan bulan ini</span>
    <span class="catatan">hanya pesanan terkonfirmasi (tanggal main)</span>
  </div>
  <div class="kartu-statistik">
    <span class="angka"><?= $jumlahLapangan ?></span>
    <span class="label">Lapangan aktif</span>
    <span class="catatan">slot otomatis dibangkitkan sampai H+<?= (int) config('app.hari_ke_depan') ?></span>
  </div>
</div>

<section class="kartu">
  <div class="kepala-tabel">
    <h2>Pesanan terbaru</h2>
    <a class="tautan" href="<?= url('admin/verifikasi.php') ?>">Lihat antrean verifikasi →</a>
  </div>
  <?php if (!$terbaru): ?>
    <div class="kotak-kosong kotak-kecil"><p>Belum ada pesanan masuk.</p></div>
  <?php else: ?>
    <div class="wadah-tabel">
      <table class="tabel">
        <thead>
          <tr><th>Kode</th><th>Penyewa</th><th>Lapangan</th><th>Jadwal main</th><th>Total</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($terbaru as $b): $tampil = status_tampil($b, $b); ?>
            <tr>
              <td class="kode"><?= kode_booking((int) $b['id']) ?></td>
              <td><?= e($b['penyewa_nama']) ?></td>
              <td><?= e($b['lapangan_nama']) ?></td>
              <td><?= tgl_id($b['tanggal'], false) ?><br><small><?= jam_id($b['jam_mulai']) ?>–<?= jam_id($b['jam_selesai']) ?></small></td>
              <td><?= rupiah((int) $b['total_biaya']) ?></td>
              <td><?= badge_status($tampil) ?></td>
              <td>
                <?php if ($b['status'] === 'menunggu_verifikasi'): ?>
                  <a class="tombol tombol-kecil" href="<?= url('admin/verifikasi-detail.php?id=' . (int) $b['id']) ?>">Verifikasi</a>
                <?php else: ?>
                  <a class="tombol-hantu tombol-kecil" href="<?= url('admin/verifikasi-detail.php?id=' . (int) $b['id']) ?>">Detail</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="kartu">
  <h2>Perawatan berkala</h2>
  <p class="catatan-kecil">
    Jadwal H+<?= (int) config('app.hari_ke_depan') ?> dibangkitkan otomatis oleh <code>cron/buat-jadwal.php</code> (jalankan harian),
    dan pesanan yang melewati batas pembayaran dibatalkan oleh <code>cron/batal-otomatis.php</code> (jalankan tiap 5 menit).
    Panduan penjadwalan ada di README.
  </p>
  <form method="post" action="<?= url('admin/jalankan-perawatan.php') ?>" class="baris-tombol">
    <?= csrf_field() ?>
    <button class="tombol tombol-hantu" name="tugas" value="jadwal" type="submit">Bangkitkan slot sekarang</button>
    <button class="tombol tombol-hantu" name="tugas" value="batal" type="submit">Batalkan pesanan kedaluwarsa</button>
  </form>
</section>

<?php require __DIR__ . '/../includes/partials/foot.php'; ?>
