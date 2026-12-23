<?php
/**
 * B5/B6 — Detail pesanan: rekening + unggah bukti (REQ-4.1–4.3),
 * status pesanan, dan pembatalan (REQ-5.2).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/service-booking.php';
require_role('penyewa');

$id = (int) ($_GET['id'] ?? 0);
$booking = $id ? info_booking_lengkap($id) : null;

if (!$booking) {
    abort_page(404, 'Pesanan tidak ditemukan', 'Pesanan yang dimuat tidak ada.');
}

// BookingPolicy: penyewa tidak boleh membuka pesanan orang lain walau menebak URL
if (!policy_lihat_booking(auth_user(), $booking)) {
    abort_page(403, 'Akses ditolak', 'Pesanan ini bukan milik akunmu.');
}

// bukti pembayaran (jika sudah diunggah)
$st = db()->prepare('SELECT * FROM pembayarans WHERE booking_id = ?');
$st->execute([$booking['id']]);
$pembayaran = $st->fetch() ?: null;

$tampil = status_tampil($booking, $booking);
$bisaUnggah = policy_unggah_bukti(auth_user(), $booking);
$bisaBatal  = policy_batalkan(auth_user(), $booking);

$judulHalaman = 'Pesanan ' . kode_booking($id);
$aktif = 'riwayat';
require __DIR__ . '/includes/partials/head.php';

// alur langkah status
$langkahAktif = [
    'menunggu_pembayaran' => 2,
    'menunggu_verifikasi' => 3,
    'terkonfirmasi'       => 4,
    'selesai'             => 4,
    'dibatalkan'          => 0,
][$tampil] ?? 0;
?>

<div class="kepala-halaman">
  <a class="tautan-kembali" href="<?= url('riwayat.php') ?>">← Riwayat</a>
  <div class="kepala-dengan-status">
    <h1>Pesanan <span class="kode-besar"><?= kode_booking($id) ?></span></h1>
    <?= badge_status($tampil) ?>
  </div>
</div>

<?php if ($tampil !== 'dibatalkan'): ?>
  <ol class="langkah-status">
    <li class="<?= $langkahAktif >= 1 ? 'selesai' : '' ?>">Pesan dibuat</li>
    <li class="<?= $langkahAktif >= 2 ? ($langkahAktif == 2 ? 'aktif' : 'selesai') : '' ?>">Unggah bukti</li>
    <li class="<?= $langkahAktif >= 3 ? ($langkahAktif == 3 ? 'aktif' : 'selesai') : '' ?>">Verifikasi pengelola</li>
    <li class="<?= $langkahAktif >= 4 ? 'aktif' : '' ?>"><?= $tampil === 'selesai' ? 'Selesai' : 'Terkonfirmasi' ?></li>
  </ol>
<?php endif; ?>

<div class="grid-does">
  <section class="kartu">
    <h2>Detail pesanan</h2>
    <table class="tabel-ringkasan">
      <tbody>
        <tr><th>Lapangan</th><td><?= e($booking['lapangan_nama']) ?></td></tr>
        <tr><th>Lokasi</th><td><?= e($booking['lokasi']) ?></td></tr>
        <tr><th>Tanggal main</th><td><?= tgl_id($booking['tanggal']) ?></td></tr>
        <tr><th>Jam</th><td><?= jam_id($booking['jam_mulai']) ?> – <?= jam_id($booking['jam_selesai']) ?> WIB</td></tr>
        <tr><th>Dipesan pada</th><td><?= e(date('d M Y, H.i', strtotime($booking['created_at']))) ?> WIB</td></tr>
        <tr class="baris-total"><th>Total biaya</th><td><?= rupiah((int) $booking['total_biaya']) ?></td></tr>
      </tbody>
    </table>

    <?php if ($booking['status'] === 'dibatalkan'): ?>
      <div class="kotak-info kotak-peringatan">
        <strong>Pesanan dibatalkan.</strong>
        <p>Alasan: <?= e($booking['alasan_batal'] ?: 'Dibatalkan penyewa') ?>. Slot sudah dilepas dan dapat dipesan ulang.</p>
        <a class="tombol tombol-hantu" href="<?= url('lapangan-detail.php?id=' . (int) $booking['lapangan_id']) ?>">Pesan ulang lapangan ini</a>
      </div>
    <?php endif; ?>

    <?php if ($bisaBatal): ?>
      <form method="post" action="<?= url('riwayat-batal.php') ?>" class="form-batal" data-confirm="Batalkan pesanan ini? Slot akan dilepas dan tidak bisa dikembalikan.">
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
        <button class="tombol tombol-bahaya" type="submit">Batalkan pesanan</button>
      </form>
    <?php endif; ?>
  </section>

  <section class="kartu">
    <?php if ($bisaUnggah): ?>
      <h2>Pembayaran</h2>
      <div class="kartu-rekening">
        <span class="bank"><?= e(config('app.rekening.bank')) ?></span>
        <span class="nomor"><?= e(config('app.rekening.nomor')) ?></span>
        <span class="atas-nama">a.n. <?= e(config('app.rekening.atas_nama')) ?></span>
      </div>
      <p class="total-bayar">Transfer tepat: <strong><?= rupiah((int) $booking['total_biaya']) ?></strong></p>

      <?php if ($booking['kedaluwarsa_pada']): ?>
        <div class="kotak-info kotak-peringatan">
          <strong>Unggah bukti sebelum:</strong>
          <p><?= e(date('d M Y, H.i', strtotime($booking['kedaluwarsa_pada']))) ?> WIB —
             sisa <span class="hitung-mundur" data-countdown="<?= e($booking['kedaluwarsa_pada']) ?>">…</span>.
             Melewati batas, pesanan dibatalkan otomatis dan slot dilepas.</p>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= url('bukti-simpan.php') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
        <div class="medan">
          <label for="bukti">Bukti transfer (JPG/PNG/WebP, maks 2 MB)</label>
          <input type="file" id="bukti" name="bukti" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
          <img class="pratinjau-bukti" data-preview-of="bukti" alt="Pratinjau bukti" hidden>
        </div>
        <button class="tombol tombol-utama" type="submit">Unggah Bukti Pembayaran</button>
      </form>
    <?php elseif ($pembayaran && $tampil !== 'menunggu_pembayaran'): ?>
      <h2>Pembayaran</h2>
      <div class="status-pembayaran">
        <?= badge_status($pembayaran['status_verifikasi'] === 'menunggu' ? 'menunggu' : $pembayaran['status_verifikasi']) ?>
        <span>Metode: transfer bank <?= e(config('app.rekening.bank')) ?></span>
        <?php if ($pembayaran['tanggal_verifikasi']): ?>
          <span>Diverifikasi <?= e(date('d M Y, H.i', strtotime($pembayaran['tanggal_verifikasi']))) ?> WIB</span>
        <?php endif; ?>
      </div>
      <div class="bukti-lampiran">
        <p class="catatan-kecil">Bukti transfer yang kamu unggah:</p>
        <img src="<?= url('bukti.php?id=' . (int) $pembayaran['id']) ?>" alt="Bukti transfer <?= kode_booking($id) ?>" loading="lazy">
      </div>
      <?php if ($booking['status'] === 'menunggu_verifikasi'): ?>
        <div class="kotak-info">
          <strong>Bukti terkirim.</strong>
          <p>Menunggu verifikasi pengelola. Pesanan sah setelah diverifikasi — kamu akan menerima notifikasi hasilnya.</p>
        </div>
      <?php endif; ?>
    <?php elseif ($tampil === 'terkonfirmasi' || $tampil === 'selesai'): ?>
      <h2>Pembayaran</h2>
      <div class="kotak-info kotak-ok">
        <strong>Pembayaran diterima.</strong>
        <p>Pesanan telah diverifikasi pengelola. Tunjukkan halaman ini saat datang bermain.</p>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/includes/partials/foot.php'; ?>
