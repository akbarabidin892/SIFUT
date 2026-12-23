<?php
/** B7 — CRUD lapangan: daftar (REQ-6.1). */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$rows = db()->prepare(
    'SELECT l.*,
            (SELECT COUNT(*) FROM bookings b JOIN jadwals j ON j.id = b.jadwal_id
             WHERE j.lapangan_id = l.id AND j.tanggal >= ?
               AND b.status IN (?, ?, ?)) AS pesanan_aktif
     FROM lapangans l WHERE l.deleted_at IS NULL ORDER BY l.nama'
);
$rows->execute([date('Y-m-d'), 'menunggu_pembayaran', 'menunggu_verifikasi', 'terkonfirmasi']);
$rows = $rows->fetchAll();

$judulHalaman = 'Kelola Lapangan';
$aktif = 'lapangan';
require __DIR__ . '/../includes/partials/head-admin.php';
?>

<div class="kepala-halaman">
  <div>
    <h1>Kelola Lapangan</h1>
    <p class="subjudul">Tambah, ubah, dan hapus lapangan. Slot dibangkitkan otomatis dari jam operasional.</p>
  </div>
  <a class="tombol tombol-utama" href="<?= url('admin/lapangan-form.php') ?>">+ Tambah Lapangan</a>
</div>

<?php if (!$rows): ?>
  <div class="kotak-kosong">
    <p class="ikon-kosong">🏟</p>
    <p><strong>Belum ada lapangan terdaftar.</strong></p>
    <a class="tombol tombol-utama" href="<?= url('admin/lapangan-form.php') ?>">Tambah lapangan pertama</a>
  </div>
<?php else: ?>
  <div class="wadah-tabel kartu">
    <table class="tabel">
      <thead>
        <tr><th>Lapangan</th><th>Lokasi</th><th>Harga/jam</th><th>Operasional</th><th>Pesanan aktif</th><th class="kolom-aksi">Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $l): ?>
          <tr>
            <td>
              <div class="sel-lapangan">
                <img src="<?= url($l['foto'] ?: 'assets/img/lapangan-0.svg') ?>" alt="">
                <div><strong><?= e($l['nama']) ?></strong><br><small><?= e($l['slug']) ?></small></div>
              </div>
            </td>
            <td><?= e($l['lokasi']) ?></td>
            <td><?= rupiah((int) $l['harga_sewa']) ?></td>
            <td><?= jam_id($l['jam_buka']) ?>–<?= jam_id($l['jam_tutup']) ?></td>
            <td><?= (int) $l['pesanan_aktif'] > 0 ? '<span class="chip chip-merah">' . (int) $l['pesanan_aktif'] . ' aktif</span>' : '—' ?></td>
            <td class="kolom-aksi">
              <a class="tombol-hantu tombol-kecil" href="<?= url('admin/jadwal.php?lapangan_id=' . (int) $l['id']) ?>">Jadwal</a>
              <a class="tombol-hantu tombol-kecil" href="<?= url('admin/lapangan-form.php?id=' . (int) $l['id']) ?>">Ubah</a>
              <form method="post" action="<?= url('admin/lapangan-hapus.php') ?>" class="form-sebaris"
                    data-confirm="Hapus lapangan <?= e($l['nama']) ?>? Riwayat pesanan tetap tersimpan (soft delete).">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                <button class="tombol-kecil tombol-bahaya" type="submit">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/partials/foot.php'; ?>
