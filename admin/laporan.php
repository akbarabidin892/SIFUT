<?php
/**
 * B9 — Laporan transaksi (REQ-8.1): rekap per status + pendapatan pada rentang
 * tanggal MAIN (tanggal slot di jadwals). Pendapatan hanya dari terkonfirmasi.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/service-booking.php';
require_role('admin');

$awal  = $_GET['awal']  ?? date('Y-m-01');
$akhir = $_GET['akhir'] ?? date('Y-m-d');

$gagal = false;
foreach (['awal' => $awal, 'akhir' => $akhir] as $k => $v) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) || strtotime($v) === false) {
        $$k = $k === 'awal' ? date('Y-m-01') : date('Y-m-d');
        $gagal = true;
    }
}
if ($akhir < $awal) {
    [$awal, $akhir] = [$akhir, $awal];
    $gagal = true;
}
if ($gagal) {
    flash('peringatan', 'Rentang tanggal tidak valid — ditampilkan rentang bawaan bulan ini.');
}

// rekap per status (B9)
$st = db()->prepare(
    'SELECT b.status, COUNT(*) AS jumlah, COALESCE(SUM(b.total_biaya), 0) AS nilai
     FROM bookings b JOIN jadwals j ON j.id = b.jadwal_id
     WHERE j.tanggal BETWEEN ? AND ?
     GROUP BY b.status'
);
$st->execute([$awal, $akhir]);
$rekap = [];
foreach ($st->fetchAll() as $r) {
    $rekap[$r['status']] = $r;
}

$pendapatan = (int) ($rekap['terkonfirmasi']['nilai'] ?? 0);
$totalPesanan = array_sum(array_map(fn ($r) => (int) $r['jumlah'], $rekap));
$totalNilai = array_sum(array_map(fn ($r) => (int) $r['nilai'], $rekap));

// daftar pesanan pada rentang (untuk tabel detail dan ekspor CSV)
$st = db()->prepare(
    'SELECT b.*, u.nama AS penyewa_nama, j.tanggal, j.jam_mulai, j.jam_selesai, l.nama AS lapangan_nama
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN jadwals j ON j.id = b.jadwal_id
     JOIN lapangans l ON l.id = j.lapangan_id
     WHERE j.tanggal BETWEEN ? AND ?
     ORDER BY j.tanggal ASC, j.jam_mulai ASC, b.id ASC'
);
$st->execute([$awal, $akhir]);
$baris = $st->fetchAll();

$judulHalaman = 'Laporan Transaksi';
$aktif = 'laporan';
require __DIR__ . '/../includes/partials/head-admin.php';
?>

<div class="kepala-halaman">
  <div>
    <h1>Laporan Transaksi</h1>
    <p class="subjudul">Dihitung dari tanggal <strong>main</strong> (tanggal slot). Pendapatan hanya dari pesanan terkonfirmasi.</p>
  </div>
</div>

<section class="kartu kartu-filter">
  <form method="get" action="<?= url('admin/laporan.php') ?>" class="baris-filter">
    <div class="medan">
      <label for="awal">Tanggal mulai</label>
      <input type="date" id="awal" name="awal" value="<?= e($awal) ?>" max="<?= e($akhir) ?>">
    </div>
    <div class="medan">
      <label for="akhir">Tanggal akhir</label>
      <input type="date" id="akhir" name="akhir" value="<?= e($akhir) ?>" min="<?= e($awal) ?>">
    </div>
    <div class="medan medan-aksi">
      <button class="tombol tombol-utama" type="submit">Tampilkan</button>
      <a class="tombol tombol-hantu" href="<?= url('admin/laporan-ekspor.php?awal=' . $awal . '&akhir=' . $akhir) ?>">Ekspor CSV</a>
      <button class="tombol tombol-hantu" type="button" data-cetak>Cetak / PDF</button>
    </div>
  </form>
</section>

<div class="grid-statistik grid-statistik-laporan">
  <div class="kartu-statistik">
    <span class="angka"><?= rupiah($pendapatan) ?></span>
    <span class="label">Pendapatan (terkonfirmasi)</span>
    <span class="catatan">periode <?= tgl_id($awal, false) ?> – <?= tgl_id($akhir, false) ?></span>
  </div>
  <div class="kartu-statistik">
    <span class="angka"><?= $totalPesanan ?></span>
    <span class="label">Total pesanan</span>
    <span class="catatan">semua status</span>
  </div>
  <div class="kartu-statistik">
    <span class="angka"><?= rupiah($totalNilai - $pendapatan) ?></span>
    <span class="label">Nilai non-pendapatan</span>
    <span class="catatan">menunggu / dibatalkan — bukan uang masuk</span>
  </div>
</div>

<section class="kartu">
  <h2>Rekap per status</h2>
  <div class="wadah-tabel">
    <table class="tabel">
      <thead>
        <tr><th>Status</th><th>Jumlah pesanan</th><th>Nilai</th></tr>
      </thead>
      <tbody>
        <?php foreach (['menunggu_pembayaran', 'menunggu_verifikasi', 'terkonfirmasi', 'dibatalkan'] as $status): ?>
          <tr>
            <td><?= badge_status($status) ?></td>
            <td><?= (int) ($rekap[$status]['jumlah'] ?? 0) ?></td>
            <td><?= rupiah((int) ($rekap[$status]['nilai'] ?? 0)) ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="baris-total">
          <td>Pendapatan</td>
          <td><?= (int) ($rekap['terkonfirmasi']['jumlah'] ?? 0) ?></td>
          <td><?= rupiah($pendapatan) ?></td>
        </tr>
      </tbody>
    </table>
  </div>
</section>

<section class="kartu">
  <h2>Rincian pesanan periode</h2>
  <?php if (!$baris): ?>
    <div class="kotak-kosong kotak-kecil"><p>Tidak ada pesanan pada rentang ini.</p></div>
  <?php else: ?>
    <div class="wadah-tabel">
      <table class="tabel">
        <thead>
          <tr><th>Kode</th><th>Tanggal main</th><th>Jam</th><th>Lapangan</th><th>Penyewa</th><th>Status</th><th>Total</th></tr>
        </thead>
        <tbody>
          <?php foreach ($baris as $b): ?>
            <tr>
              <td class="kode"><?= kode_booking((int) $b['id']) ?></td>
              <td><?= tgl_id($b['tanggal'], false) ?></td>
              <td><?= jam_id($b['jam_mulai']) ?>–<?= jam_id($b['jam_selesai']) ?></td>
              <td><?= e($b['lapangan_nama']) ?></td>
              <td><?= e($b['penyewa_nama']) ?></td>
              <td><?= badge_status(status_tampil($b, $b)) ?></td>
              <td><?= rupiah((int) $b['total_biaya']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/partials/foot.php'; ?>
