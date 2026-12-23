<?php
/** B7 langkah 6 — Atur jadwal ketersediaan (REQ-6.3): grid slot satu hari per lapangan. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$lapangans = db()->query('SELECT id, nama FROM lapangans WHERE deleted_at IS NULL ORDER BY nama')->fetchAll();

$lapanganId = (int) ($_GET['lapangan_id'] ?? ($lapangans[0]['id'] ?? 0));
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$maksTanggal = date('Y-m-d', strtotime('+' . (int) config('app.hari_ke_depan') . ' day'));

$lapangan = null;
foreach ($lapangans as $l) {
    if ((int) $l['id'] === $lapanganId) {
        $lapangan = $l;
        break;
    }
}
if (!$lapangan && $lapangans) {
    $lapangan = $lapangans[0];
    $lapanganId = (int) $lapangan['id'];
}

$slot = [];
if ($lapanganId) {
    $st = db()->prepare('SELECT * FROM jadwals WHERE lapangan_id = ? AND tanggal = ? ORDER BY jam_mulai');
    $st->execute([$lapanganId, $tanggal]);
    $slot = $st->fetchAll();
}

$judulHalaman = 'Atur Jadwal';
$aktif = 'lapangan';
require __DIR__ . '/../includes/partials/head-admin.php';
?>

<div class="kepala-halaman">
  <div>
    <h1>Atur Jadwal Ketersediaan</h1>
    <p class="subjudul">Buka/tutup slot per 1 jam. Slot yang sudah dipesan tidak bisa diubah — batalkan pesanannya dulu.</p>
  </div>
</div>

<section class="kartu kartu-filter">
  <form method="get" action="<?= url('admin/jadwal.php') ?>" class="baris-filter">
    <div class="medan">
      <label for="lapangan_id">Lapangan</label>
      <select id="lapangan_id" name="lapangan_id">
        <?php foreach ($lapangans as $l): ?>
          <option value="<?= (int) $l['id'] ?>" <?= (int) $l['id'] === $lapanganId ? 'selected' : '' ?>><?= e($l['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="medan">
      <label for="tanggal">Tanggal</label>
      <input type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>" min="<?= date('Y-m-d') ?>" max="<?= $maksTanggal ?>">
    </div>
    <div class="medan medan-aksi">
      <button class="tombol tombol-utama" type="submit">Tampilkan</button>
    </div>
  </form>
</section>

<?php if (!$lapangan): ?>
  <div class="kotak-kosong">
    <p><strong>Belum ada lapangan.</strong></p>
    <a class="tombol tombol-utama" href="<?= url('admin/lapangan-form.php') ?>">Tambah lapangan</a>
  </div>
<?php elseif (!$slot): ?>
  <div class="kotak-kosong kotak-kecil">
    <p><strong>Belum ada slot untuk tanggal ini.</strong></p>
    <p class="catatan-kecil">Slot dibangkitkan otomatis oleh <code>cron/buat-jadwal.php</code>, atau tekan "Bangkitkan slot sekarang" di dashboard.</p>
  </div>
<?php else: ?>
  <div class="wadah-tabel kartu">
    <table class="tabel tabel-jadwal">
      <thead>
        <tr><th>Jam</th><th>Status</th><th class="kolom-aksi">Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($slot as $j): ?>
          <tr>
            <td><strong><?= jam_id($j['jam_mulai']) ?></strong> – <?= jam_id($j['jam_selesai']) ?></td>
            <td><?= badge_status($j['status']) ?></td>
            <td class="kolom-aksi">
              <?php if ($j['status'] === 'terpesan'): ?>
                <span class="catatan-kecil">Dipakai pesanan aktif</span>
              <?php else: ?>
                <form method="post" action="<?= url('admin/jadwal-toggle.php') ?>" class="form-sebaris">
                  <?= csrf_field() ?>
                  <input type="hidden" name="jadwal_id" value="<?= (int) $j['id'] ?>">
                  <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                  <input type="hidden" name="lapangan_id" value="<?= $lapanganId ?>">
                  <button class="tombol tombol-kecil <?= $j['status'] === 'tersedia' ? 'tombol-bahaya' : 'tombol-utama' ?>" type="submit">
                    <?= $j['status'] === 'tersedia' ? 'Tutup slot' : 'Buka slot' ?>
                  </button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/partials/foot.php'; ?>
