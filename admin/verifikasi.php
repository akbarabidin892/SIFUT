<?php
/** B8 langkah 1 — Antrean verifikasi pembayaran (REQ-7.1), yang tertua di atas. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$rows = db()->query(
    'SELECT b.*, u.nama AS penyewa_nama, j.tanggal, j.jam_mulai, j.jam_selesai,
            l.nama AS lapangan_nama, p.bukti_transfer, p.created_at AS bukti_diunggah
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN jadwals j ON j.id = b.jadwal_id
     JOIN lapangans l ON l.id = j.lapangan_id
     JOIN pembayarans p ON p.booking_id = b.id
     WHERE b.status = "menunggu_verifikasi"
     ORDER BY p.created_at ASC, b.id ASC'
)->fetchAll();

$judulHalaman = 'Verifikasi Pembayaran';
$aktif = 'verifikasi';
require __DIR__ . '/../includes/partials/head-admin.php';
?>

<div class="kepala-halaman">
  <div>
    <h1>Verifikasi Pembayaran</h1>
    <p class="subjudul">Pesanan dengan bukti transfer yang menunggu cek. Yang tertua di atas.</p>
  </div>
</div>

<?php if (!$rows): ?>
  <div class="kotak-kosong">
    <p class="ikon-kosong">✅</p>
    <p><strong>Tidak ada pesanan menunggu verifikasi.</strong></p>
    <p class="catatan-kecil">Pesanan baru muncul di sini setelah penyewa mengunggah bukti transfer.</p>
  </div>
<?php else: ?>
  <div class="wadah-tabel kartu">
    <table class="tabel">
      <thead>
        <tr><th>Kode</th><th>Penyewa</th><th>Lapangan & jadwal</th><th>Total</th><th>Bukti diunggah</th><th class="kolom-aksi">Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $b): ?>
          <tr>
            <td class="kode"><?= kode_booking((int) $b['id']) ?></td>
            <td><?= e($b['penyewa_nama']) ?><br><small><?= e($b['penyewa_email'] ?? '') ?></small></td>
            <td><?= e($b['lapangan_nama']) ?><br>
              <small><?= tgl_id($b['tanggal'], false) ?> · <?= jam_id($b['jam_mulai']) ?>–<?= jam_id($b['jam_selesai']) ?></small></td>
            <td><?= rupiah((int) $b['total_biaya']) ?></td>
            <td><?= e(date('d M, H.i', strtotime($b['bukti_diunggah']))) ?> WIB</td>
            <td class="kolom-aksi">
              <a class="tombol tombol-kecil" href="<?= url('admin/verifikasi-detail.php?id=' . (int) $b['id']) ?>">Cek bukti</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/partials/foot.php'; ?>
