<?php
/**
 * B4 langkah 2 — Ringkasan pemesanan (REQ-3.3, «include» Lihat Ringkasan Pemesanan).
 * Ketersediaan dicek ulang di sini, tetapi pengecekan yang menentukan tetap
 * di dalam transaksi saat Konfirmasi (booking-simpan.php).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/service-booking.php';
require_role('penyewa');

$jadwalId = (int) ($_GET['jadwal_id'] ?? 0);
$jadwal = $jadwalId ? jadwal_dengan_lapangan($jadwalId) : null;

if (!$jadwal || !jadwal_bisa_dipesan($jadwal)) {
    // cabang "Slot Tidak Tersedia"
    flash('gagal', 'Slot ini sudah dipesan pengguna lain atau sudah lewat. Pilih jam lain.');
    redirect('lapangan.php');
}

$total = (int) $jadwal['harga_sewa'];

$judulHalaman = 'Ringkasan Pemesanan';
$aktif = 'lapangan';
require __DIR__ . '/includes/partials/head.php';
?>

<div class="kepala-halaman">
  <a class="tautan-kembali" href="<?= url('lapangan-detail.php?id=' . (int) $jadwal['lapangan_id'] . '&tanggal=' . $jadwal['tanggal']) ?>">← Kembali ke jadwal</a>
  <h1>Ringkasan Pemesanan</h1>
  <p class="subjudul">Periksa detail sebelum mengonfirmasi. Satu pesanan untuk satu slot 1 jam.</p>
</div>

<div class="kartu kartu-ringkasan">
  <table class="tabel-ringkasan">
    <tbody>
      <tr><th>Lapangan</th><td><?= e($jadwal['lapangan_nama']) ?></td></tr>
      <tr><th>Lokasi</th><td><?= e($jadwal['lokasi']) ?></td></tr>
      <tr><th>Tanggal main</th><td><?= tgl_id($jadwal['tanggal']) ?></td></tr>
      <tr><th>Jam</th><td><?= jam_id($jadwal['jam_mulai']) ?> – <?= jam_id($jadwal['jam_selesai']) ?> WIB (1 jam)</td></tr>
      <tr><th>Harga per jam</th><td><?= rupiah($total) ?></td></tr>
      <tr class="baris-total"><th>Total biaya</th><td><?= rupiah($total) ?></td></tr>
    </tbody>
  </table>

  <div class="kotak-info">
    <strong>Setelah konfirmasi:</strong>
    <ul>
      <li>Slot langsung dikunci untukmu dan status pesanan menjadi <em>Menunggu Pembayaran</em>.</li>
      <li>Unggah bukti transfer maksimal <?= (int) config('app.batas_bayar_jam') ?> jam sejak pesanan dibuat (tidak melewati jam mulai main).</li>
      <li>Pesanan sah setelah bukti diverifikasi pengelola.</li>
    </ul>
  </div>

  <form method="post" action="<?= url('booking-simpan.php') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="jadwal_id" value="<?= (int) $jadwal['id'] ?>">
    <div class="baris-tombol">
      <button class="tombol tombol-utama" type="submit">Konfirmasi Pesanan</button>
      <a class="tombol tombol-hantu" href="<?= url('lapangan-detail.php?id=' . (int) $jadwal['lapangan_id'] . '&tanggal=' . $jadwal['tanggal']) ?>">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/partials/foot.php'; ?>
