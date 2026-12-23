<?php
/** B8 langkah 2 — Detail verifikasi: bukti transfer + tombol Terima/Tolak (tolak wajib alasan). */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/service-booking.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$booking = $id ? info_booking_lengkap($id) : null;

if (!$booking) {
    abort_page(404, 'Pesanan tidak ditemukan', 'Pesanan yang dimuat tidak ada.');
}

$st = db()->prepare('SELECT * FROM pembayarans WHERE booking_id = ?');
$st->execute([$id]);
$pembayaran = $st->fetch();

$judulHalaman = 'Verifikasi ' . kode_booking($id);
$aktif = 'verifikasi';
require __DIR__ . '/../includes/partials/head-admin.php';
?>

<div class="kepala-halaman">
  <a class="tautan-kembali" href="<?= url('admin/verifikasi.php') ?>">← Antrean verifikasi</a>
  <div class="kepala-dengan-status">
    <h1>Pesanan <?= kode_booking($id) ?></h1>
    <?= badge_status($booking['status']) ?>
  </div>
</div>

<?php if ($booking['status'] !== 'menunggu_verifikasi'): ?>
  <div class="alert alert-peringatan"><span class="alert-ikon">!</span>
    <span>Pesanan ini sudah tidak menunggu verifikasi (status kini: <?= e(status_label($booking['status'])[0]) ?>). Tidak ada aksi lagi yang bisa dilakukan.</span>
  </div>
<?php endif; ?>

<div class="grid-does">
  <section class="kartu">
    <h2>Rincian pesanan</h2>
    <table class="tabel-ringkasan">
      <tbody>
        <tr><th>Lapangan</th><td><?= e($booking['lapangan_nama']) ?></td></tr>
        <tr><th>Jadwal main</th><td><?= tgl_id($booking['tanggal']) ?><br><?= jam_id($booking['jam_mulai']) ?>–<?= jam_id($booking['jam_selesai']) ?> WIB</td></tr>
        <tr><th>Penyewa</th><td><?= e($booking['penyewa_nama']) ?><br><small><?= e($booking['penyewa_email']) ?><?= $booking['penyewa_hp'] ? ' · ' . e($booking['penyewa_hp']) : '' ?></small></td></tr>
        <tr class="baris-total"><th>Harus dibayar</th><td><?= rupiah((int) $booking['total_biaya']) ?></td></tr>
        <tr><th>Metode</th><td>Transfer bank <?= e(config('app.rekening.bank')) ?> · <?= e(config('app.rekening.nomor')) ?></td></tr>
      </tbody>
    </table>
  </section>

  <section class="kartu">
    <h2>Bukti transfer</h2>
    <?php if (!$pembayaran): ?>
      <p class="catatan-kecil">Bukti tidak ditemukan.</p>
    <?php else: ?>
      <img class="bukti-besar" src="<?= url('bukti.php?id=' . (int) $pembayaran['id']) ?>" alt="Bukti transfer <?= kode_booking($id) ?>">
      <p class="catatan-kecil">Diunggah <?= e(date('d M Y, H.i', strtotime($pembayaran['created_at']))) ?> WIB · status saat ini: <?= e(status_label($pembayaran['status_verifikasi'])[0]) ?></p>

      <?php if ($booking['status'] === 'menunggu_verifikasi'): ?>
        <div class="baris-tombol">
          <form method="post" action="<?= url('admin/verifikasi-proses.php') ?>" data-confirm="Terima bukti ini? Pesanan langsung berstatus Terkonfirmasi.">
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= $id ?>">
            <input type="hidden" name="aksi" value="terima">
            <button class="tombol tombol-utama" type="submit">Terima</button>
          </form>
          <form method="post" action="<?= url('admin/verifikasi-proses.php') ?>" class="form-tolak"
                data-confirm-form="1">
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= $id ?>">
            <input type="hidden" name="aksi" value="tolak">
            <div class="medan">
              <label for="alasan">Alasan penolakan <span class="wajib">wajib</span></label>
              <input type="text" id="alasan" name="alasan" maxlength="200" placeholder="mis. Jumlah transfer tidak sesuai">
              <p class="bantuan">Slot langsung dilepas dan penyewa menerima notifikasi berisi alasan ini.</p>
            </div>
            <button class="tombol tombol-bahaya" type="submit">Tolak bukti</button>
          </form>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/../includes/partials/foot.php'; ?>
